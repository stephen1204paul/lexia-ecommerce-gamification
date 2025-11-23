<?php
/**
 * Notifications System
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Notifications {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('lexia_notify_user', array($this, 'create_notification'), 10, 3);
        add_action('wp_ajax_lexia_get_notifications', array($this, 'ajax_get_notifications'));
        add_action('wp_ajax_lexia_mark_read', array($this, 'ajax_mark_read'));
    }

    /**
     * Create notification
     */
    public function create_notification($user_id, $type, $data = array()) {
        global $wpdb;

        $notification = $this->format_notification($type, $data);

        $wpdb->insert(
            $wpdb->prefix . 'lexia_notifications',
            array(
                'user_id' => $user_id,
                'type' => $type,
                'title' => $notification['title'],
                'message' => $notification['message'],
                'data' => wp_json_encode($data),
            ),
            array('%d', '%s', '%s', '%s', '%s')
        );

        // Send email if enabled
        if (get_option('lexia_gamification_email_notifications', false)) {
            $this->send_email_notification($user_id, $notification);
        }

        do_action('lexia_notification_created', $user_id, $type, $notification);
    }

    /**
     * Format notification based on type
     */
    private function format_notification($type, $data) {
        switch ($type) {
            case 'points_earned':
                return array(
                    'title' => sprintf(__('You earned %d points!', 'lexia-gamification'), $data['points']),
                    'message' => $data['reason'] ?? __('Keep up the great work!', 'lexia-gamification'),
                    'icon' => 'coin'
                );

            case 'level_up':
                return array(
                    'title' => sprintf(__('Level Up! You reached %s!', 'lexia-gamification'), $data['new_level']->name),
                    'message' => __('Congratulations on your achievement!', 'lexia-gamification'),
                    'icon' => 'star'
                );

            case 'achievement_unlocked':
                return array(
                    'title' => sprintf(__('Achievement Unlocked: %s', 'lexia-gamification'), $data['achievement']->name),
                    'message' => $data['achievement']->description,
                    'icon' => 'badge'
                );

            case 'challenge_completed':
                return array(
                    'title' => sprintf(__('Challenge Complete: %s', 'lexia-gamification'), $data['challenge']->name),
                    'message' => sprintf(__('You earned %d points!', 'lexia-gamification'), $data['challenge']->points_reward),
                    'icon' => 'trophy'
                );

            case 'reward_redeemed':
                return array(
                    'title' => sprintf(__('Reward Claimed: %s', 'lexia-gamification'), $data['reward']->name),
                    'message' => __('Check your email for details.', 'lexia-gamification'),
                    'icon' => 'gift'
                );

            case 'streak_bonus':
                return array(
                    'title' => sprintf(__('%d Day Streak!', 'lexia-gamification'), $data['streak']),
                    'message' => sprintf(__('Bonus: %d points', 'lexia-gamification'), $data['bonus']),
                    'icon' => 'fire'
                );

            case 'points_expiring':
                return array(
                    'title' => __('Points Expiring Soon!', 'lexia-gamification'),
                    'message' => sprintf(__('%d points will expire in %d days.', 'lexia-gamification'), $data['points'], $data['days']),
                    'icon' => 'warning'
                );

            default:
                return array(
                    'title' => $data['title'] ?? __('Notification', 'lexia-gamification'),
                    'message' => $data['message'] ?? '',
                    'icon' => 'bell'
                );
        }
    }

    /**
     * Get user notifications
     */
    public function get_notifications($user_id, $limit = 20, $unread_only = false) {
        global $wpdb;

        $sql = "SELECT * FROM {$wpdb->prefix}lexia_notifications WHERE user_id = %d";
        $params = array($user_id);

        if ($unread_only) {
            $sql .= " AND is_read = 0";
        }

        $sql .= " ORDER BY created_at DESC LIMIT %d";
        $params[] = $limit;

        return $wpdb->get_results($wpdb->prepare($sql, $params));
    }

    /**
     * Get unread count
     */
    public function get_unread_count($user_id) {
        global $wpdb;

        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_notifications
             WHERE user_id = %d AND is_read = 0",
            $user_id
        ));
    }

    /**
     * Mark notification as read
     */
    public function mark_read($notification_id, $user_id) {
        global $wpdb;

        return $wpdb->update(
            $wpdb->prefix . 'lexia_notifications',
            array('is_read' => 1),
            array('id' => $notification_id, 'user_id' => $user_id),
            array('%d'),
            array('%d', '%d')
        );
    }

    /**
     * Mark all as read
     */
    public function mark_all_read($user_id) {
        global $wpdb;

        return $wpdb->update(
            $wpdb->prefix . 'lexia_notifications',
            array('is_read' => 1),
            array('user_id' => $user_id, 'is_read' => 0),
            array('%d'),
            array('%d', '%d')
        );
    }

    /**
     * Send email notification
     */
    private function send_email_notification($user_id, $notification) {
        $user = get_user_by('ID', $user_id);
        if (!$user) return;

        $subject = $notification['title'];
        $message = $notification['message'];

        wp_mail($user->user_email, $subject, $message);
    }

    /**
     * AJAX: Get notifications
     */
    public function ajax_get_notifications() {
        check_ajax_referer('lexia_gamification_nonce', 'nonce');

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error('Not logged in');
        }

        $notifications = $this->get_notifications($user_id);
        $unread_count = $this->get_unread_count($user_id);

        wp_send_json_success(array(
            'notifications' => $notifications,
            'unread_count' => $unread_count
        ));
    }

    /**
     * AJAX: Mark as read
     */
    public function ajax_mark_read() {
        check_ajax_referer('lexia_gamification_nonce', 'nonce');

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error('Not logged in');
        }

        $notification_id = intval($_POST['notification_id'] ?? 0);

        if ($notification_id) {
            $this->mark_read($notification_id, $user_id);
        } else {
            $this->mark_all_read($user_id);
        }

        wp_send_json_success();
    }

    /**
     * Delete old notifications
     */
    public function cleanup_old_notifications($days = 30) {
        global $wpdb;

        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}lexia_notifications
             WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
    }
}
