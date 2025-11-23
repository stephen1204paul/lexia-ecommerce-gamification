<?php
/**
 * Rewards Catalog and Redemption System
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Rewards {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'register_post_type'));
    }

    public function register_post_type() {
        // Optional: Register as CPT for easier management
    }

    /**
     * Get all available rewards
     */
    public function get_rewards($args = array()) {
        global $wpdb;

        $defaults = array(
            'is_active' => 1,
            'order_by' => 'points_cost',
            'order' => 'ASC',
            'limit' => 50,
        );

        $args = wp_parse_args($args, $defaults);

        $sql = "SELECT * FROM {$wpdb->prefix}lexia_rewards WHERE is_active = %d";
        $params = array($args['is_active']);

        if (!empty($args['type'])) {
            $sql .= " AND type = %s";
            $params[] = $args['type'];
        }

        if (!empty($args['min_level_id'])) {
            $sql .= " AND (min_level_id IS NULL OR min_level_id <= %d)";
            $params[] = $args['min_level_id'];
        }

        $sql .= " ORDER BY {$args['order_by']} {$args['order']} LIMIT %d";
        $params[] = $args['limit'];

        return $wpdb->get_results($wpdb->prepare($sql, $params));
    }

    /**
     * Get reward by ID
     */
    public function get_reward($reward_id) {
        global $wpdb;

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_rewards WHERE id = %d",
            $reward_id
        ));
    }

    /**
     * Get available rewards for user
     */
    public function get_available_rewards($user_id) {
        $user_balance = Lexia_Gamification_Points_Engine::instance()->get_balance($user_id);
        $user_level = Lexia_Gamification_User_Levels::instance()->get_user_level($user_id);

        $rewards = $this->get_rewards(array('min_level_id' => $user_level->id));

        foreach ($rewards as &$reward) {
            $reward->can_redeem = $user_balance >= $reward->points_cost;
            $reward->points_needed = max(0, $reward->points_cost - $user_balance);
            $reward->in_stock = $reward->stock === -1 || $reward->stock > 0;
        }

        return $rewards;
    }

    /**
     * Redeem a reward
     */
    public function redeem($user_id, $reward_id) {
        global $wpdb;

        $reward = $this->get_reward($reward_id);

        if (!$reward || !$reward->is_active) {
            return new WP_Error('invalid_reward', __('Reward not found or inactive.', 'lexia-gamification'));
        }

        // Check stock
        if ($reward->stock !== -1 && $reward->stock <= 0) {
            return new WP_Error('out_of_stock', __('Reward is out of stock.', 'lexia-gamification'));
        }

        // Check user level
        if ($reward->min_level_id) {
            $user_level = Lexia_Gamification_User_Levels::instance()->get_user_level($user_id);
            if ($user_level->id < $reward->min_level_id) {
                return new WP_Error('level_required', __('You need a higher level to redeem this reward.', 'lexia-gamification'));
            }
        }

        // Deduct points
        $points_engine = Lexia_Gamification_Points_Engine::instance();
        $result = $points_engine->deduct_points(
            $user_id,
            $reward->points_cost,
            "Redeemed: {$reward->name}",
            $reward->currency ?? 'points'
        );

        if ($result === false) {
            return new WP_Error('insufficient_points', __('Insufficient points.', 'lexia-gamification'));
        }

        // Generate reward code/value
        $code = $this->generate_reward_value($reward);

        // Record redemption
        $wpdb->insert(
            $wpdb->prefix . 'lexia_redemptions',
            array(
                'user_id' => $user_id,
                'reward_id' => $reward_id,
                'points_spent' => $reward->points_cost,
                'currency' => $reward->currency ?? 'points',
                'status' => 'completed',
                'code' => $code,
            ),
            array('%d', '%d', '%d', '%s', '%s', '%s')
        );

        // Update stock
        if ($reward->stock > 0) {
            $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->prefix}lexia_rewards SET stock = stock - 1 WHERE id = %d",
                $reward_id
            ));
        }

        // Notify user
        do_action('lexia_notify_user', $user_id, 'reward_redeemed', array(
            'reward' => $reward,
            'code' => $code
        ));

        do_action('lexia_reward_redeemed', $user_id, $reward, $code);

        return array(
            'success' => true,
            'reward' => $reward,
            'code' => $code,
            'message' => __('Reward redeemed successfully!', 'lexia-gamification')
        );
    }

    /**
     * Generate reward value based on type
     */
    private function generate_reward_value($reward) {
        switch ($reward->type) {
            case 'coupon':
                return $this->create_woo_coupon($reward);

            case 'discount_code':
                return $this->generate_discount_code($reward);

            case 'digital_download':
                return $reward->value;

            case 'physical':
                return 'PHYSICAL-' . strtoupper(wp_generate_password(8, false));

            case 'content_access':
                return $this->grant_content_access($reward);

            default:
                return wp_generate_password(12, false);
        }
    }

    /**
     * Create WooCommerce coupon
     */
    private function create_woo_coupon($reward) {
        if (!class_exists('WooCommerce')) {
            return null;
        }

        $value = json_decode($reward->value, true);
        $code = 'LEXIA-' . strtoupper(wp_generate_password(8, false));

        $coupon = new WC_Coupon();
        $coupon->set_code($code);
        $coupon->set_discount_type($value['discount_type'] ?? 'percent');
        $coupon->set_amount($value['amount'] ?? 10);
        $coupon->set_usage_limit(1);
        $coupon->set_usage_limit_per_user(1);
        $coupon->set_individual_use(true);

        if (!empty($value['expiry_days'])) {
            $coupon->set_date_expires(strtotime("+{$value['expiry_days']} days"));
        }

        $coupon->save();

        return $code;
    }

    /**
     * Generate discount code
     */
    private function generate_discount_code($reward) {
        return 'DISCOUNT-' . strtoupper(wp_generate_password(8, false));
    }

    /**
     * Grant content access
     */
    private function grant_content_access($reward) {
        // Could integrate with membership plugins
        return 'ACCESS-' . strtoupper(wp_generate_password(8, false));
    }

    /**
     * Get user's redemption history
     */
    public function get_user_redemptions($user_id, $limit = 20) {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT r.*, rw.name as reward_name, rw.type as reward_type
             FROM {$wpdb->prefix}lexia_redemptions r
             JOIN {$wpdb->prefix}lexia_rewards rw ON r.reward_id = rw.id
             WHERE r.user_id = %d
             ORDER BY r.created_at DESC
             LIMIT %d",
            $user_id, $limit
        ));
    }

    /**
     * Create new reward
     */
    public function create_reward($data) {
        global $wpdb;

        return $wpdb->insert(
            $wpdb->prefix . 'lexia_rewards',
            array(
                'name' => sanitize_text_field($data['name']),
                'slug' => sanitize_title($data['name']),
                'description' => sanitize_textarea_field($data['description'] ?? ''),
                'type' => sanitize_text_field($data['type']),
                'value' => is_array($data['value']) ? wp_json_encode($data['value']) : $data['value'],
                'points_cost' => intval($data['points_cost']),
                'currency' => sanitize_text_field($data['currency'] ?? 'points'),
                'stock' => intval($data['stock'] ?? -1),
                'min_level_id' => !empty($data['min_level_id']) ? intval($data['min_level_id']) : null,
                'image' => esc_url_raw($data['image'] ?? ''),
                'is_active' => isset($data['is_active']) ? intval($data['is_active']) : 1,
            ),
            array('%s', '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%d')
        );
    }

    /**
     * Update reward
     */
    public function update_reward($reward_id, $data) {
        global $wpdb;

        $update_data = array();
        $format = array();

        if (isset($data['name'])) {
            $update_data['name'] = sanitize_text_field($data['name']);
            $format[] = '%s';
        }

        if (isset($data['points_cost'])) {
            $update_data['points_cost'] = intval($data['points_cost']);
            $format[] = '%d';
        }

        if (isset($data['is_active'])) {
            $update_data['is_active'] = intval($data['is_active']);
            $format[] = '%d';
        }

        if (isset($data['stock'])) {
            $update_data['stock'] = intval($data['stock']);
            $format[] = '%d';
        }

        return $wpdb->update(
            $wpdb->prefix . 'lexia_rewards',
            $update_data,
            array('id' => $reward_id),
            $format,
            array('%d')
        );
    }

    /**
     * Delete reward
     */
    public function delete_reward($reward_id) {
        global $wpdb;

        return $wpdb->delete(
            $wpdb->prefix . 'lexia_rewards',
            array('id' => $reward_id),
            array('%d')
        );
    }

    /**
     * Get reward types
     */
    public function get_reward_types() {
        return array(
            'coupon' => __('WooCommerce Coupon', 'lexia-gamification'),
            'discount_code' => __('Discount Code', 'lexia-gamification'),
            'digital_download' => __('Digital Download', 'lexia-gamification'),
            'physical' => __('Physical Product', 'lexia-gamification'),
            'content_access' => __('Content Access', 'lexia-gamification'),
            'service' => __('Service', 'lexia-gamification'),
            'custom' => __('Custom Reward', 'lexia-gamification'),
        );
    }
}
