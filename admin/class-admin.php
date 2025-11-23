<?php
/**
 * Admin Dashboard
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Admin {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', array($this, 'add_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_lexia_admin_get_stats', array($this, 'ajax_get_stats'));
        add_action('wp_ajax_lexia_admin_save_settings', array($this, 'ajax_save_settings'));
    }

    /**
     * Add admin menu
     */
    public function add_menu() {
        add_menu_page(
            __('Gamification', 'lexia-gamification'),
            __('Gamification', 'lexia-gamification'),
            'manage_options',
            'lexia-gamification',
            array($this, 'render_dashboard'),
            'dashicons-awards',
            30
        );

        add_submenu_page(
            'lexia-gamification',
            __('Dashboard', 'lexia-gamification'),
            __('Dashboard', 'lexia-gamification'),
            'manage_options',
            'lexia-gamification',
            array($this, 'render_dashboard')
        );

        add_submenu_page(
            'lexia-gamification',
            __('Points & Triggers', 'lexia-gamification'),
            __('Points & Triggers', 'lexia-gamification'),
            'manage_options',
            'lexia-gamification-triggers',
            array($this, 'render_triggers')
        );

        add_submenu_page(
            'lexia-gamification',
            __('Levels', 'lexia-gamification'),
            __('Levels', 'lexia-gamification'),
            'manage_options',
            'lexia-gamification-levels',
            array($this, 'render_levels')
        );

        add_submenu_page(
            'lexia-gamification',
            __('Rewards', 'lexia-gamification'),
            __('Rewards', 'lexia-gamification'),
            'manage_options',
            'lexia-gamification-rewards',
            array($this, 'render_rewards')
        );

        add_submenu_page(
            'lexia-gamification',
            __('Challenges', 'lexia-gamification'),
            __('Challenges', 'lexia-gamification'),
            'manage_options',
            'lexia-gamification-challenges',
            array($this, 'render_challenges')
        );

        add_submenu_page(
            'lexia-gamification',
            __('Achievements', 'lexia-gamification'),
            __('Achievements', 'lexia-gamification'),
            'manage_options',
            'lexia-gamification-achievements',
            array($this, 'render_achievements')
        );

        add_submenu_page(
            'lexia-gamification',
            __('Users', 'lexia-gamification'),
            __('Users', 'lexia-gamification'),
            'manage_options',
            'lexia-gamification-users',
            array($this, 'render_users')
        );

        add_submenu_page(
            'lexia-gamification',
            __('Settings', 'lexia-gamification'),
            __('Settings', 'lexia-gamification'),
            'manage_options',
            'lexia-gamification-settings',
            array($this, 'render_settings')
        );
    }

    /**
     * Enqueue admin scripts
     */
    public function enqueue_scripts($hook) {
        if (strpos($hook, 'lexia-gamification') === false) {
            return;
        }

        wp_enqueue_style(
            'lexia-gamification-admin',
            LEXIA_GAMIFICATION_PLUGIN_URL . 'admin/css/admin.css',
            array(),
            LEXIA_GAMIFICATION_VERSION
        );

        wp_enqueue_script(
            'lexia-gamification-admin',
            LEXIA_GAMIFICATION_PLUGIN_URL . 'admin/js/admin.js',
            array('jquery', 'wp-element', 'wp-components', 'wp-api-fetch'),
            LEXIA_GAMIFICATION_VERSION,
            true
        );

        wp_localize_script('lexia-gamification-admin', 'lexiaGamification', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'restUrl' => rest_url('lexia-gamification/v1/'),
            'nonce' => wp_create_nonce('lexia_gamification_admin'),
            'restNonce' => wp_create_nonce('wp_rest'),
        ));
    }

    /**
     * Render dashboard
     */
    public function render_dashboard() {
        $stats = $this->get_dashboard_stats();
        ?>
        <div class="wrap lexia-admin">
            <h1><?php _e('Gamification Dashboard', 'lexia-gamification'); ?></h1>

            <div class="lexia-stats-grid">
                <div class="lexia-stat-card">
                    <h3><?php _e('Active Users', 'lexia-gamification'); ?></h3>
                    <div class="stat-value"><?php echo number_format($stats['active_users']); ?></div>
                    <div class="stat-label"><?php _e('Last 30 days', 'lexia-gamification'); ?></div>
                </div>

                <div class="lexia-stat-card">
                    <h3><?php _e('Points Earned', 'lexia-gamification'); ?></h3>
                    <div class="stat-value"><?php echo number_format($stats['total_points_earned']); ?></div>
                    <div class="stat-label"><?php _e('Last 30 days', 'lexia-gamification'); ?></div>
                </div>

                <div class="lexia-stat-card">
                    <h3><?php _e('Rewards Redeemed', 'lexia-gamification'); ?></h3>
                    <div class="stat-value"><?php echo number_format($stats['rewards_redeemed']); ?></div>
                    <div class="stat-label"><?php _e('Last 30 days', 'lexia-gamification'); ?></div>
                </div>

                <div class="lexia-stat-card">
                    <h3><?php _e('Challenges Completed', 'lexia-gamification'); ?></h3>
                    <div class="stat-value"><?php echo number_format($stats['challenges_completed']); ?></div>
                    <div class="stat-label"><?php _e('Last 30 days', 'lexia-gamification'); ?></div>
                </div>
            </div>

            <div class="lexia-admin-panels">
                <div class="lexia-panel">
                    <h2><?php _e('Top Users', 'lexia-gamification'); ?></h2>
                    <?php $this->render_top_users(); ?>
                </div>

                <div class="lexia-panel">
                    <h2><?php _e('Recent Activity', 'lexia-gamification'); ?></h2>
                    <?php $this->render_recent_activity(); ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Get dashboard stats
     */
    private function get_dashboard_stats() {
        global $wpdb;

        $thirty_days_ago = date('Y-m-d', strtotime('-30 days'));

        return array(
            'active_users' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT user_id) FROM {$wpdb->prefix}lexia_points_transactions WHERE created_at >= %s",
                $thirty_days_ago
            )),
            'total_points_earned' => $wpdb->get_var($wpdb->prepare(
                "SELECT SUM(points) FROM {$wpdb->prefix}lexia_points_transactions WHERE type = 'earn' AND created_at >= %s",
                $thirty_days_ago
            )) ?: 0,
            'rewards_redeemed' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_redemptions WHERE created_at >= %s",
                $thirty_days_ago
            )),
            'challenges_completed' => $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_user_challenges WHERE completed = 1 AND completed_at >= %s",
                $thirty_days_ago
            )),
        );
    }

    /**
     * Render top users
     */
    private function render_top_users() {
        $leaderboard = Lexia_Gamification_Points_Engine::instance()->get_leaderboard('points', 'monthly', 5);

        if (empty($leaderboard)) {
            echo '<p>' . __('No data yet.', 'lexia-gamification') . '</p>';
            return;
        }

        echo '<table class="wp-list-table widefat striped">';
        echo '<thead><tr><th>' . __('User', 'lexia-gamification') . '</th><th>' . __('Points', 'lexia-gamification') . '</th></tr></thead>';
        echo '<tbody>';
        foreach ($leaderboard as $user) {
            echo '<tr>';
            echo '<td>' . esc_html($user->display_name) . '</td>';
            echo '<td>' . number_format($user->total_points ?? $user->lifetime_earned) . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    }

    /**
     * Render recent activity
     */
    private function render_recent_activity() {
        global $wpdb;

        $activities = $wpdb->get_results(
            "SELECT a.*, u.display_name
             FROM {$wpdb->prefix}lexia_activity_log a
             JOIN {$wpdb->users} u ON a.user_id = u.ID
             ORDER BY a.created_at DESC
             LIMIT 10"
        );

        if (empty($activities)) {
            echo '<p>' . __('No activity yet.', 'lexia-gamification') . '</p>';
            return;
        }

        echo '<table class="wp-list-table widefat striped">';
        echo '<thead><tr><th>' . __('User', 'lexia-gamification') . '</th><th>' . __('Action', 'lexia-gamification') . '</th><th>' . __('Points', 'lexia-gamification') . '</th><th>' . __('Date', 'lexia-gamification') . '</th></tr></thead>';
        echo '<tbody>';
        foreach ($activities as $activity) {
            echo '<tr>';
            echo '<td>' . esc_html($activity->display_name) . '</td>';
            echo '<td>' . esc_html($activity->description) . '</td>';
            echo '<td>' . ($activity->points_earned > 0 ? '+' : '') . $activity->points_earned . '</td>';
            echo '<td>' . human_time_diff(strtotime($activity->created_at)) . ' ago</td>';
            echo '</tr>';
        }
        echo '</tbody></table>';
    }

    /**
     * Render other pages
     */
    public function render_triggers() {
        include LEXIA_GAMIFICATION_PLUGIN_DIR . 'admin/views/triggers.php';
    }

    public function render_levels() {
        include LEXIA_GAMIFICATION_PLUGIN_DIR . 'admin/views/levels.php';
    }

    public function render_rewards() {
        include LEXIA_GAMIFICATION_PLUGIN_DIR . 'admin/views/rewards.php';
    }

    public function render_challenges() {
        include LEXIA_GAMIFICATION_PLUGIN_DIR . 'admin/views/challenges.php';
    }

    public function render_achievements() {
        include LEXIA_GAMIFICATION_PLUGIN_DIR . 'admin/views/achievements.php';
    }

    public function render_users() {
        include LEXIA_GAMIFICATION_PLUGIN_DIR . 'admin/views/users.php';
    }

    public function render_settings() {
        include LEXIA_GAMIFICATION_PLUGIN_DIR . 'admin/views/settings.php';
    }

    /**
     * AJAX: Get stats
     */
    public function ajax_get_stats() {
        check_ajax_referer('lexia_gamification_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        wp_send_json_success($this->get_dashboard_stats());
    }

    /**
     * AJAX: Save settings
     */
    public function ajax_save_settings() {
        check_ajax_referer('lexia_gamification_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $settings = $_POST['settings'] ?? array();

        foreach ($settings as $key => $value) {
            update_option('lexia_gamification_' . sanitize_key($key), sanitize_text_field($value));
        }

        wp_send_json_success(__('Settings saved.', 'lexia-gamification'));
    }
}
