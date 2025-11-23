<?php
/**
 * Triggers System - Event-based point awards
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Triggers {

    private static $instance = null;
    private $triggers = array();

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'load_triggers'));
        add_action('init', array($this, 'register_default_hooks'), 20);
    }

    /**
     * Load triggers from database
     */
    public function load_triggers() {
        global $wpdb;

        $this->triggers = $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}lexia_triggers WHERE is_active = 1",
            ARRAY_A
        );
    }

    /**
     * Register default WordPress hooks
     */
    public function register_default_hooks() {
        // User registration
        add_action('user_register', array($this, 'on_user_register'));

        // Login
        add_action('wp_login', array($this, 'on_user_login'), 10, 2);

        // Comments
        add_action('wp_insert_comment', array($this, 'on_comment_posted'), 10, 2);
        add_action('comment_approved_', array($this, 'on_comment_approved'));

        // Posts
        add_action('publish_post', array($this, 'on_post_published'));

        // Profile
        add_action('profile_update', array($this, 'on_profile_update'));

        // Page views
        add_action('template_redirect', array($this, 'on_page_view'));

        // Custom hooks
        do_action('lexia_register_triggers', $this);
    }

    /**
     * Fire a trigger
     */
    public function fire($event_type, $user_id, $data = array()) {
        if (!$user_id) return;

        foreach ($this->triggers as $trigger) {
            if ($trigger['event_type'] !== $event_type) {
                continue;
            }

            // Check conditions
            if (!$this->check_conditions($trigger, $user_id, $data)) {
                continue;
            }

            // Check limits
            if (!$this->check_limits($trigger, $user_id)) {
                continue;
            }

            // Award points
            Lexia_Gamification_Points_Engine::instance()->add_points(
                $user_id,
                $trigger['points'],
                $trigger['name'],
                $trigger['currency'] ?? 'points',
                $event_type,
                $data['reference_id'] ?? null
            );

            // Fire action for challenges/achievements
            do_action('lexia_trigger_fired', $user_id, $event_type, 1);
        }
    }

    /**
     * Check trigger conditions
     */
    private function check_conditions($trigger, $user_id, $data) {
        if (empty($trigger['conditions'])) {
            return true;
        }

        $conditions = json_decode($trigger['conditions'], true);
        if (!$conditions) {
            return true;
        }

        foreach ($conditions as $condition) {
            switch ($condition['type']) {
                case 'user_role':
                    $user = get_user_by('ID', $user_id);
                    if (!in_array($condition['value'], $user->roles)) {
                        return false;
                    }
                    break;

                case 'user_level':
                    $level = Lexia_Gamification_User_Levels::instance()->get_user_level($user_id);
                    if ($level->id < $condition['value']) {
                        return false;
                    }
                    break;

                case 'post_type':
                    if (!isset($data['post_type']) || $data['post_type'] !== $condition['value']) {
                        return false;
                    }
                    break;

                case 'category':
                    if (!isset($data['category_id']) || $data['category_id'] != $condition['value']) {
                        return false;
                    }
                    break;
            }
        }

        return true;
    }

    /**
     * Check trigger limits
     */
    private function check_limits($trigger, $user_id) {
        if (empty($trigger['limit_per_user']) || $trigger['limit_per_user'] <= 0) {
            return true;
        }

        global $wpdb;

        $period_clause = '';
        switch ($trigger['limit_period']) {
            case 'daily':
                $period_clause = "AND DATE(created_at) = CURDATE()";
                break;
            case 'weekly':
                $period_clause = "AND YEARWEEK(created_at) = YEARWEEK(NOW())";
                break;
            case 'monthly':
                $period_clause = "AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())";
                break;
            case 'lifetime':
            default:
                $period_clause = '';
        }

        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_points_transactions
             WHERE user_id = %d AND reference_type = %s $period_clause",
            $user_id, $trigger['event_type']
        ));

        return $count < $trigger['limit_per_user'];
    }

    /**
     * Event handlers
     */
    public function on_user_register($user_id) {
        // New user bonus
        $bonus = get_option('lexia_gamification_new_user_bonus', 100);
        if ($bonus > 0) {
            Lexia_Gamification_Points_Engine::instance()->add_points(
                $user_id,
                $bonus,
                __('Welcome bonus', 'lexia-gamification')
            );
        }

        $this->fire('registration', $user_id);
    }

    public function on_user_login($user_login, $user) {
        $user_id = $user->ID;

        // Update streak
        Lexia_Gamification_Streaks::instance()->update_streak($user_id, 'login');

        // Daily login bonus
        $bonus = get_option('lexia_gamification_daily_login_bonus', 10);
        if ($bonus > 0) {
            // Check if already logged in today
            $last_login = get_user_meta($user_id, 'lexia_last_login_date', true);
            $today = date('Y-m-d');

            if ($last_login !== $today) {
                Lexia_Gamification_Points_Engine::instance()->add_points(
                    $user_id,
                    $bonus,
                    __('Daily login bonus', 'lexia-gamification')
                );
                update_user_meta($user_id, 'lexia_last_login_date', $today);
            }
        }

        $this->fire('login', $user_id);
    }

    public function on_comment_posted($comment_id, $comment) {
        if ($comment->comment_approved != 1) {
            return;
        }

        $user_id = $comment->user_id;
        if (!$user_id) return;

        $this->fire('comment', $user_id, array(
            'reference_id' => $comment_id,
            'post_id' => $comment->comment_post_ID
        ));
    }

    public function on_comment_approved($comment) {
        if (is_object($comment)) {
            $user_id = $comment->user_id;
            if ($user_id) {
                $this->fire('comment', $user_id, array(
                    'reference_id' => $comment->comment_ID
                ));
            }
        }
    }

    public function on_post_published($post_id) {
        $post = get_post($post_id);
        $user_id = $post->post_author;

        $this->fire('publish', $user_id, array(
            'reference_id' => $post_id,
            'post_type' => $post->post_type
        ));
    }

    public function on_profile_update($user_id) {
        // Check if profile is complete
        $user = get_user_by('ID', $user_id);
        $required_fields = array('first_name', 'last_name', 'description');
        $complete = true;

        foreach ($required_fields as $field) {
            if (empty($user->$field)) {
                $complete = false;
                break;
            }
        }

        if ($complete) {
            $already_awarded = get_user_meta($user_id, 'lexia_profile_complete', true);
            if (!$already_awarded) {
                $this->fire('profile', $user_id);
                update_user_meta($user_id, 'lexia_profile_complete', 1);
            }
        }
    }

    public function on_page_view() {
        if (is_admin() || !is_user_logged_in()) {
            return;
        }

        $user_id = get_current_user_id();
        $this->fire('pageview', $user_id, array(
            'page_id' => get_queried_object_id()
        ));
    }

    /**
     * Create custom trigger
     */
    public function create_trigger($data) {
        global $wpdb;

        return $wpdb->insert(
            $wpdb->prefix . 'lexia_triggers',
            array(
                'name' => sanitize_text_field($data['name']),
                'hook' => sanitize_text_field($data['hook']),
                'event_type' => sanitize_text_field($data['event_type']),
                'points' => intval($data['points']),
                'currency' => sanitize_text_field($data['currency'] ?? 'points'),
                'conditions' => !empty($data['conditions']) ? wp_json_encode($data['conditions']) : null,
                'limit_per_user' => intval($data['limit_per_user'] ?? 0),
                'limit_period' => sanitize_text_field($data['limit_period'] ?? ''),
                'is_active' => isset($data['is_active']) ? intval($data['is_active']) : 1,
            ),
            array('%s', '%s', '%s', '%d', '%s', '%s', '%d', '%s', '%d')
        );
    }

    /**
     * Get available event types
     */
    public function get_event_types() {
        return array(
            'registration' => __('User Registration', 'lexia-gamification'),
            'login' => __('User Login', 'lexia-gamification'),
            'comment' => __('Comment Posted', 'lexia-gamification'),
            'publish' => __('Post Published', 'lexia-gamification'),
            'profile' => __('Profile Completed', 'lexia-gamification'),
            'pageview' => __('Page View', 'lexia-gamification'),
            'purchase' => __('Purchase Made', 'lexia-gamification'),
            'review' => __('Review Posted', 'lexia-gamification'),
            'referral' => __('Referral Completed', 'lexia-gamification'),
            'share' => __('Social Share', 'lexia-gamification'),
            'form_submit' => __('Form Submitted', 'lexia-gamification'),
        );
    }
}
