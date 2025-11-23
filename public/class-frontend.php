<?php
/**
 * Frontend Display
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Frontend {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_footer', array($this, 'render_floating_widget'));
        add_action('wp_footer', array($this, 'render_notification_container'));
    }

    /**
     * Enqueue frontend scripts
     */
    public function enqueue_scripts() {
        wp_enqueue_style(
            'lexia-gamification',
            LEXIA_GAMIFICATION_PLUGIN_URL . 'public/css/frontend.css',
            array(),
            LEXIA_GAMIFICATION_VERSION
        );

        wp_enqueue_script(
            'lexia-gamification',
            LEXIA_GAMIFICATION_PLUGIN_URL . 'public/js/frontend.js',
            array('jquery'),
            LEXIA_GAMIFICATION_VERSION,
            true
        );

        $user_id = get_current_user_id();
        $user_data = array();

        if ($user_id) {
            $points_engine = Lexia_Gamification_Points_Engine::instance();
            $levels = Lexia_Gamification_User_Levels::instance();

            $user_data = array(
                'points' => $points_engine->get_balance($user_id),
                'level' => $levels->get_user_level($user_id),
                'level_progress' => $levels->get_level_progress($user_id),
                'unread_notifications' => Lexia_Gamification_Notifications::instance()->get_unread_count($user_id),
            );
        }

        wp_localize_script('lexia-gamification', 'lexiaGamificationData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'restUrl' => rest_url('lexia-gamification/v1/'),
            'nonce' => wp_create_nonce('lexia_gamification_nonce'),
            'isLoggedIn' => is_user_logged_in(),
            'userId' => $user_id,
            'user' => $user_data,
            'settings' => array(
                'pointName' => get_option('lexia_gamification_point_name_plural', 'Points'),
                'enableAnimations' => get_option('lexia_gamification_enable_animations', true),
                'enableSounds' => get_option('lexia_gamification_enable_sound_effects', true),
            ),
        ));
    }

    /**
     * Render floating points widget
     */
    public function render_floating_widget() {
        if (!is_user_logged_in()) {
            return;
        }

        $user_id = get_current_user_id();
        $points = Lexia_Gamification_Points_Engine::instance()->get_balance($user_id);
        $level = Lexia_Gamification_User_Levels::instance()->get_user_level($user_id);
        $progress = Lexia_Gamification_User_Levels::instance()->get_level_progress($user_id);
        $notifications = Lexia_Gamification_Notifications::instance()->get_unread_count($user_id);
        ?>
        <div id="lexia-floating-widget" class="lexia-floating-widget">
            <div class="lexia-widget-toggle">
                <span class="lexia-points-display">
                    <span class="lexia-points-value"><?php echo number_format($points); ?></span>
                    <span class="lexia-points-label"><?php echo esc_html(get_option('lexia_gamification_point_name_plural', 'Points')); ?></span>
                </span>
                <?php if ($notifications > 0): ?>
                    <span class="lexia-notification-badge"><?php echo $notifications; ?></span>
                <?php endif; ?>
            </div>

            <div class="lexia-widget-panel" style="display: none;">
                <div class="lexia-widget-header">
                    <div class="lexia-user-level">
                        <span class="lexia-level-badge" style="background-color: <?php echo esc_attr($level->color); ?>">
                            <?php echo esc_html($level->name); ?>
                        </span>
                    </div>
                    <div class="lexia-level-progress">
                        <div class="lexia-progress-bar">
                            <div class="lexia-progress-fill" style="width: <?php echo $progress['progress']; ?>%"></div>
                        </div>
                        <?php if (!$progress['is_max_level']): ?>
                            <span class="lexia-progress-text">
                                <?php printf(__('%d points to %s', 'lexia-gamification'), $progress['points_needed'], $progress['next_level']->name); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="lexia-widget-nav">
                    <a href="#" data-tab="dashboard"><?php _e('Dashboard', 'lexia-gamification'); ?></a>
                    <a href="#" data-tab="challenges"><?php _e('Challenges', 'lexia-gamification'); ?></a>
                    <a href="#" data-tab="rewards"><?php _e('Rewards', 'lexia-gamification'); ?></a>
                    <a href="#" data-tab="leaderboard"><?php _e('Leaderboard', 'lexia-gamification'); ?></a>
                </div>

                <div class="lexia-widget-content" id="lexia-widget-content">
                    <!-- Content loaded via AJAX -->
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render notification container
     */
    public function render_notification_container() {
        ?>
        <div id="lexia-notifications-container" class="lexia-notifications-container"></div>
        <?php
    }

    /**
     * Get user dashboard data
     */
    public static function get_dashboard_data($user_id) {
        $points_engine = Lexia_Gamification_Points_Engine::instance();
        $stats = $points_engine->get_lifetime_stats($user_id);

        return array(
            'points' => $stats,
            'level' => Lexia_Gamification_User_Levels::instance()->get_user_level($user_id),
            'level_progress' => Lexia_Gamification_User_Levels::instance()->get_level_progress($user_id),
            'streak' => Lexia_Gamification_Streaks::instance()->get_streak($user_id, 'login'),
            'achievements_count' => Lexia_Gamification_Achievements::instance()->get_user_achievement_count($user_id),
            'recent_transactions' => $points_engine->get_transactions($user_id, 'points', 5),
        );
    }
}
