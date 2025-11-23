<?php
/**
 * Shortcodes
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Shortcodes {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_shortcode('lexia_points', array($this, 'points_display'));
        add_shortcode('lexia_leaderboard', array($this, 'leaderboard'));
        add_shortcode('lexia_achievements', array($this, 'achievements'));
        add_shortcode('lexia_challenges', array($this, 'challenges'));
        add_shortcode('lexia_rewards', array($this, 'rewards'));
        add_shortcode('lexia_spin_wheel', array($this, 'spin_wheel'));
        add_shortcode('lexia_user_dashboard', array($this, 'user_dashboard'));
        add_shortcode('lexia_progress_bar', array($this, 'progress_bar'));
        add_shortcode('lexia_streak', array($this, 'streak'));
    }

    /**
     * Points display shortcode
     */
    public function points_display($atts) {
        if (!is_user_logged_in()) {
            return '';
        }

        $atts = shortcode_atts(array(
            'currency' => 'points',
            'show_label' => 'yes',
        ), $atts);

        $user_id = get_current_user_id();
        $points = Lexia_Gamification_Points_Engine::instance()->get_balance($user_id, $atts['currency']);
        $label = get_option('lexia_gamification_point_name_plural', 'Points');

        $output = '<span class="lexia-points-shortcode">';
        $output .= '<span class="lexia-points-value">' . number_format($points) . '</span>';
        if ($atts['show_label'] === 'yes') {
            $output .= ' <span class="lexia-points-label">' . esc_html($label) . '</span>';
        }
        $output .= '</span>';

        return $output;
    }

    /**
     * Leaderboard shortcode
     */
    public function leaderboard($atts) {
        $atts = shortcode_atts(array(
            'limit' => 10,
            'period' => 'all',
            'show_avatar' => 'yes',
        ), $atts);

        $leaderboard = Lexia_Gamification_Leaderboard::instance()->get_leaderboard(array(
            'limit' => intval($atts['limit']),
            'period' => $atts['period'],
        ));

        ob_start();
        ?>
        <div class="lexia-leaderboard">
            <div class="lexia-leaderboard-header">
                <button class="lexia-period-btn active" data-period="all"><?php _e('All Time', 'lexia-gamification'); ?></button>
                <button class="lexia-period-btn" data-period="monthly"><?php _e('Monthly', 'lexia-gamification'); ?></button>
                <button class="lexia-period-btn" data-period="weekly"><?php _e('Weekly', 'lexia-gamification'); ?></button>
            </div>
            <div class="lexia-leaderboard-list">
                <?php foreach ($leaderboard as $user): ?>
                    <div class="lexia-leaderboard-item <?php echo $user->rank <= 3 ? 'top-' . $user->rank : ''; ?>">
                        <span class="lexia-rank"><?php echo $user->rank; ?></span>
                        <?php if ($atts['show_avatar'] === 'yes'): ?>
                            <img src="<?php echo esc_url($user->avatar); ?>" class="lexia-avatar" alt="">
                        <?php endif; ?>
                        <span class="lexia-username"><?php echo esc_html($user->display_name); ?></span>
                        <span class="lexia-user-level" style="background-color: <?php echo esc_attr($user->level->color); ?>">
                            <?php echo esc_html($user->level->name); ?>
                        </span>
                        <span class="lexia-score"><?php echo number_format($user->total_points); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Achievements shortcode
     */
    public function achievements($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Please log in to view achievements.', 'lexia-gamification') . '</p>';
        }

        $atts = shortcode_atts(array(
            'show_locked' => 'yes',
        ), $atts);

        $user_id = get_current_user_id();
        $achievements = Lexia_Gamification_Achievements::instance()->get_user_achievements($user_id);

        ob_start();
        ?>
        <div class="lexia-achievements-grid">
            <?php foreach ($achievements as $achievement): ?>
                <?php if ($atts['show_locked'] === 'no' && !$achievement->completed) continue; ?>
                <div class="lexia-achievement <?php echo $achievement->completed ? 'completed' : 'locked'; ?> rarity-<?php echo esc_attr($achievement->rarity); ?>">
                    <div class="lexia-achievement-icon">
                        <?php if ($achievement->icon): ?>
                            <img src="<?php echo esc_url($achievement->icon); ?>" alt="">
                        <?php else: ?>
                            <span class="dashicons dashicons-awards"></span>
                        <?php endif; ?>
                    </div>
                    <div class="lexia-achievement-info">
                        <h4><?php echo esc_html($achievement->name); ?></h4>
                        <p><?php echo esc_html($achievement->description); ?></p>
                        <?php if ($achievement->completed): ?>
                            <span class="lexia-completed-date"><?php echo human_time_diff(strtotime($achievement->completed_at)); ?> ago</span>
                        <?php else: ?>
                            <div class="lexia-achievement-progress">
                                <div class="lexia-progress-bar">
                                    <div class="lexia-progress-fill" style="width: <?php echo min(100, ($achievement->progress / $achievement->trigger_value) * 100); ?>%"></div>
                                </div>
                                <span><?php echo $achievement->progress ?? 0; ?>/<?php echo $achievement->trigger_value; ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="lexia-achievement-reward">
                        +<?php echo $achievement->points_reward; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Challenges shortcode
     */
    public function challenges($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Please log in to view challenges.', 'lexia-gamification') . '</p>';
        }

        $atts = shortcode_atts(array(
            'type' => '',
        ), $atts);

        $user_id = get_current_user_id();
        $challenges = Lexia_Gamification_Challenges::instance()->get_user_challenges($user_id, $atts['type'] ?: null);

        ob_start();
        ?>
        <div class="lexia-challenges-list">
            <?php foreach ($challenges as $challenge): ?>
                <div class="lexia-challenge <?php echo $challenge->completed ? 'completed' : ''; ?>">
                    <div class="lexia-challenge-info">
                        <h4><?php echo esc_html($challenge->name); ?></h4>
                        <p><?php echo esc_html($challenge->description); ?></p>
                        <span class="lexia-challenge-type"><?php echo ucfirst($challenge->type); ?></span>
                    </div>
                    <div class="lexia-challenge-progress">
                        <div class="lexia-progress-bar">
                            <div class="lexia-progress-fill" style="width: <?php echo $challenge->progress_percent; ?>%"></div>
                        </div>
                        <span><?php echo $challenge->user_progress; ?>/<?php echo $challenge->trigger_value; ?></span>
                    </div>
                    <div class="lexia-challenge-reward">
                        +<?php echo $challenge->points_reward; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Rewards shortcode
     */
    public function rewards($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Please log in to view rewards.', 'lexia-gamification') . '</p>';
        }

        $user_id = get_current_user_id();
        $rewards = Lexia_Gamification_Rewards::instance()->get_available_rewards($user_id);

        ob_start();
        ?>
        <div class="lexia-rewards-grid">
            <?php foreach ($rewards as $reward): ?>
                <div class="lexia-reward-card <?php echo $reward->can_redeem ? 'available' : 'locked'; ?>">
                    <?php if ($reward->image): ?>
                        <img src="<?php echo esc_url($reward->image); ?>" class="lexia-reward-image" alt="">
                    <?php endif; ?>
                    <div class="lexia-reward-info">
                        <h4><?php echo esc_html($reward->name); ?></h4>
                        <p><?php echo esc_html($reward->description); ?></p>
                    </div>
                    <div class="lexia-reward-cost">
                        <?php echo number_format($reward->points_cost); ?> <?php echo esc_html(get_option('lexia_gamification_point_name_plural', 'Points')); ?>
                    </div>
                    <?php if ($reward->can_redeem && $reward->in_stock): ?>
                        <button class="lexia-redeem-btn" data-reward-id="<?php echo $reward->id; ?>">
                            <?php _e('Redeem', 'lexia-gamification'); ?>
                        </button>
                    <?php elseif (!$reward->in_stock): ?>
                        <span class="lexia-out-of-stock"><?php _e('Out of Stock', 'lexia-gamification'); ?></span>
                    <?php else: ?>
                        <span class="lexia-points-needed"><?php printf(__('Need %d more', 'lexia-gamification'), $reward->points_needed); ?></span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Spin wheel shortcode
     */
    public function spin_wheel($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Please log in to spin the wheel.', 'lexia-gamification'); ?></p>';
        }

        $user_id = get_current_user_id();
        $wheel = Lexia_Gamification_Spin_Wheel::instance()->get_wheel();

        if (!$wheel) {
            return '';
        }

        $can_spin = Lexia_Gamification_Spin_Wheel::instance()->can_spin($user_id, $wheel->id);
        $segments = json_decode($wheel->segments, true);

        ob_start();
        ?>
        <div class="lexia-spin-wheel-container" data-wheel-id="<?php echo $wheel->id; ?>">
            <div class="lexia-wheel">
                <div class="lexia-wheel-inner" id="lexia-wheel-spinner">
                    <?php foreach ($segments as $i => $segment): ?>
                        <div class="lexia-wheel-segment" style="--segment-color: <?php echo esc_attr($segment['color']); ?>; --segment-index: <?php echo $i; ?>; --total-segments: <?php echo count($segments); ?>">
                            <span><?php echo esc_html($segment['label']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="lexia-wheel-pointer"></div>
            </div>
            <div class="lexia-wheel-controls">
                <?php if ($can_spin['can_spin']): ?>
                    <button class="lexia-spin-btn" id="lexia-spin-button">
                        <?php _e('SPIN!', 'lexia-gamification'); ?>
                    </button>
                    <p class="lexia-spins-remaining">
                        <?php printf(__('%d spins remaining today', 'lexia-gamification'), $can_spin['spins_remaining']); ?>
                    </p>
                <?php else: ?>
                    <button class="lexia-spin-btn" disabled>
                        <?php _e('No spins available', 'lexia-gamification'); ?>
                    </button>
                    <p class="lexia-next-spin">
                        <?php _e('Come back tomorrow!', 'lexia-gamification'); ?>
                    </p>
                <?php endif; ?>
            </div>
            <div class="lexia-spin-result" id="lexia-spin-result" style="display: none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * User dashboard shortcode
     */
    public function user_dashboard($atts) {
        if (!is_user_logged_in()) {
            return '<p>' . __('Please log in to view your dashboard.', 'lexia-gamification') . '</p>';
        }

        $user_id = get_current_user_id();
        $data = Lexia_Gamification_Frontend::get_dashboard_data($user_id);

        ob_start();
        ?>
        <div class="lexia-user-dashboard">
            <div class="lexia-dashboard-header">
                <div class="lexia-user-stats">
                    <div class="lexia-stat">
                        <span class="lexia-stat-value"><?php echo number_format($data['points']['balance']); ?></span>
                        <span class="lexia-stat-label"><?php _e('Current Points', 'lexia-gamification'); ?></span>
                    </div>
                    <div class="lexia-stat">
                        <span class="lexia-stat-value"><?php echo number_format($data['points']['lifetime_earned']); ?></span>
                        <span class="lexia-stat-label"><?php _e('Lifetime Earned', 'lexia-gamification'); ?></span>
                    </div>
                    <div class="lexia-stat">
                        <span class="lexia-stat-value"><?php echo $data['streak']['current_streak']; ?></span>
                        <span class="lexia-stat-label"><?php _e('Day Streak', 'lexia-gamification'); ?></span>
                    </div>
                    <div class="lexia-stat">
                        <span class="lexia-stat-value"><?php echo $data['achievements_count']; ?></span>
                        <span class="lexia-stat-label"><?php _e('Achievements', 'lexia-gamification'); ?></span>
                    </div>
                </div>
            </div>

            <div class="lexia-dashboard-level">
                <div class="lexia-level-info">
                    <span class="lexia-current-level" style="background-color: <?php echo esc_attr($data['level']->color); ?>">
                        <?php echo esc_html($data['level']->name); ?>
                    </span>
                    <?php if (!$data['level_progress']['is_max_level']): ?>
                        <span class="lexia-next-level">
                            → <?php echo esc_html($data['level_progress']['next_level']->name); ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="lexia-level-progress-bar">
                    <div class="lexia-progress-fill" style="width: <?php echo $data['level_progress']['progress']; ?>%"></div>
                </div>
                <?php if (!$data['level_progress']['is_max_level']): ?>
                    <p class="lexia-progress-text">
                        <?php printf(__('%d points to next level', 'lexia-gamification'), $data['level_progress']['points_needed']); ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="lexia-recent-activity">
                <h3><?php _e('Recent Activity', 'lexia-gamification'); ?></h3>
                <ul>
                    <?php foreach ($data['recent_transactions'] as $transaction): ?>
                        <li>
                            <span class="lexia-activity-reason"><?php echo esc_html($transaction->reason); ?></span>
                            <span class="lexia-activity-points <?php echo $transaction->points > 0 ? 'positive' : 'negative'; ?>">
                                <?php echo $transaction->points > 0 ? '+' : ''; ?><?php echo $transaction->points; ?>
                            </span>
                            <span class="lexia-activity-date"><?php echo human_time_diff(strtotime($transaction->created_at)); ?> ago</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Progress bar shortcode
     */
    public function progress_bar($atts) {
        if (!is_user_logged_in()) {
            return '';
        }

        $user_id = get_current_user_id();
        $progress = Lexia_Gamification_User_Levels::instance()->get_level_progress($user_id);

        ob_start();
        ?>
        <div class="lexia-progress-bar-shortcode">
            <div class="lexia-progress-bar">
                <div class="lexia-progress-fill" style="width: <?php echo $progress['progress']; ?>%"></div>
            </div>
            <div class="lexia-progress-labels">
                <span><?php echo esc_html($progress['current_level']->name); ?></span>
                <?php if (!$progress['is_max_level']): ?>
                    <span><?php echo esc_html($progress['next_level']->name); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Streak shortcode
     */
    public function streak($atts) {
        if (!is_user_logged_in()) {
            return '';
        }

        $atts = shortcode_atts(array(
            'type' => 'login',
        ), $atts);

        $user_id = get_current_user_id();
        $streak = Lexia_Gamification_Streaks::instance()->get_streak($user_id, $atts['type']);

        ob_start();
        ?>
        <div class="lexia-streak-display">
            <span class="lexia-streak-icon">🔥</span>
            <span class="lexia-streak-value"><?php echo $streak['current_streak']; ?></span>
            <span class="lexia-streak-label"><?php _e('day streak', 'lexia-gamification'); ?></span>
        </div>
        <?php
        return ob_get_clean();
    }
}
