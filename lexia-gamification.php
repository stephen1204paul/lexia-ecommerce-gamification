<?php
/**
 * Plugin Name: Lexia Gamification
 * Plugin URI: https://lexia.dev/gamification
 * Description: Psychology-driven gamification plugin that transforms WordPress sites into engagement powerhouses with points, rewards, challenges, and behavioral triggers.
 * Version: 1.0.0
 * Author: Lexia
 * Author URI: https://lexia.dev
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: lexia-gamification
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('LEXIA_GAMIFICATION_VERSION', '1.0.0');
define('LEXIA_GAMIFICATION_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('LEXIA_GAMIFICATION_PLUGIN_URL', plugin_dir_url(__FILE__));
define('LEXIA_GAMIFICATION_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main plugin class
 */
final class Lexia_Gamification {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    private function load_dependencies() {
        // Core classes
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-database.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-points-engine.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-user-levels.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-rewards.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-challenges.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-achievements.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-notifications.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-triggers.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-leaderboard.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-spin-wheel.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-streaks.php';

        // Admin
        if (is_admin()) {
            require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'admin/class-admin.php';
        }

        // Frontend
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'public/class-frontend.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'public/class-shortcodes.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'public/class-widgets.php';

        // REST API
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'includes/class-rest-api.php';

        // Integrations
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'integrations/class-woocommerce.php';
        require_once LEXIA_GAMIFICATION_PLUGIN_DIR . 'integrations/class-fluentcart.php';
    }

    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        add_action('plugins_loaded', array($this, 'init'));
        add_action('init', array($this, 'load_textdomain'));
    }

    public function init() {
        // Initialize components
        Lexia_Gamification_Database::instance();
        Lexia_Gamification_Points_Engine::instance();
        Lexia_Gamification_User_Levels::instance();
        Lexia_Gamification_Rewards::instance();
        Lexia_Gamification_Challenges::instance();
        Lexia_Gamification_Achievements::instance();
        Lexia_Gamification_Notifications::instance();
        Lexia_Gamification_Triggers::instance();
        Lexia_Gamification_Leaderboard::instance();
        Lexia_Gamification_Spin_Wheel::instance();
        Lexia_Gamification_Streaks::instance();

        if (is_admin()) {
            Lexia_Gamification_Admin::instance();
        }

        Lexia_Gamification_Frontend::instance();
        Lexia_Gamification_Shortcodes::instance();
        Lexia_Gamification_Widgets::instance();
        Lexia_Gamification_REST_API::instance();

        // Load integrations
        Lexia_Gamification_WooCommerce::instance();
        Lexia_Gamification_FluentCart::instance();

        do_action('lexia_gamification_loaded');
    }

    public function activate() {
        Lexia_Gamification_Database::create_tables();
        $this->set_default_options();
        flush_rewrite_rules();
    }

    public function deactivate() {
        flush_rewrite_rules();
    }

    private function set_default_options() {
        $defaults = array(
            'point_name_singular' => 'Point',
            'point_name_plural' => 'Points',
            'secondary_currency_name' => 'Gems',
            'enable_leaderboard' => true,
            'enable_notifications' => true,
            'enable_sound_effects' => true,
            'enable_animations' => true,
            'points_expiry_days' => 365,
            'new_user_bonus' => 100,
            'daily_login_bonus' => 10,
            'streak_multiplier' => 1.1,
            'enable_fraud_detection' => true,
            'max_points_per_day' => 1000,
        );

        foreach ($defaults as $key => $value) {
            if (get_option('lexia_gamification_' . $key) === false) {
                update_option('lexia_gamification_' . $key, $value);
            }
        }
    }

    public function load_textdomain() {
        load_plugin_textdomain(
            'lexia-gamification',
            false,
            dirname(LEXIA_GAMIFICATION_PLUGIN_BASENAME) . '/languages'
        );
    }
}

// Initialize plugin
function lexia_gamification() {
    return Lexia_Gamification::instance();
}

// Helper functions
function lexia_get_user_points($user_id = null, $currency = 'points') {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    return Lexia_Gamification_Points_Engine::instance()->get_balance($user_id, $currency);
}

function lexia_add_points($user_id, $points, $reason = '', $currency = 'points') {
    return Lexia_Gamification_Points_Engine::instance()->add_points($user_id, $points, $reason, $currency);
}

function lexia_deduct_points($user_id, $points, $reason = '', $currency = 'points') {
    return Lexia_Gamification_Points_Engine::instance()->deduct_points($user_id, $points, $reason, $currency);
}

function lexia_get_user_level($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    return Lexia_Gamification_User_Levels::instance()->get_user_level($user_id);
}

function lexia_get_user_achievements($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    return Lexia_Gamification_Achievements::instance()->get_user_achievements($user_id);
}

// Start the plugin
lexia_gamification();
