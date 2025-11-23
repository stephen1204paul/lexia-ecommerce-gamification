<?php
/**
 * Achievements/Badges System
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Achievements {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('lexia_check_achievements', array($this, 'check_achievements'), 10, 3);
        add_action('lexia_trigger_fired', array($this, 'process_trigger'), 10, 3);
    }

    /**
     * Get all achievements
     */
    public function get_all_achievements($include_secret = false) {
        global $wpdb;

        $sql = "SELECT * FROM {$wpdb->prefix}lexia_achievements WHERE is_active = 1";

        if (!$include_secret) {
            $sql .= " AND is_secret = 0";
        }

        $sql .= " ORDER BY rarity, points_reward DESC";

        return $wpdb->get_results($sql);
    }

    /**
     * Get user's achievements
     */
    public function get_user_achievements($user_id) {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT a.*, ua.completed, ua.completed_at, ua.progress
             FROM {$wpdb->prefix}lexia_achievements a
             LEFT JOIN {$wpdb->prefix}lexia_user_achievements ua
             ON a.id = ua.achievement_id AND ua.user_id = %d
             WHERE a.is_active = 1
             AND (a.is_secret = 0 OR ua.completed = 1)
             ORDER BY ua.completed DESC, a.rarity, a.points_reward DESC",
            $user_id
        ));
    }

    /**
     * Get user's completed achievements
     */
    public function get_completed_achievements($user_id) {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT a.*, ua.completed_at
             FROM {$wpdb->prefix}lexia_user_achievements ua
             JOIN {$wpdb->prefix}lexia_achievements a ON ua.achievement_id = a.id
             WHERE ua.user_id = %d AND ua.completed = 1
             ORDER BY ua.completed_at DESC",
            $user_id
        ));
    }

    /**
     * Check achievements based on trigger
     */
    public function check_achievements($user_id, $trigger_type, $value) {
        global $wpdb;

        $achievements = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_achievements
             WHERE is_active = 1 AND trigger_type = %s",
            $trigger_type
        ));

        foreach ($achievements as $achievement) {
            $this->check_achievement($user_id, $achievement, $value);
        }
    }

    /**
     * Process trigger for achievements
     */
    public function process_trigger($user_id, $trigger_type, $count = 1) {
        global $wpdb;

        // Get achievements matching this trigger
        $achievements = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_achievements
             WHERE is_active = 1 AND trigger_type = %s",
            $trigger_type
        ));

        foreach ($achievements as $achievement) {
            // Get or create user progress
            $progress = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}lexia_user_achievements
                 WHERE user_id = %d AND achievement_id = %d",
                $user_id, $achievement->id
            ));

            if (!$progress) {
                $wpdb->insert(
                    $wpdb->prefix . 'lexia_user_achievements',
                    array(
                        'user_id' => $user_id,
                        'achievement_id' => $achievement->id,
                        'progress' => $count,
                    ),
                    array('%d', '%d', '%d')
                );
                $new_progress = $count;
            } else {
                if ($progress->completed) {
                    continue;
                }

                $new_progress = $progress->progress + $count;
                $wpdb->update(
                    $wpdb->prefix . 'lexia_user_achievements',
                    array('progress' => $new_progress),
                    array('id' => $progress->id),
                    array('%d'),
                    array('%d')
                );
            }

            // Check for completion
            if ($new_progress >= $achievement->trigger_value) {
                $this->award_achievement($user_id, $achievement->id);
            }
        }
    }

    /**
     * Check single achievement
     */
    private function check_achievement($user_id, $achievement, $value) {
        global $wpdb;

        // Check if already earned
        $earned = $wpdb->get_var($wpdb->prepare(
            "SELECT completed FROM {$wpdb->prefix}lexia_user_achievements
             WHERE user_id = %d AND achievement_id = %d",
            $user_id, $achievement->id
        ));

        if ($earned) {
            return;
        }

        // Check if value meets requirement
        if ($value >= $achievement->trigger_value) {
            $this->award_achievement($user_id, $achievement->id);
        }
    }

    /**
     * Award achievement to user
     */
    public function award_achievement($user_id, $achievement_id) {
        global $wpdb;

        $achievement = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_achievements WHERE id = %d",
            $achievement_id
        ));

        if (!$achievement) {
            return false;
        }

        // Check if already earned
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_user_achievements
             WHERE user_id = %d AND achievement_id = %d",
            $user_id, $achievement_id
        ));

        if ($existing && $existing->completed) {
            return false;
        }

        // Award achievement
        if ($existing) {
            $wpdb->update(
                $wpdb->prefix . 'lexia_user_achievements',
                array(
                    'completed' => 1,
                    'completed_at' => current_time('mysql'),
                    'progress' => $achievement->trigger_value
                ),
                array('id' => $existing->id),
                array('%d', '%s', '%d'),
                array('%d')
            );
        } else {
            $wpdb->insert(
                $wpdb->prefix . 'lexia_user_achievements',
                array(
                    'user_id' => $user_id,
                    'achievement_id' => $achievement_id,
                    'completed' => 1,
                    'completed_at' => current_time('mysql'),
                    'progress' => $achievement->trigger_value
                ),
                array('%d', '%d', '%d', '%s', '%d')
            );
        }

        // Award points
        if ($achievement->points_reward > 0) {
            Lexia_Gamification_Points_Engine::instance()->add_points(
                $user_id,
                $achievement->points_reward,
                "Achievement unlocked: {$achievement->name}"
            );
        }

        // Notify user
        do_action('lexia_notify_user', $user_id, 'achievement_unlocked', array(
            'achievement' => $achievement
        ));

        do_action('lexia_achievement_unlocked', $user_id, $achievement);

        return true;
    }

    /**
     * Get achievement progress for user
     */
    public function get_achievement_progress($user_id, $achievement_id) {
        global $wpdb;

        $progress = $wpdb->get_row($wpdb->prepare(
            "SELECT ua.*, a.trigger_value
             FROM {$wpdb->prefix}lexia_user_achievements ua
             JOIN {$wpdb->prefix}lexia_achievements a ON ua.achievement_id = a.id
             WHERE ua.user_id = %d AND ua.achievement_id = %d",
            $user_id, $achievement_id
        ));

        if (!$progress) {
            $achievement = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}lexia_achievements WHERE id = %d",
                $achievement_id
            ));

            return array(
                'current' => 0,
                'target' => $achievement ? $achievement->trigger_value : 0,
                'percent' => 0,
                'completed' => false
            );
        }

        return array(
            'current' => $progress->progress,
            'target' => $progress->trigger_value,
            'percent' => min(100, ($progress->progress / $progress->trigger_value) * 100),
            'completed' => (bool) $progress->completed
        );
    }

    /**
     * Create new achievement
     */
    public function create_achievement($data) {
        global $wpdb;

        return $wpdb->insert(
            $wpdb->prefix . 'lexia_achievements',
            array(
                'name' => sanitize_text_field($data['name']),
                'slug' => sanitize_title($data['name']),
                'description' => sanitize_textarea_field($data['description'] ?? ''),
                'icon' => esc_url_raw($data['icon'] ?? ''),
                'points_reward' => intval($data['points_reward'] ?? 0),
                'rarity' => sanitize_text_field($data['rarity'] ?? 'common'),
                'trigger_type' => sanitize_text_field($data['trigger_type']),
                'trigger_value' => intval($data['trigger_value'] ?? 1),
                'is_secret' => isset($data['is_secret']) ? intval($data['is_secret']) : 0,
                'is_active' => isset($data['is_active']) ? intval($data['is_active']) : 1,
            ),
            array('%s', '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%d', '%d')
        );
    }

    /**
     * Get rarity levels
     */
    public function get_rarities() {
        return array(
            'common' => array('label' => __('Common', 'lexia-gamification'), 'color' => '#9ca3af'),
            'uncommon' => array('label' => __('Uncommon', 'lexia-gamification'), 'color' => '#22c55e'),
            'rare' => array('label' => __('Rare', 'lexia-gamification'), 'color' => '#3b82f6'),
            'epic' => array('label' => __('Epic', 'lexia-gamification'), 'color' => '#a855f7'),
            'legendary' => array('label' => __('Legendary', 'lexia-gamification'), 'color' => '#f59e0b'),
        );
    }

    /**
     * Get achievement count for user
     */
    public function get_user_achievement_count($user_id) {
        global $wpdb;

        return $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_user_achievements
             WHERE user_id = %d AND completed = 1",
            $user_id
        ));
    }
}
