<?php
/**
 * WordPress Widgets
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Widgets {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('widgets_init', array($this, 'register_widgets'));
    }

    public function register_widgets() {
        register_widget('Lexia_Widget_Points');
        register_widget('Lexia_Widget_Leaderboard');
        register_widget('Lexia_Widget_Challenges');
    }
}

/**
 * Points Widget
 */
class Lexia_Widget_Points extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'lexia_points',
            __('Gamification - Points', 'lexia-gamification'),
            array('description' => __('Display user points and level', 'lexia-gamification'))
        );
    }

    public function widget($args, $instance) {
        if (!is_user_logged_in()) {
            return;
        }

        echo $args['before_widget'];

        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }

        $user_id = get_current_user_id();
        $points = Lexia_Gamification_Points_Engine::instance()->get_balance($user_id);
        $level = Lexia_Gamification_User_Levels::instance()->get_user_level($user_id);
        $progress = Lexia_Gamification_User_Levels::instance()->get_level_progress($user_id);
        ?>
        <div class="lexia-points-widget">
            <div class="lexia-points-display">
                <span class="lexia-points-value"><?php echo number_format($points); ?></span>
                <span class="lexia-points-label"><?php echo esc_html(get_option('lexia_gamification_point_name_plural', 'Points')); ?></span>
            </div>
            <div class="lexia-level-display">
                <span class="lexia-level-badge" style="background-color: <?php echo esc_attr($level->color); ?>">
                    <?php echo esc_html($level->name); ?>
                </span>
                <div class="lexia-progress-bar">
                    <div class="lexia-progress-fill" style="width: <?php echo $progress['progress']; ?>%"></div>
                </div>
            </div>
        </div>
        <?php

        echo $args['after_widget'];
    }

    public function form($instance) {
        $title = !empty($instance['title']) ? $instance['title'] : __('My Points', 'lexia-gamification');
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php _e('Title:', 'lexia-gamification'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        <?php
    }

    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? sanitize_text_field($new_instance['title']) : '';
        return $instance;
    }
}

/**
 * Leaderboard Widget
 */
class Lexia_Widget_Leaderboard extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'lexia_leaderboard',
            __('Gamification - Leaderboard', 'lexia-gamification'),
            array('description' => __('Display top users', 'lexia-gamification'))
        );
    }

    public function widget($args, $instance) {
        echo $args['before_widget'];

        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }

        $limit = !empty($instance['limit']) ? intval($instance['limit']) : 5;
        $leaderboard = Lexia_Gamification_Leaderboard::instance()->get_leaderboard(array('limit' => $limit));
        ?>
        <div class="lexia-leaderboard-widget">
            <?php foreach ($leaderboard as $user): ?>
                <div class="lexia-leaderboard-item">
                    <span class="lexia-rank">#<?php echo $user->rank; ?></span>
                    <span class="lexia-username"><?php echo esc_html($user->display_name); ?></span>
                    <span class="lexia-score"><?php echo number_format($user->total_points); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php

        echo $args['after_widget'];
    }

    public function form($instance) {
        $title = !empty($instance['title']) ? $instance['title'] : __('Leaderboard', 'lexia-gamification');
        $limit = !empty($instance['limit']) ? $instance['limit'] : 5;
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php _e('Title:', 'lexia-gamification'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('limit')); ?>"><?php _e('Number of users:', 'lexia-gamification'); ?></label>
            <input class="tiny-text" id="<?php echo esc_attr($this->get_field_id('limit')); ?>" name="<?php echo esc_attr($this->get_field_name('limit')); ?>" type="number" value="<?php echo esc_attr($limit); ?>" min="1" max="20">
        </p>
        <?php
    }

    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? sanitize_text_field($new_instance['title']) : '';
        $instance['limit'] = (!empty($new_instance['limit'])) ? intval($new_instance['limit']) : 5;
        return $instance;
    }
}

/**
 * Challenges Widget
 */
class Lexia_Widget_Challenges extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'lexia_challenges',
            __('Gamification - Daily Challenges', 'lexia-gamification'),
            array('description' => __('Display active challenges', 'lexia-gamification'))
        );
    }

    public function widget($args, $instance) {
        if (!is_user_logged_in()) {
            return;
        }

        echo $args['before_widget'];

        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }

        $user_id = get_current_user_id();
        $challenges = Lexia_Gamification_Challenges::instance()->get_user_challenges($user_id, 'daily');
        ?>
        <div class="lexia-challenges-widget">
            <?php foreach (array_slice($challenges, 0, 3) as $challenge): ?>
                <div class="lexia-challenge-item <?php echo $challenge->completed ? 'completed' : ''; ?>">
                    <span class="lexia-challenge-name"><?php echo esc_html($challenge->name); ?></span>
                    <div class="lexia-progress-bar">
                        <div class="lexia-progress-fill" style="width: <?php echo $challenge->progress_percent; ?>%"></div>
                    </div>
                    <span class="lexia-challenge-progress"><?php echo $challenge->user_progress; ?>/<?php echo $challenge->trigger_value; ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <?php

        echo $args['after_widget'];
    }

    public function form($instance) {
        $title = !empty($instance['title']) ? $instance['title'] : __('Daily Challenges', 'lexia-gamification');
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php _e('Title:', 'lexia-gamification'); ?></label>
            <input class="widefat" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" type="text" value="<?php echo esc_attr($title); ?>">
        </p>
        <?php
    }

    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = (!empty($new_instance['title'])) ? sanitize_text_field($new_instance['title']) : '';
        return $instance;
    }
}
