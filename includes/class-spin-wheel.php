<?php
/**
 * Spin Wheel / Lucky Wheel System
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Spin_Wheel {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_ajax_lexia_spin_wheel', array($this, 'ajax_spin'));
        add_action('wp_ajax_lexia_get_wheel', array($this, 'ajax_get_wheel'));
    }

    /**
     * Get wheel configuration
     */
    public function get_wheel($wheel_id = null) {
        global $wpdb;

        if ($wheel_id) {
            return $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}lexia_spin_wheels WHERE id = %d",
                $wheel_id
            ));
        }

        // Get default active wheel
        return $wpdb->get_row(
            "SELECT * FROM {$wpdb->prefix}lexia_spin_wheels WHERE is_active = 1 ORDER BY id ASC LIMIT 1"
        );
    }

    /**
     * Check if user can spin
     */
    public function can_spin($user_id, $wheel_id) {
        global $wpdb;

        $wheel = $this->get_wheel($wheel_id);
        if (!$wheel || !$wheel->is_active) {
            return array('can_spin' => false, 'reason' => 'Wheel not available');
        }

        // Count spins today
        $spins_today = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_user_spins
             WHERE user_id = %d AND wheel_id = %d AND DATE(created_at) = CURDATE()",
            $user_id, $wheel_id
        ));

        if ($spins_today >= $wheel->spins_per_day) {
            return array(
                'can_spin' => false,
                'reason' => 'No spins remaining today',
                'spins_remaining' => 0,
                'next_spin' => strtotime('tomorrow')
            );
        }

        return array(
            'can_spin' => true,
            'spins_remaining' => $wheel->spins_per_day - $spins_today
        );
    }

    /**
     * Spin the wheel
     */
    public function spin($user_id, $wheel_id) {
        global $wpdb;

        // Check if can spin
        $check = $this->can_spin($user_id, $wheel_id);
        if (!$check['can_spin']) {
            return new WP_Error('cannot_spin', $check['reason']);
        }

        $wheel = $this->get_wheel($wheel_id);
        $segments = json_decode($wheel->segments, true);

        // Calculate weighted random result
        $result = $this->weighted_random($segments);

        // Record spin
        $wpdb->insert(
            $wpdb->prefix . 'lexia_user_spins',
            array(
                'user_id' => $user_id,
                'wheel_id' => $wheel_id,
                'result' => wp_json_encode($result),
            ),
            array('%d', '%d', '%s')
        );

        // Award prize
        $this->award_prize($user_id, $result);

        // Calculate segment index for animation
        $segment_index = $this->find_segment_index($segments, $result);

        return array(
            'success' => true,
            'result' => $result,
            'segment_index' => $segment_index,
            'spins_remaining' => $check['spins_remaining'] - 1,
            'message' => $this->get_result_message($result)
        );
    }

    /**
     * Weighted random selection
     */
    private function weighted_random($segments) {
        $total_probability = array_sum(array_column($segments, 'probability'));
        $random = mt_rand(1, $total_probability);

        $cumulative = 0;
        foreach ($segments as $segment) {
            $cumulative += $segment['probability'];
            if ($random <= $cumulative) {
                return $segment;
            }
        }

        return end($segments);
    }

    /**
     * Find segment index
     */
    private function find_segment_index($segments, $result) {
        foreach ($segments as $index => $segment) {
            if ($segment['label'] === $result['label']) {
                return $index;
            }
        }
        return 0;
    }

    /**
     * Award prize based on result
     */
    private function award_prize($user_id, $result) {
        switch ($result['type']) {
            case 'points':
                if ($result['value'] > 0) {
                    Lexia_Gamification_Points_Engine::instance()->add_points(
                        $user_id,
                        $result['value'],
                        "Spin wheel: {$result['label']}"
                    );
                }
                break;

            case 'multiplier':
                update_user_meta($user_id, 'lexia_temp_multiplier', $result['value']);
                update_user_meta($user_id, 'lexia_temp_multiplier_expires', time() + 3600);
                break;

            case 'reward':
                if (!empty($result['reward_id'])) {
                    Lexia_Gamification_Rewards::instance()->redeem($user_id, $result['reward_id']);
                }
                break;

            case 'nothing':
            default:
                // No prize
                break;
        }
    }

    /**
     * Get result message
     */
    private function get_result_message($result) {
        if ($result['type'] === 'nothing' || $result['value'] <= 0) {
            return __('Better luck next time!', 'lexia-gamification');
        }

        switch ($result['type']) {
            case 'points':
                return sprintf(__('Congratulations! You won %d points!', 'lexia-gamification'), $result['value']);
            case 'multiplier':
                return sprintf(__('Congratulations! %sx points for the next hour!', 'lexia-gamification'), $result['value']);
            case 'reward':
                return __('Congratulations! You won a special reward!', 'lexia-gamification');
            default:
                return sprintf(__('You won: %s', 'lexia-gamification'), $result['label']);
        }
    }

    /**
     * AJAX: Spin wheel
     */
    public function ajax_spin() {
        check_ajax_referer('lexia_gamification_nonce', 'nonce');

        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error('Not logged in');
        }

        $wheel_id = intval($_POST['wheel_id'] ?? 0);
        if (!$wheel_id) {
            $wheel = $this->get_wheel();
            $wheel_id = $wheel ? $wheel->id : 0;
        }

        $result = $this->spin($user_id, $wheel_id);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        wp_send_json_success($result);
    }

    /**
     * AJAX: Get wheel configuration
     */
    public function ajax_get_wheel() {
        $user_id = get_current_user_id();
        $wheel_id = intval($_GET['wheel_id'] ?? 0);

        $wheel = $this->get_wheel($wheel_id);
        if (!$wheel) {
            wp_send_json_error('Wheel not found');
        }

        $response = array(
            'wheel' => array(
                'id' => $wheel->id,
                'name' => $wheel->name,
                'segments' => json_decode($wheel->segments, true),
            ),
        );

        if ($user_id) {
            $response['can_spin'] = $this->can_spin($user_id, $wheel->id);
        }

        wp_send_json_success($response);
    }

    /**
     * Create wheel
     */
    public function create_wheel($data) {
        global $wpdb;

        return $wpdb->insert(
            $wpdb->prefix . 'lexia_spin_wheels',
            array(
                'name' => sanitize_text_field($data['name']),
                'slug' => sanitize_title($data['name']),
                'segments' => wp_json_encode($data['segments']),
                'spins_per_day' => intval($data['spins_per_day'] ?? 1),
                'is_active' => isset($data['is_active']) ? intval($data['is_active']) : 1,
            ),
            array('%s', '%s', '%s', '%d', '%d')
        );
    }
}
