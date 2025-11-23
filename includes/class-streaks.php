<?php
/**
 * Streaks System - Daily/Activity Streaks
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Streaks {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Hooks are registered by triggers
    }

    /**
     * Get user's streak
     */
    public function get_streak($user_id, $streak_type = 'login') {
        global $wpdb;

        $streak = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_streaks
             WHERE user_id = %d AND streak_type = %s",
            $user_id, $streak_type
        ));

        if (!$streak) {
            return array(
                'current_streak' => 0,
                'longest_streak' => 0,
                'last_action_date' => null
            );
        }

        return array(
            'current_streak' => intval($streak->current_streak),
            'longest_streak' => intval($streak->longest_streak),
            'last_action_date' => $streak->last_action_date
        );
    }

    /**
     * Update streak
     */
    public function update_streak($user_id, $streak_type = 'login') {
        global $wpdb;

        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        $streak = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_streaks
             WHERE user_id = %d AND streak_type = %s",
            $user_id, $streak_type
        ));

        if (!$streak) {
            // First time
            $wpdb->insert(
                $wpdb->prefix . 'lexia_streaks',
                array(
                    'user_id' => $user_id,
                    'streak_type' => $streak_type,
                    'current_streak' => 1,
                    'longest_streak' => 1,
                    'last_action_date' => $today
                ),
                array('%d', '%s', '%d', '%d', '%s')
            );

            return $this->process_streak_milestone($user_id, 1, $streak_type);
        }

        // Already recorded today
        if ($streak->last_action_date === $today) {
            return array(
                'streak' => $streak->current_streak,
                'bonus' => 0
            );
        }

        // Check if streak continues
        if ($streak->last_action_date === $yesterday) {
            // Streak continues!
            $new_streak = $streak->current_streak + 1;
            $longest = max($streak->longest_streak, $new_streak);

            $wpdb->update(
                $wpdb->prefix . 'lexia_streaks',
                array(
                    'current_streak' => $new_streak,
                    'longest_streak' => $longest,
                    'last_action_date' => $today
                ),
                array('id' => $streak->id),
                array('%d', '%d', '%s'),
                array('%d')
            );

            return $this->process_streak_milestone($user_id, $new_streak, $streak_type);
        } else {
            // Streak broken, start over
            $wpdb->update(
                $wpdb->prefix . 'lexia_streaks',
                array(
                    'current_streak' => 1,
                    'last_action_date' => $today
                ),
                array('id' => $streak->id),
                array('%d', '%s'),
                array('%d')
            );

            return $this->process_streak_milestone($user_id, 1, $streak_type);
        }
    }

    /**
     * Process streak milestones and bonuses
     */
    private function process_streak_milestone($user_id, $streak, $streak_type) {
        $bonus = 0;

        // Calculate streak bonus
        $base_bonus = get_option('lexia_gamification_daily_login_bonus', 10);
        $multiplier = get_option('lexia_gamification_streak_multiplier', 1.1);

        // Variable reward - escalating bonuses
        if ($streak > 1) {
            $bonus = intval($base_bonus * pow($multiplier, min($streak - 1, 10)));
        }

        // Milestone bonuses
        $milestones = array(
            7 => 50,   // Week
            14 => 100, // 2 weeks
            30 => 250, // Month
            60 => 500, // 2 months
            90 => 1000, // 3 months
            365 => 5000 // Year
        );

        if (isset($milestones[$streak])) {
            $bonus += $milestones[$streak];
        }

        // Award bonus
        if ($bonus > 0) {
            Lexia_Gamification_Points_Engine::instance()->add_points(
                $user_id,
                $bonus,
                sprintf(__('%d day streak bonus', 'lexia-gamification'), $streak)
            );

            // Notify user
            do_action('lexia_notify_user', $user_id, 'streak_bonus', array(
                'streak' => $streak,
                'bonus' => $bonus
            ));
        }

        // Check streak achievements
        do_action('lexia_trigger_fired', $user_id, 'streak_' . $streak_type, $streak);

        return array(
            'streak' => $streak,
            'bonus' => $bonus,
            'is_milestone' => isset($milestones[$streak])
        );
    }

    /**
     * Check if streak is at risk
     */
    public function is_streak_at_risk($user_id, $streak_type = 'login') {
        $streak = $this->get_streak($user_id, $streak_type);

        if ($streak['current_streak'] < 2) {
            return false;
        }

        $last_action = strtotime($streak['last_action_date']);
        $hours_since = (time() - $last_action) / 3600;

        // At risk if more than 20 hours since last action
        return $hours_since > 20;
    }

    /**
     * Get all streaks for user
     */
    public function get_all_streaks($user_id) {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_streaks WHERE user_id = %d",
            $user_id
        ));
    }

    /**
     * Get streak leaderboard
     */
    public function get_streak_leaderboard($streak_type = 'login', $limit = 10) {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT s.*, u.display_name
             FROM {$wpdb->prefix}lexia_streaks s
             JOIN {$wpdb->users} u ON s.user_id = u.ID
             WHERE s.streak_type = %s
             ORDER BY s.current_streak DESC
             LIMIT %d",
            $streak_type, $limit
        ));
    }

    /**
     * Reset streak (for admin use)
     */
    public function reset_streak($user_id, $streak_type = 'login') {
        global $wpdb;

        return $wpdb->update(
            $wpdb->prefix . 'lexia_streaks',
            array('current_streak' => 0, 'last_action_date' => null),
            array('user_id' => $user_id, 'streak_type' => $streak_type),
            array('%d', '%s'),
            array('%d', '%s')
        );
    }
}
