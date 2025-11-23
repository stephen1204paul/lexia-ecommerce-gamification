<?php
/**
 * FluentCart / SureCart Integration
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_FluentCart {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // FluentCart hooks
        add_action('fluent_cart/order_completed', array($this, 'on_fluent_order_completed'));
        add_action('fluent_cart/order_refunded', array($this, 'on_fluent_order_refunded'));

        // SureCart hooks
        add_action('surecart/purchase_created', array($this, 'on_surecart_purchase'));
        add_action('surecart/purchase_refunded', array($this, 'on_surecart_refund'));

        // General e-commerce hook for custom integrations
        add_action('lexia_ecommerce_purchase', array($this, 'on_generic_purchase'), 10, 3);
    }

    /**
     * FluentCart order completed
     */
    public function on_fluent_order_completed($order) {
        if (!$order || !isset($order['customer_id'])) {
            return;
        }

        $user_id = $order['customer_id'];
        $order_id = $order['id'] ?? 0;
        $total = $order['total'] ?? 0;

        $this->award_purchase_points($user_id, $total, 'fluent_order', $order_id);
    }

    /**
     * FluentCart order refunded
     */
    public function on_fluent_order_refunded($order) {
        if (!$order || !isset($order['customer_id'])) {
            return;
        }

        $user_id = $order['customer_id'];
        $order_id = $order['id'] ?? 0;

        $this->handle_refund($user_id, 'fluent_order', $order_id);
    }

    /**
     * SureCart purchase
     */
    public function on_surecart_purchase($purchase) {
        if (!$purchase) return;

        $user_id = $purchase->customer->user_id ?? 0;
        if (!$user_id) return;

        $total = $purchase->total_amount / 100; // SureCart uses cents
        $purchase_id = $purchase->id;

        $this->award_purchase_points($user_id, $total, 'surecart_purchase', $purchase_id);
    }

    /**
     * SureCart refund
     */
    public function on_surecart_refund($purchase) {
        if (!$purchase) return;

        $user_id = $purchase->customer->user_id ?? 0;
        if (!$user_id) return;

        $this->handle_refund($user_id, 'surecart_purchase', $purchase->id);
    }

    /**
     * Generic purchase handler
     */
    public function on_generic_purchase($user_id, $total, $reference_id = null) {
        $this->award_purchase_points($user_id, $total, 'generic_purchase', $reference_id);
    }

    /**
     * Award purchase points
     */
    private function award_purchase_points($user_id, $total, $reference_type, $reference_id) {
        global $wpdb;

        // Check if already awarded
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}lexia_points_transactions
             WHERE user_id = %d AND reference_type = %s AND reference_id = %s AND type = 'earn'",
            $user_id, $reference_type, $reference_id
        ));

        if ($existing) {
            return;
        }

        $points_per_dollar = get_option('lexia_gamification_ecom_points_per_dollar', 1);
        $points = floor($total * $points_per_dollar);

        if ($points > 0) {
            Lexia_Gamification_Points_Engine::instance()->add_points(
                $user_id,
                $points,
                sprintf(__('Purchase #%s', 'lexia-gamification'), $reference_id),
                'points',
                $reference_type,
                $reference_id
            );

            do_action('lexia_trigger_fired', $user_id, 'purchase', 1);
        }
    }

    /**
     * Handle refund
     */
    private function handle_refund($user_id, $reference_type, $reference_id) {
        global $wpdb;

        $points_awarded = $wpdb->get_var($wpdb->prepare(
            "SELECT points FROM {$wpdb->prefix}lexia_points_transactions
             WHERE user_id = %d AND reference_type = %s AND reference_id = %s AND type = 'earn'",
            $user_id, $reference_type, $reference_id
        ));

        if ($points_awarded) {
            Lexia_Gamification_Points_Engine::instance()->deduct_points(
                $user_id,
                $points_awarded,
                sprintf(__('Refund #%s', 'lexia-gamification'), $reference_id),
                'points',
                'refund',
                $reference_id
            );
        }
    }
}
