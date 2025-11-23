<?php
/**
 * Points Engine - Core points management system
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Points_Engine {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'schedule_expiry_check'));
        add_action('lexia_check_points_expiry', array($this, 'process_expired_points'));
    }

    public function schedule_expiry_check() {
        if (!wp_next_scheduled('lexia_check_points_expiry')) {
            wp_schedule_event(time(), 'daily', 'lexia_check_points_expiry');
        }
    }

    /**
     * Get user's point balance
     */
    public function get_balance($user_id, $currency = 'points') {
        global $wpdb;

        $balance = $wpdb->get_var($wpdb->prepare(
            "SELECT balance FROM {$wpdb->prefix}lexia_user_points
             WHERE user_id = %d AND currency = %s",
            $user_id, $currency
        ));

        return intval($balance);
    }

    /**
     * Get user's lifetime stats
     */
    public function get_lifetime_stats($user_id, $currency = 'points') {
        global $wpdb;

        $stats = $wpdb->get_row($wpdb->prepare(
            "SELECT balance, lifetime_earned, lifetime_spent
             FROM {$wpdb->prefix}lexia_user_points
             WHERE user_id = %d AND currency = %s",
            $user_id, $currency
        ), ARRAY_A);

        return $stats ?: array(
            'balance' => 0,
            'lifetime_earned' => 0,
            'lifetime_spent' => 0
        );
    }

    /**
     * Add points to user
     */
    public function add_points($user_id, $points, $reason = '', $currency = 'points', $reference_type = null, $reference_id = null) {
        global $wpdb;

        if ($points <= 0) {
            return false;
        }

        // Apply multiplier based on user level
        $multiplier = $this->get_user_multiplier($user_id);
        $points = intval($points * $multiplier);

        // Check fraud limits
        if (!$this->check_fraud_limits($user_id, $points)) {
            do_action('lexia_fraud_detected', $user_id, $points);
            return false;
        }

        // Calculate expiry
        $expiry_days = get_option('lexia_gamification_points_expiry_days', 365);
        $expires_at = $expiry_days > 0 ? date('Y-m-d H:i:s', strtotime("+{$expiry_days} days")) : null;

        // Update or create balance record
        $current_balance = $this->get_balance($user_id, $currency);
        $new_balance = $current_balance + $points;

        $wpdb->query($wpdb->prepare(
            "INSERT INTO {$wpdb->prefix}lexia_user_points
             (user_id, currency, balance, lifetime_earned)
             VALUES (%d, %s, %d, %d)
             ON DUPLICATE KEY UPDATE
             balance = balance + %d,
             lifetime_earned = lifetime_earned + %d",
            $user_id, $currency, $points, $points, $points, $points
        ));

        // Record transaction
        $wpdb->insert(
            $wpdb->prefix . 'lexia_points_transactions',
            array(
                'user_id' => $user_id,
                'points' => $points,
                'currency' => $currency,
                'balance_after' => $new_balance,
                'type' => 'earn',
                'reason' => $reason,
                'reference_type' => $reference_type,
                'reference_id' => $reference_id,
                'expires_at' => $expires_at,
            ),
            array('%d', '%d', '%s', '%d', '%s', '%s', '%s', '%d', '%s')
        );

        // Log activity
        $this->log_activity($user_id, 'points_earned', $reason, $points);

        // Check for level up
        do_action('lexia_points_added', $user_id, $points, $new_balance, $currency);

        // Check achievements
        do_action('lexia_check_achievements', $user_id, 'points_earned', $new_balance);

        // Send notification
        if ($points > 0) {
            do_action('lexia_notify_user', $user_id, 'points_earned', array(
                'points' => $points,
                'reason' => $reason,
                'balance' => $new_balance
            ));
        }

        return $new_balance;
    }

    /**
     * Deduct points from user
     */
    public function deduct_points($user_id, $points, $reason = '', $currency = 'points', $reference_type = null, $reference_id = null) {
        global $wpdb;

        if ($points <= 0) {
            return false;
        }

        $current_balance = $this->get_balance($user_id, $currency);

        if ($current_balance < $points) {
            return false; // Insufficient balance
        }

        $new_balance = $current_balance - $points;

        // Update balance
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->prefix}lexia_user_points
             SET balance = balance - %d, lifetime_spent = lifetime_spent + %d
             WHERE user_id = %d AND currency = %s",
            $points, $points, $user_id, $currency
        ));

        // Record transaction
        $wpdb->insert(
            $wpdb->prefix . 'lexia_points_transactions',
            array(
                'user_id' => $user_id,
                'points' => -$points,
                'currency' => $currency,
                'balance_after' => $new_balance,
                'type' => 'spend',
                'reason' => $reason,
                'reference_type' => $reference_type,
                'reference_id' => $reference_id,
            ),
            array('%d', '%d', '%s', '%d', '%s', '%s', '%s', '%d')
        );

        // Log activity
        $this->log_activity($user_id, 'points_spent', $reason, $points);

        do_action('lexia_points_deducted', $user_id, $points, $new_balance, $currency);

        return $new_balance;
    }

    /**
     * Award bonus points (random/variable rewards)
     */
    public function award_bonus($user_id, $min = 1, $max = 100, $reason = 'Bonus reward') {
        $points = rand($min, $max);
        return $this->add_points($user_id, $points, $reason);
    }

    /**
     * Get user's multiplier based on level
     */
    private function get_user_multiplier($user_id) {
        global $wpdb;

        $multiplier = $wpdb->get_var($wpdb->prepare(
            "SELECT l.multiplier
             FROM {$wpdb->prefix}lexia_user_levels ul
             JOIN {$wpdb->prefix}lexia_levels l ON ul.level_id = l.id
             WHERE ul.user_id = %d",
            $user_id
        ));

        return $multiplier ? floatval($multiplier) : 1.0;
    }

    /**
     * Check fraud limits
     */
    private function check_fraud_limits($user_id, $points) {
        if (!get_option('lexia_gamification_enable_fraud_detection', true)) {
            return true;
        }

        global $wpdb;

        $max_daily = get_option('lexia_gamification_max_points_per_day', 1000);

        $today_earned = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(points) FROM {$wpdb->prefix}lexia_points_transactions
             WHERE user_id = %d AND type = 'earn' AND DATE(created_at) = CURDATE()",
            $user_id
        ));

        return ($today_earned + $points) <= $max_daily;
    }

    /**
     * Process expired points
     */
    public function process_expired_points() {
        global $wpdb;

        // Get expired transactions
        $expired = $wpdb->get_results(
            "SELECT user_id, SUM(points) as total, currency
             FROM {$wpdb->prefix}lexia_points_transactions
             WHERE expires_at < NOW() AND type = 'earn'
             GROUP BY user_id, currency"
        );

        foreach ($expired as $exp) {
            $this->deduct_points(
                $exp->user_id,
                $exp->total,
                'Points expired',
                $exp->currency
            );
        }

        // Mark as processed
        $wpdb->query(
            "DELETE FROM {$wpdb->prefix}lexia_points_transactions
             WHERE expires_at < NOW() AND type = 'earn'"
        );
    }

    /**
     * Get transaction history
     */
    public function get_transactions($user_id, $currency = 'points', $limit = 20, $offset = 0) {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_points_transactions
             WHERE user_id = %d AND currency = %s
             ORDER BY created_at DESC
             LIMIT %d OFFSET %d",
            $user_id, $currency, $limit, $offset
        ));
    }

    /**
     * Log activity
     */
    private function log_activity($user_id, $action, $description, $points = 0) {
        global $wpdb;

        $wpdb->insert(
            $wpdb->prefix . 'lexia_activity_log',
            array(
                'user_id' => $user_id,
                'action' => $action,
                'description' => $description,
                'points_earned' => $points,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            ),
            array('%d', '%s', '%s', '%d', '%s')
        );
    }

    /**
     * Get leaderboard data
     */
    public function get_leaderboard($currency = 'points', $period = 'all', $limit = 10) {
        global $wpdb;

        if ($period === 'all') {
            return $wpdb->get_results($wpdb->prepare(
                "SELECT up.user_id, up.balance, up.lifetime_earned, u.display_name
                 FROM {$wpdb->prefix}lexia_user_points up
                 JOIN {$wpdb->users} u ON up.user_id = u.ID
                 WHERE up.currency = %s
                 ORDER BY up.lifetime_earned DESC
                 LIMIT %d",
                $currency, $limit
            ));
        }

        // Period-based leaderboard
        $date_filter = '';
        switch ($period) {
            case 'daily':
                $date_filter = "DATE(created_at) = CURDATE()";
                break;
            case 'weekly':
                $date_filter = "YEARWEEK(created_at) = YEARWEEK(NOW())";
                break;
            case 'monthly':
                $date_filter = "MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())";
                break;
        }

        return $wpdb->get_results($wpdb->prepare(
            "SELECT pt.user_id, SUM(pt.points) as total_points, u.display_name
             FROM {$wpdb->prefix}lexia_points_transactions pt
             JOIN {$wpdb->users} u ON pt.user_id = u.ID
             WHERE pt.currency = %s AND pt.type = 'earn' AND $date_filter
             GROUP BY pt.user_id
             ORDER BY total_points DESC
             LIMIT %d",
            $currency, $limit
        ));
    }

    /**
     * Transfer points between users
     */
    public function transfer_points($from_user_id, $to_user_id, $points, $currency = 'points') {
        if ($this->get_balance($from_user_id, $currency) < $points) {
            return false;
        }

        $this->deduct_points($from_user_id, $points, "Transfer to user #$to_user_id", $currency);
        $this->add_points($to_user_id, $points, "Transfer from user #$from_user_id", $currency);

        return true;
    }

    /**
     * Adjust points (admin function)
     */
    public function adjust_points($user_id, $points, $reason = 'Manual adjustment', $currency = 'points') {
        if ($points > 0) {
            return $this->add_points($user_id, $points, $reason, $currency);
        } else {
            return $this->deduct_points($user_id, abs($points), $reason, $currency);
        }
    }
}
