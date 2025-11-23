<?php
/**
 * Database management class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Database {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $sql = array();

        // Points transactions table
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_points_transactions (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            points int(11) NOT NULL,
            currency varchar(50) NOT NULL DEFAULT 'points',
            balance_after int(11) NOT NULL DEFAULT 0,
            type varchar(50) NOT NULL,
            reason text,
            reference_type varchar(100),
            reference_id bigint(20) unsigned,
            expires_at datetime,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY currency (currency),
            KEY type (type),
            KEY created_at (created_at),
            KEY expires_at (expires_at)
        ) $charset_collate;";

        // User points balance table
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_user_points (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            currency varchar(50) NOT NULL DEFAULT 'points',
            balance int(11) NOT NULL DEFAULT 0,
            lifetime_earned int(11) NOT NULL DEFAULT 0,
            lifetime_spent int(11) NOT NULL DEFAULT 0,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_currency (user_id, currency),
            KEY balance (balance)
        ) $charset_collate;";

        // Levels table
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_levels (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            slug varchar(100) NOT NULL,
            points_required int(11) NOT NULL DEFAULT 0,
            color varchar(7) DEFAULT '#3b82f6',
            icon varchar(255),
            benefits text,
            multiplier decimal(3,2) DEFAULT 1.00,
            sort_order int(11) DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY slug (slug),
            KEY points_required (points_required)
        ) $charset_collate;";

        // User levels tracking
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_user_levels (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            level_id bigint(20) unsigned NOT NULL,
            achieved_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_id (user_id),
            KEY level_id (level_id)
        ) $charset_collate;";

        // Achievements/Badges table
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_achievements (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            slug varchar(100) NOT NULL,
            description text,
            icon varchar(255),
            points_reward int(11) DEFAULT 0,
            rarity varchar(50) DEFAULT 'common',
            trigger_type varchar(100) NOT NULL,
            trigger_value int(11) DEFAULT 1,
            is_secret tinyint(1) DEFAULT 0,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY slug (slug),
            KEY trigger_type (trigger_type),
            KEY is_active (is_active)
        ) $charset_collate;";

        // User achievements
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_user_achievements (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            achievement_id bigint(20) unsigned NOT NULL,
            progress int(11) DEFAULT 0,
            completed tinyint(1) DEFAULT 0,
            completed_at datetime,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_achievement (user_id, achievement_id),
            KEY completed (completed)
        ) $charset_collate;";

        // Challenges table
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_challenges (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            slug varchar(100) NOT NULL,
            description text,
            type varchar(50) NOT NULL DEFAULT 'daily',
            trigger_type varchar(100) NOT NULL,
            trigger_value int(11) DEFAULT 1,
            points_reward int(11) DEFAULT 0,
            bonus_reward text,
            start_date datetime,
            end_date datetime,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY slug (slug),
            KEY type (type),
            KEY is_active (is_active),
            KEY start_date (start_date),
            KEY end_date (end_date)
        ) $charset_collate;";

        // User challenges
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_user_challenges (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            challenge_id bigint(20) unsigned NOT NULL,
            progress int(11) DEFAULT 0,
            completed tinyint(1) DEFAULT 0,
            completed_at datetime,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_challenge (user_id, challenge_id),
            KEY completed (completed)
        ) $charset_collate;";

        // Rewards catalog
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_rewards (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            slug varchar(100) NOT NULL,
            description text,
            type varchar(50) NOT NULL,
            value text,
            points_cost int(11) NOT NULL DEFAULT 0,
            currency varchar(50) DEFAULT 'points',
            stock int(11) DEFAULT -1,
            min_level_id bigint(20) unsigned,
            image varchar(255),
            is_active tinyint(1) DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY slug (slug),
            KEY type (type),
            KEY is_active (is_active),
            KEY points_cost (points_cost)
        ) $charset_collate;";

        // Reward redemptions
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_redemptions (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            reward_id bigint(20) unsigned NOT NULL,
            points_spent int(11) NOT NULL,
            currency varchar(50) DEFAULT 'points',
            status varchar(50) DEFAULT 'pending',
            code varchar(100),
            notes text,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY reward_id (reward_id),
            KEY status (status)
        ) $charset_collate;";

        // Triggers/Rules table
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_triggers (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            hook varchar(255) NOT NULL,
            event_type varchar(100) NOT NULL,
            points int(11) NOT NULL DEFAULT 0,
            currency varchar(50) DEFAULT 'points',
            conditions text,
            limit_per_user int(11) DEFAULT 0,
            limit_period varchar(50),
            is_active tinyint(1) DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY hook (hook),
            KEY is_active (is_active)
        ) $charset_collate;";

        // User activity log
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_activity_log (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            action varchar(100) NOT NULL,
            description text,
            points_earned int(11) DEFAULT 0,
            metadata text,
            ip_address varchar(45),
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY action (action),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Streaks table
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_streaks (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            streak_type varchar(50) NOT NULL DEFAULT 'login',
            current_streak int(11) DEFAULT 0,
            longest_streak int(11) DEFAULT 0,
            last_action_date date,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_streak (user_id, streak_type),
            KEY current_streak (current_streak)
        ) $charset_collate;";

        // Spin wheel configurations
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_spin_wheels (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(100) NOT NULL,
            slug varchar(100) NOT NULL,
            segments text NOT NULL,
            spins_per_day int(11) DEFAULT 1,
            is_active tinyint(1) DEFAULT 1,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY slug (slug)
        ) $charset_collate;";

        // User spins
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_user_spins (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            wheel_id bigint(20) unsigned NOT NULL,
            result text,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY wheel_id (wheel_id),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Notifications
        $sql[] = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}lexia_notifications (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL,
            type varchar(50) NOT NULL,
            title varchar(255) NOT NULL,
            message text,
            data text,
            is_read tinyint(1) DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY is_read (is_read),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

        foreach ($sql as $query) {
            dbDelta($query);
        }

        // Insert default data
        self::insert_default_data();

        update_option('lexia_gamification_db_version', LEXIA_GAMIFICATION_VERSION);
    }

    private static function insert_default_data() {
        global $wpdb;

        // Default levels
        $levels_table = $wpdb->prefix . 'lexia_levels';
        $existing = $wpdb->get_var("SELECT COUNT(*) FROM $levels_table");

        if ($existing == 0) {
            $default_levels = array(
                array('Bronze', 'bronze', 0, '#cd7f32', 1.00, 1),
                array('Silver', 'silver', 500, '#c0c0c0', 1.10, 2),
                array('Gold', 'gold', 2000, '#ffd700', 1.25, 3),
                array('Platinum', 'platinum', 5000, '#e5e4e2', 1.50, 4),
                array('Diamond', 'diamond', 10000, '#b9f2ff', 2.00, 5),
            );

            foreach ($default_levels as $level) {
                $wpdb->insert($levels_table, array(
                    'name' => $level[0],
                    'slug' => $level[1],
                    'points_required' => $level[2],
                    'color' => $level[3],
                    'multiplier' => $level[4],
                    'sort_order' => $level[5],
                ));
            }
        }

        // Default triggers
        $triggers_table = $wpdb->prefix . 'lexia_triggers';
        $existing_triggers = $wpdb->get_var("SELECT COUNT(*) FROM $triggers_table");

        if ($existing_triggers == 0) {
            $default_triggers = array(
                array('User Registration', 'user_register', 'registration', 100),
                array('Daily Login', 'wp_login', 'login', 10),
                array('Comment Posted', 'wp_insert_comment', 'comment', 5),
                array('Post Published', 'publish_post', 'publish', 50),
                array('Profile Completed', 'profile_update', 'profile', 25),
                array('Page View', 'template_redirect', 'pageview', 1),
            );

            foreach ($default_triggers as $trigger) {
                $wpdb->insert($triggers_table, array(
                    'name' => $trigger[0],
                    'hook' => $trigger[1],
                    'event_type' => $trigger[2],
                    'points' => $trigger[3],
                    'is_active' => 1,
                ));
            }
        }

        // Default achievements
        $achievements_table = $wpdb->prefix . 'lexia_achievements';
        $existing_achievements = $wpdb->get_var("SELECT COUNT(*) FROM $achievements_table");

        if ($existing_achievements == 0) {
            $default_achievements = array(
                array('First Steps', 'first-steps', 'Complete your first action', 'login', 1, 10, 'common'),
                array('Social Butterfly', 'social-butterfly', 'Leave 10 comments', 'comment', 10, 50, 'uncommon'),
                array('Week Warrior', 'week-warrior', 'Login 7 days in a row', 'streak_login', 7, 100, 'rare'),
                array('Point Collector', 'point-collector', 'Earn 1000 points', 'points_earned', 1000, 200, 'rare'),
                array('Loyal Customer', 'loyal-customer', 'Make 5 purchases', 'purchase', 5, 500, 'epic'),
            );

            foreach ($default_achievements as $achievement) {
                $wpdb->insert($achievements_table, array(
                    'name' => $achievement[0],
                    'slug' => $achievement[1],
                    'description' => $achievement[2],
                    'trigger_type' => $achievement[3],
                    'trigger_value' => $achievement[4],
                    'points_reward' => $achievement[5],
                    'rarity' => $achievement[6],
                    'is_active' => 1,
                ));
            }
        }

        // Default spin wheel
        $wheels_table = $wpdb->prefix . 'lexia_spin_wheels';
        $existing_wheels = $wpdb->get_var("SELECT COUNT(*) FROM $wheels_table");

        if ($existing_wheels == 0) {
            $default_segments = json_encode(array(
                array('label' => '10 Points', 'value' => 10, 'type' => 'points', 'probability' => 30, 'color' => '#ff6b6b'),
                array('label' => '25 Points', 'value' => 25, 'type' => 'points', 'probability' => 25, 'color' => '#4ecdc4'),
                array('label' => '50 Points', 'value' => 50, 'type' => 'points', 'probability' => 20, 'color' => '#45b7d1'),
                array('label' => '100 Points', 'value' => 100, 'type' => 'points', 'probability' => 10, 'color' => '#96ceb4'),
                array('label' => 'Try Again', 'value' => 0, 'type' => 'nothing', 'probability' => 10, 'color' => '#dfe6e9'),
                array('label' => 'JACKPOT!', 'value' => 500, 'type' => 'points', 'probability' => 5, 'color' => '#ffd93d'),
            ));

            $wpdb->insert($wheels_table, array(
                'name' => 'Daily Spin',
                'slug' => 'daily-spin',
                'segments' => $default_segments,
                'spins_per_day' => 1,
                'is_active' => 1,
            ));
        }
    }
}
