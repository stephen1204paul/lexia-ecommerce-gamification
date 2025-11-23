<?php
/**
 * User Levels/Tiers Management
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_User_Levels {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('lexia_points_added', array($this, 'check_level_up'), 10, 4);
        add_action('user_register', array($this, 'assign_initial_level'));
    }

    /**
     * Get all levels
     */
    public function get_all_levels() {
        global $wpdb;

        return $wpdb->get_results(
            "SELECT * FROM {$wpdb->prefix}lexia_levels ORDER BY points_required ASC"
        );
    }

    /**
     * Get user's current level
     */
    public function get_user_level($user_id) {
        global $wpdb;

        $level = $wpdb->get_row($wpdb->prepare(
            "SELECT l.* FROM {$wpdb->prefix}lexia_user_levels ul
             JOIN {$wpdb->prefix}lexia_levels l ON ul.level_id = l.id
             WHERE ul.user_id = %d",
            $user_id
        ));

        if (!$level) {
            $this->assign_initial_level($user_id);
            return $this->get_user_level($user_id);
        }

        return $level;
    }

    /**
     * Get next level for user
     */
    public function get_next_level($user_id) {
        global $wpdb;

        $current = $this->get_user_level($user_id);

        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_levels
             WHERE points_required > %d
             ORDER BY points_required ASC
             LIMIT 1",
            $current->points_required
        ));
    }

    /**
     * Get level progress
     */
    public function get_level_progress($user_id) {
        $current_level = $this->get_user_level($user_id);
        $next_level = $this->get_next_level($user_id);
        $lifetime_points = Lexia_Gamification_Points_Engine::instance()->get_lifetime_stats($user_id)['lifetime_earned'];

        if (!$next_level) {
            return array(
                'current_level' => $current_level,
                'next_level' => null,
                'progress' => 100,
                'points_needed' => 0,
                'is_max_level' => true
            );
        }

        $points_in_level = $lifetime_points - $current_level->points_required;
        $level_range = $next_level->points_required - $current_level->points_required;
        $progress = min(100, max(0, ($points_in_level / $level_range) * 100));

        // Endowed progress effect - never show 0%
        if ($progress < 20) {
            $progress = 20;
        }

        return array(
            'current_level' => $current_level,
            'next_level' => $next_level,
            'progress' => round($progress),
            'points_needed' => $next_level->points_required - $lifetime_points,
            'is_max_level' => false
        );
    }

    /**
     * Assign initial level to user
     */
    public function assign_initial_level($user_id) {
        global $wpdb;

        $first_level = $wpdb->get_row(
            "SELECT * FROM {$wpdb->prefix}lexia_levels ORDER BY points_required ASC LIMIT 1"
        );

        if ($first_level) {
            $wpdb->replace(
                $wpdb->prefix . 'lexia_user_levels',
                array(
                    'user_id' => $user_id,
                    'level_id' => $first_level->id,
                ),
                array('%d', '%d')
            );
        }
    }

    /**
     * Check for level up
     */
    public function check_level_up($user_id, $points, $new_balance, $currency) {
        if ($currency !== 'points') {
            return;
        }

        global $wpdb;

        $lifetime_points = Lexia_Gamification_Points_Engine::instance()->get_lifetime_stats($user_id)['lifetime_earned'];
        $current_level = $this->get_user_level($user_id);

        // Find the highest level user qualifies for
        $new_level = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_levels
             WHERE points_required <= %d
             ORDER BY points_required DESC
             LIMIT 1",
            $lifetime_points
        ));

        if ($new_level && $new_level->id != $current_level->id) {
            // Level up!
            $wpdb->update(
                $wpdb->prefix . 'lexia_user_levels',
                array('level_id' => $new_level->id, 'achieved_at' => current_time('mysql')),
                array('user_id' => $user_id),
                array('%d', '%s'),
                array('%d')
            );

            // Trigger notifications and actions
            do_action('lexia_level_up', $user_id, $new_level, $current_level);
            do_action('lexia_notify_user', $user_id, 'level_up', array(
                'new_level' => $new_level,
                'old_level' => $current_level
            ));

            // Award bonus points for leveling up
            $bonus = $new_level->points_required * 0.1;
            if ($bonus > 0) {
                Lexia_Gamification_Points_Engine::instance()->add_points(
                    $user_id,
                    $bonus,
                    "Level up bonus: {$new_level->name}"
                );
            }
        }
    }

    /**
     * Get users at specific level
     */
    public function get_users_at_level($level_id) {
        global $wpdb;

        return $wpdb->get_results($wpdb->prepare(
            "SELECT u.* FROM {$wpdb->users} u
             JOIN {$wpdb->prefix}lexia_user_levels ul ON u.ID = ul.user_id
             WHERE ul.level_id = %d",
            $level_id
        ));
    }

    /**
     * Create new level
     */
    public function create_level($data) {
        global $wpdb;

        return $wpdb->insert(
            $wpdb->prefix . 'lexia_levels',
            array(
                'name' => sanitize_text_field($data['name']),
                'slug' => sanitize_title($data['name']),
                'points_required' => intval($data['points_required']),
                'color' => sanitize_hex_color($data['color'] ?? '#3b82f6'),
                'icon' => esc_url_raw($data['icon'] ?? ''),
                'benefits' => wp_json_encode($data['benefits'] ?? array()),
                'multiplier' => floatval($data['multiplier'] ?? 1.0),
                'sort_order' => intval($data['sort_order'] ?? 0),
            ),
            array('%s', '%s', '%d', '%s', '%s', '%s', '%f', '%d')
        );
    }

    /**
     * Update level
     */
    public function update_level($level_id, $data) {
        global $wpdb;

        return $wpdb->update(
            $wpdb->prefix . 'lexia_levels',
            array(
                'name' => sanitize_text_field($data['name']),
                'points_required' => intval($data['points_required']),
                'color' => sanitize_hex_color($data['color'] ?? '#3b82f6'),
                'multiplier' => floatval($data['multiplier'] ?? 1.0),
            ),
            array('id' => $level_id),
            array('%s', '%d', '%s', '%f'),
            array('%d')
        );
    }

    /**
     * Delete level
     */
    public function delete_level($level_id) {
        global $wpdb;

        // Reassign users to previous level
        $level = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_levels WHERE id = %d",
            $level_id
        ));

        $previous_level = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_levels
             WHERE points_required < %d
             ORDER BY points_required DESC
             LIMIT 1",
            $level->points_required
        ));

        if ($previous_level) {
            $wpdb->update(
                $wpdb->prefix . 'lexia_user_levels',
                array('level_id' => $previous_level->id),
                array('level_id' => $level_id),
                array('%d'),
                array('%d')
            );
        }

        return $wpdb->delete(
            $wpdb->prefix . 'lexia_levels',
            array('id' => $level_id),
            array('%d')
        );
    }
}
