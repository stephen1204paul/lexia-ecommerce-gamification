<?php
/**
 * Leaderboard System
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Leaderboard {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_ajax_lexia_get_leaderboard', array($this, 'ajax_get_leaderboard'));
        add_action('wp_ajax_nopriv_lexia_get_leaderboard', array($this, 'ajax_get_leaderboard'));
    }

    /**
     * Get leaderboard
     */
    public function get_leaderboard($args = array()) {
        global $wpdb;

        $defaults = array(
            'period' => 'all',
            'limit' => 10,
            'currency' => 'points',
        );

        $args = wp_parse_args($args, $defaults);

        $cache_key = 'lexia_leaderboard_' . md5(serialize($args));
        $cached = wp_cache_get($cache_key);

        if ($cached !== false) {
            return $cached;
        }

        if ($args['period'] === 'all') {
            $results = $wpdb->get_results($wpdb->prepare(
                "SELECT
                    up.user_id,
                    up.lifetime_earned as total_points,
                    u.display_name,
                    u.user_email
                 FROM {$wpdb->prefix}lexia_user_points up
                 JOIN {$wpdb->users} u ON up.user_id = u.ID
                 WHERE up.currency = %s
                 ORDER BY up.lifetime_earned DESC
                 LIMIT %d",
                $args['currency'], $args['limit']
            ));
        } else {
            $date_filter = $this->get_date_filter($args['period']);

            $results = $wpdb->get_results($wpdb->prepare(
                "SELECT
                    pt.user_id,
                    SUM(pt.points) as total_points,
                    u.display_name,
                    u.user_email
                 FROM {$wpdb->prefix}lexia_points_transactions pt
                 JOIN {$wpdb->users} u ON pt.user_id = u.ID
                 WHERE pt.currency = %s
                 AND pt.type = 'earn'
                 AND $date_filter
                 GROUP BY pt.user_id
                 ORDER BY total_points DESC
                 LIMIT %d",
                $args['currency'], $args['limit']
            ));
        }

        // Add rank and avatar
        $rank = 1;
        foreach ($results as &$user) {
            $user->rank = $rank++;
            $user->avatar = get_avatar_url($user->user_email, array('size' => 48));
            $user->level = Lexia_Gamification_User_Levels::instance()->get_user_level($user->user_id);
            unset($user->user_email); // Privacy
        }

        wp_cache_set($cache_key, $results, '', 300); // Cache for 5 minutes

        return $results;
    }

    /**
     * Get date filter SQL
     */
    private function get_date_filter($period) {
        switch ($period) {
            case 'daily':
                return "DATE(pt.created_at) = CURDATE()";
            case 'weekly':
                return "YEARWEEK(pt.created_at) = YEARWEEK(NOW())";
            case 'monthly':
                return "MONTH(pt.created_at) = MONTH(NOW()) AND YEAR(pt.created_at) = YEAR(NOW())";
            default:
                return "1=1";
        }
    }

    /**
     * Get user's rank
     */
    public function get_user_rank($user_id, $period = 'all', $currency = 'points') {
        global $wpdb;

        if ($period === 'all') {
            $user_points = $wpdb->get_var($wpdb->prepare(
                "SELECT lifetime_earned FROM {$wpdb->prefix}lexia_user_points
                 WHERE user_id = %d AND currency = %s",
                $user_id, $currency
            ));

            $rank = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) + 1 FROM {$wpdb->prefix}lexia_user_points
                 WHERE currency = %s AND lifetime_earned > %d",
                $currency, $user_points ?: 0
            ));
        } else {
            $date_filter = $this->get_date_filter($period);

            $user_points = $wpdb->get_var($wpdb->prepare(
                "SELECT SUM(points) FROM {$wpdb->prefix}lexia_points_transactions
                 WHERE user_id = %d AND currency = %s AND type = 'earn' AND $date_filter",
                $user_id, $currency
            ));

            $rank = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT user_id) + 1
                 FROM {$wpdb->prefix}lexia_points_transactions
                 WHERE currency = %s AND type = 'earn' AND $date_filter
                 GROUP BY user_id
                 HAVING SUM(points) > %d",
                $currency, $user_points ?: 0
            ));
        }

        return array(
            'rank' => intval($rank) ?: 1,
            'points' => intval($user_points)
        );
    }

    /**
     * Get nearby users (users around current user's rank)
     */
    public function get_nearby_users($user_id, $range = 2, $period = 'all') {
        $user_rank = $this->get_user_rank($user_id, $period);
        $start = max(1, $user_rank['rank'] - $range);

        $leaderboard = $this->get_leaderboard(array(
            'period' => $period,
            'limit' => $range * 2 + 1,
            'offset' => $start - 1
        ));

        return $leaderboard;
    }

    /**
     * AJAX handler
     */
    public function ajax_get_leaderboard() {
        $period = sanitize_text_field($_GET['period'] ?? 'all');
        $limit = intval($_GET['limit'] ?? 10);

        $leaderboard = $this->get_leaderboard(array(
            'period' => $period,
            'limit' => min($limit, 100)
        ));

        $current_user_id = get_current_user_id();
        $user_rank = null;

        if ($current_user_id) {
            $user_rank = $this->get_user_rank($current_user_id, $period);
        }

        wp_send_json_success(array(
            'leaderboard' => $leaderboard,
            'user_rank' => $user_rank
        ));
    }
}
