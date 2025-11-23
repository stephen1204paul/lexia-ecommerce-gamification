<?php
/**
 * WooCommerce Integration
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_WooCommerce {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        if (!class_exists('WooCommerce')) {
            return;
        }

        // Order hooks
        add_action('woocommerce_order_status_completed', array($this, 'on_order_completed'));
        add_action('woocommerce_order_status_refunded', array($this, 'on_order_refunded'));

        // Review hooks
        add_action('comment_post', array($this, 'on_review_posted'), 10, 3);

        // Checkout - points redemption
        add_action('woocommerce_cart_totals_after_order_total', array($this, 'show_points_redemption'));
        add_action('woocommerce_review_order_after_order_total', array($this, 'show_points_redemption'));
        add_action('wp_ajax_lexia_apply_points_discount', array($this, 'apply_points_discount'));
        add_action('wp_ajax_lexia_remove_points_discount', array($this, 'remove_points_discount'));

        // Apply stored discount
        add_action('woocommerce_cart_calculate_fees', array($this, 'apply_cart_discount'));

        // Display points to earn
        add_action('woocommerce_after_add_to_cart_button', array($this, 'show_points_to_earn'));

        // My Account
        add_filter('woocommerce_account_menu_items', array($this, 'add_account_menu_item'));
        add_action('woocommerce_account_gamification_endpoint', array($this, 'account_gamification_content'));

        // Register endpoint
        add_action('init', array($this, 'add_endpoints'));
    }

    /**
     * Add endpoints
     */
    public function add_endpoints() {
        add_rewrite_endpoint('gamification', EP_ROOT | EP_PAGES);
    }

    /**
     * Order completed - award points
     */
    public function on_order_completed($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) return;

        $user_id = $order->get_user_id();
        if (!$user_id) return;

        // Check if already awarded
        if ($order->get_meta('_lexia_points_awarded')) {
            return;
        }

        // Calculate points
        $points = $this->calculate_order_points($order);

        if ($points > 0) {
            Lexia_Gamification_Points_Engine::instance()->add_points(
                $user_id,
                $points,
                sprintf(__('Purchase: Order #%s', 'lexia-gamification'), $order_id),
                'points',
                'order',
                $order_id
            );

            $order->update_meta_data('_lexia_points_awarded', $points);
            $order->save();

            // Fire trigger for challenges/achievements
            do_action('lexia_trigger_fired', $user_id, 'purchase', 1);
        }
    }

    /**
     * Calculate points for order
     */
    private function calculate_order_points($order) {
        $points_per_dollar = get_option('lexia_gamification_woo_points_per_dollar', 1);
        $order_total = $order->get_total() - $order->get_total_refunded();

        // Exclude shipping and tax if configured
        if (get_option('lexia_gamification_woo_exclude_shipping', false)) {
            $order_total -= $order->get_shipping_total();
        }

        if (get_option('lexia_gamification_woo_exclude_tax', false)) {
            $order_total -= $order->get_total_tax();
        }

        $points = floor($order_total * $points_per_dollar);

        // Apply product-specific points
        foreach ($order->get_items() as $item) {
            $product_id = $item->get_product_id();
            $product_points = get_post_meta($product_id, '_lexia_bonus_points', true);

            if ($product_points) {
                $points += intval($product_points) * $item->get_quantity();
            }
        }

        return apply_filters('lexia_woo_order_points', $points, $order);
    }

    /**
     * Order refunded - deduct points
     */
    public function on_order_refunded($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) return;

        $user_id = $order->get_user_id();
        if (!$user_id) return;

        $points_awarded = $order->get_meta('_lexia_points_awarded');
        if (!$points_awarded) return;

        Lexia_Gamification_Points_Engine::instance()->deduct_points(
            $user_id,
            $points_awarded,
            sprintf(__('Refund: Order #%s', 'lexia-gamification'), $order_id),
            'points',
            'refund',
            $order_id
        );

        $order->delete_meta_data('_lexia_points_awarded');
        $order->save();
    }

    /**
     * Review posted - award points
     */
    public function on_review_posted($comment_id, $approved, $commentdata) {
        if ($approved !== 1 && $approved !== '1') {
            return;
        }

        $comment = get_comment($comment_id);

        if ($comment->comment_type !== 'review') {
            return;
        }

        $user_id = $comment->user_id;
        if (!$user_id) return;

        $points = get_option('lexia_gamification_woo_review_points', 25);

        if ($points > 0) {
            Lexia_Gamification_Points_Engine::instance()->add_points(
                $user_id,
                $points,
                __('Product review', 'lexia-gamification'),
                'points',
                'review',
                $comment_id
            );

            do_action('lexia_trigger_fired', $user_id, 'review', 1);
        }
    }

    /**
     * Show points redemption at checkout
     */
    public function show_points_redemption() {
        if (!is_user_logged_in()) {
            return;
        }

        $user_id = get_current_user_id();
        $points = Lexia_Gamification_Points_Engine::instance()->get_balance($user_id);

        if ($points <= 0) {
            return;
        }

        $points_value = get_option('lexia_gamification_woo_points_value', 0.01);
        $max_discount_percent = get_option('lexia_gamification_woo_max_discount', 50);
        $cart_total = WC()->cart->get_subtotal();
        $max_discount = $cart_total * ($max_discount_percent / 100);

        $available_discount = min($points * $points_value, $max_discount);
        $points_needed = ceil($available_discount / $points_value);

        $applied = WC()->session->get('lexia_points_discount', 0);
        ?>
        <tr class="lexia-points-redemption">
            <th><?php _e('Redeem Points', 'lexia-gamification'); ?></th>
            <td>
                <?php if ($applied > 0): ?>
                    <span class="lexia-applied-discount">
                        <?php printf(__('-%s applied (%d points)', 'lexia-gamification'), wc_price($applied), WC()->session->get('lexia_points_used', 0)); ?>
                    </span>
                    <button type="button" class="button lexia-remove-points" onclick="lexiaRemovePointsDiscount()">
                        <?php _e('Remove', 'lexia-gamification'); ?>
                    </button>
                <?php else: ?>
                    <div class="lexia-points-info">
                        <span><?php printf(__('You have %d points (worth %s)', 'lexia-gamification'), $points, wc_price($available_discount)); ?></span>
                    </div>
                    <div class="lexia-points-apply">
                        <input type="number" id="lexia-points-to-use" min="0" max="<?php echo $points_needed; ?>" value="<?php echo $points_needed; ?>" class="input-text">
                        <button type="button" class="button" onclick="lexiaApplyPointsDiscount()">
                            <?php _e('Apply', 'lexia-gamification'); ?>
                        </button>
                    </div>
                <?php endif; ?>
            </td>
        </tr>
        <script>
        function lexiaApplyPointsDiscount() {
            var points = document.getElementById('lexia-points-to-use').value;
            jQuery.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                action: 'lexia_apply_points_discount',
                points: points,
                nonce: '<?php echo wp_create_nonce('lexia_points_checkout'); ?>'
            }, function() {
                jQuery('body').trigger('update_checkout');
            });
        }
        function lexiaRemovePointsDiscount() {
            jQuery.post('<?php echo admin_url('admin-ajax.php'); ?>', {
                action: 'lexia_remove_points_discount',
                nonce: '<?php echo wp_create_nonce('lexia_points_checkout'); ?>'
            }, function() {
                jQuery('body').trigger('update_checkout');
            });
        }
        </script>
        <?php
    }

    /**
     * Apply points discount
     */
    public function apply_points_discount() {
        check_ajax_referer('lexia_points_checkout', 'nonce');

        $user_id = get_current_user_id();
        $points_to_use = intval($_POST['points']);
        $available_points = Lexia_Gamification_Points_Engine::instance()->get_balance($user_id);

        $points_to_use = min($points_to_use, $available_points);
        $points_value = get_option('lexia_gamification_woo_points_value', 0.01);
        $discount = $points_to_use * $points_value;

        WC()->session->set('lexia_points_discount', $discount);
        WC()->session->set('lexia_points_used', $points_to_use);

        wp_send_json_success();
    }

    /**
     * Remove points discount
     */
    public function remove_points_discount() {
        check_ajax_referer('lexia_points_checkout', 'nonce');

        WC()->session->set('lexia_points_discount', 0);
        WC()->session->set('lexia_points_used', 0);

        wp_send_json_success();
    }

    /**
     * Apply cart discount
     */
    public function apply_cart_discount($cart) {
        $discount = WC()->session->get('lexia_points_discount', 0);

        if ($discount > 0) {
            $cart->add_fee(__('Points Redemption', 'lexia-gamification'), -$discount);
        }
    }

    /**
     * Show points to earn on product page
     */
    public function show_points_to_earn() {
        global $product;

        if (!$product) return;

        $points_per_dollar = get_option('lexia_gamification_woo_points_per_dollar', 1);
        $price = $product->get_price();
        $points = floor($price * $points_per_dollar);

        $bonus_points = get_post_meta($product->get_id(), '_lexia_bonus_points', true);
        if ($bonus_points) {
            $points += intval($bonus_points);
        }

        if ($points > 0) {
            $point_name = get_option('lexia_gamification_point_name_plural', 'Points');
            echo '<div class="lexia-product-points">';
            printf(__('Earn %d %s with this purchase', 'lexia-gamification'), $points, esc_html($point_name));
            echo '</div>';
        }
    }

    /**
     * Add My Account menu item
     */
    public function add_account_menu_item($items) {
        $items['gamification'] = __('Rewards & Points', 'lexia-gamification');
        return $items;
    }

    /**
     * Account gamification content
     */
    public function account_gamification_content() {
        echo do_shortcode('[lexia_user_dashboard]');
    }
}
