<?php
/**
 * REST API Endpoints
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_REST_API {

    private static $instance = null;
    private $namespace = 'lexia-gamification/v1';

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes() {
        // User endpoints
        register_rest_route($this->namespace, '/user/points', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_points'),
            'permission_callback' => array($this, 'user_permissions'),
        ));

        register_rest_route($this->namespace, '/user/dashboard', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_dashboard'),
            'permission_callback' => array($this, 'user_permissions'),
        ));

        register_rest_route($this->namespace, '/user/transactions', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_transactions'),
            'permission_callback' => array($this, 'user_permissions'),
        ));

        register_rest_route($this->namespace, '/user/achievements', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_achievements'),
            'permission_callback' => array($this, 'user_permissions'),
        ));

        register_rest_route($this->namespace, '/user/challenges', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_challenges'),
            'permission_callback' => array($this, 'user_permissions'),
        ));

        register_rest_route($this->namespace, '/user/notifications', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_user_notifications'),
            'permission_callback' => array($this, 'user_permissions'),
        ));

        // Public endpoints
        register_rest_route($this->namespace, '/leaderboard', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_leaderboard'),
            'permission_callback' => '__return_true',
        ));

        register_rest_route($this->namespace, '/rewards', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_rewards'),
            'permission_callback' => '__return_true',
        ));

        // Actions
        register_rest_route($this->namespace, '/rewards/redeem', array(
            'methods' => 'POST',
            'callback' => array($this, 'redeem_reward'),
            'permission_callback' => array($this, 'user_permissions'),
        ));

        register_rest_route($this->namespace, '/spin', array(
            'methods' => 'POST',
            'callback' => array($this, 'spin_wheel'),
            'permission_callback' => array($this, 'user_permissions'),
        ));

        register_rest_route($this->namespace, '/notifications/read', array(
            'methods' => 'POST',
            'callback' => array($this, 'mark_notifications_read'),
            'permission_callback' => array($this, 'user_permissions'),
        ));

        // Admin endpoints
        register_rest_route($this->namespace, '/admin/stats', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_admin_stats'),
            'permission_callback' => array($this, 'admin_permissions'),
        ));

        register_rest_route($this->namespace, '/admin/users/(?P<id>\d+)/points', array(
            'methods' => 'POST',
            'callback' => array($this, 'adjust_user_points'),
            'permission_callback' => array($this, 'admin_permissions'),
        ));

        // Webhooks
        register_rest_route($this->namespace, '/webhook/(?P<event>\w+)', array(
            'methods' => 'POST',
            'callback' => array($this, 'handle_webhook'),
            'permission_callback' => array($this, 'webhook_permissions'),
        ));
    }

    /**
     * Permission callbacks
     */
    public function user_permissions() {
        return is_user_logged_in();
    }

    public function admin_permissions() {
        return current_user_can('manage_options');
    }

    public function webhook_permissions($request) {
        $secret = $request->get_header('X-Webhook-Secret');
        return $secret === get_option('lexia_gamification_webhook_secret');
    }

    /**
     * Get user points
     */
    public function get_user_points($request) {
        $user_id = get_current_user_id();
        $currency = $request->get_param('currency') ?? 'points';

        $stats = Lexia_Gamification_Points_Engine::instance()->get_lifetime_stats($user_id, $currency);
        $level = Lexia_Gamification_User_Levels::instance()->get_user_level($user_id);
        $level_progress = Lexia_Gamification_User_Levels::instance()->get_level_progress($user_id);

        return rest_ensure_response(array(
            'balance' => $stats['balance'],
            'lifetime_earned' => $stats['lifetime_earned'],
            'lifetime_spent' => $stats['lifetime_spent'],
            'level' => $level,
            'level_progress' => $level_progress,
        ));
    }

    /**
     * Get user dashboard
     */
    public function get_user_dashboard($request) {
        $user_id = get_current_user_id();
        $data = Lexia_Gamification_Frontend::get_dashboard_data($user_id);

        return rest_ensure_response($data);
    }

    /**
     * Get user transactions
     */
    public function get_user_transactions($request) {
        $user_id = get_current_user_id();
        $limit = $request->get_param('limit') ?? 20;
        $offset = $request->get_param('offset') ?? 0;

        $transactions = Lexia_Gamification_Points_Engine::instance()->get_transactions(
            $user_id, 'points', $limit, $offset
        );

        return rest_ensure_response($transactions);
    }

    /**
     * Get user achievements
     */
    public function get_user_achievements($request) {
        $user_id = get_current_user_id();
        $achievements = Lexia_Gamification_Achievements::instance()->get_user_achievements($user_id);

        return rest_ensure_response($achievements);
    }

    /**
     * Get user challenges
     */
    public function get_user_challenges($request) {
        $user_id = get_current_user_id();
        $type = $request->get_param('type');

        $challenges = Lexia_Gamification_Challenges::instance()->get_user_challenges($user_id, $type);

        return rest_ensure_response($challenges);
    }

    /**
     * Get user notifications
     */
    public function get_user_notifications($request) {
        $user_id = get_current_user_id();
        $limit = $request->get_param('limit') ?? 20;

        $notifications = Lexia_Gamification_Notifications::instance()->get_notifications($user_id, $limit);
        $unread_count = Lexia_Gamification_Notifications::instance()->get_unread_count($user_id);

        return rest_ensure_response(array(
            'notifications' => $notifications,
            'unread_count' => $unread_count,
        ));
    }

    /**
     * Get leaderboard
     */
    public function get_leaderboard($request) {
        $period = $request->get_param('period') ?? 'all';
        $limit = $request->get_param('limit') ?? 10;

        $leaderboard = Lexia_Gamification_Leaderboard::instance()->get_leaderboard(array(
            'period' => $period,
            'limit' => min($limit, 100),
        ));

        $response = array('leaderboard' => $leaderboard);

        if (is_user_logged_in()) {
            $response['user_rank'] = Lexia_Gamification_Leaderboard::instance()->get_user_rank(
                get_current_user_id(), $period
            );
        }

        return rest_ensure_response($response);
    }

    /**
     * Get rewards
     */
    public function get_rewards($request) {
        if (is_user_logged_in()) {
            $rewards = Lexia_Gamification_Rewards::instance()->get_available_rewards(get_current_user_id());
        } else {
            $rewards = Lexia_Gamification_Rewards::instance()->get_rewards();
        }

        return rest_ensure_response($rewards);
    }

    /**
     * Redeem reward
     */
    public function redeem_reward($request) {
        $user_id = get_current_user_id();
        $reward_id = $request->get_param('reward_id');

        $result = Lexia_Gamification_Rewards::instance()->redeem($user_id, $reward_id);

        if (is_wp_error($result)) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => $result->get_error_message(),
            ), 400);
        }

        return rest_ensure_response($result);
    }

    /**
     * Spin wheel
     */
    public function spin_wheel($request) {
        $user_id = get_current_user_id();
        $wheel_id = $request->get_param('wheel_id');

        if (!$wheel_id) {
            $wheel = Lexia_Gamification_Spin_Wheel::instance()->get_wheel();
            $wheel_id = $wheel ? $wheel->id : 0;
        }

        $result = Lexia_Gamification_Spin_Wheel::instance()->spin($user_id, $wheel_id);

        if (is_wp_error($result)) {
            return new WP_REST_Response(array(
                'success' => false,
                'message' => $result->get_error_message(),
            ), 400);
        }

        return rest_ensure_response($result);
    }

    /**
     * Mark notifications as read
     */
    public function mark_notifications_read($request) {
        $user_id = get_current_user_id();
        $notification_id = $request->get_param('notification_id');

        if ($notification_id) {
            Lexia_Gamification_Notifications::instance()->mark_read($notification_id, $user_id);
        } else {
            Lexia_Gamification_Notifications::instance()->mark_all_read($user_id);
        }

        return rest_ensure_response(array('success' => true));
    }

    /**
     * Get admin stats
     */
    public function get_admin_stats($request) {
        global $wpdb;

        $period = $request->get_param('period') ?? 30;
        $date_from = date('Y-m-d', strtotime("-{$period} days"));

        $stats = array(
            'total_users' => $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}lexia_user_points"),
            'active_users' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}lexia_points_transactions WHERE created_at >= %s",
                $date_from
            )),
            'total_points_earned' => $wpdb->get_var($wpdb->prepare(
                "SELECT SUM(points) FROM {$wpdb->prefix}lexia_points_transactions WHERE type = 'earn' AND created_at >= %s",
                $date_from
            )) ?: 0,
            'total_points_spent' => $wpdb->get_var($wpdb->prepare(
                "SELECT SUM(ABS(points)) FROM {$wpdb->prefix}lexia_points_transactions WHERE type = 'spend' AND created_at >= %s",
                $date_from
            )) ?: 0,
            'rewards_redeemed' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_redemptions WHERE created_at >= %s",
                $date_from
            )),
            'challenges_completed' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_user_challenges WHERE completed = 1 AND completed_at >= %s",
                $date_from
            )),
            'achievements_unlocked' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_user_achievements WHERE completed = 1 AND completed_at >= %s",
                $date_from
            )),
        );

        return rest_ensure_response($stats);
    }

    /**
     * Adjust user points (admin)
     */
    public function adjust_user_points($request) {
        $user_id = $request->get_param('id');
        $points = $request->get_param('points');
        $reason = $request->get_param('reason') ?? 'Admin adjustment';

        $result = Lexia_Gamification_Points_Engine::instance()->adjust_points(
            $user_id, $points, $reason
        );

        return rest_ensure_response(array(
            'success' => $result !== false,
            'new_balance' => $result,
        ));
    }

    /**
     * Handle webhook
     */
    public function handle_webhook($request) {
        $event = $request->get_param('event');
        $data = $request->get_json_params();

        do_action("lexia_webhook_{$event}", $data);

        return rest_ensure_response(array('received' => true));
    }
}
