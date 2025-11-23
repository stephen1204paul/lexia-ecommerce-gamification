<?php
/**
 * Challenges and Quests System
 */

if (!defined('ABSPATH')) {
    exit;
}

class Lexia_Gamification_Challenges {

    private static $instance = null;

    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'maybe_reset_daily_challenges'));
        add_action('lexia_trigger_fired', array($this, 'update_challenge_progress'), 10, 3);
    }

    /**
     * Reset daily challenges at midnight
     */
    public function maybe_reset_daily_challenges() {
        $last_reset = get_option('lexia_daily_challenges_reset', '');
        $today = date('Y-m-d');

        if ($last_reset !== $today) {
            $this->reset_challenges('daily');
            update_option('lexia_daily_challenges_reset', $today);
        }
    }

    /**
     * Get active challenges
     */
    public function get_active_challenges($type = null) {
        global $wpdb;

        $sql = "SELECT * FROM {$wpdb->prefix}lexia_challenges
                WHERE is_active = 1
                AND (start_date IS NULL OR start_date <= NOW())
                AND (end_date IS NULL OR end_date >= NOW())";

        if ($type) {
            $sql .= $wpdb->prepare(" AND type = %s", $type);
        }

        $sql .= " ORDER BY type, points_reward DESC";

        return $wpdb->get_results($sql);
    }

    /**
     * Get user's challenges with progress
     */
    public function get_user_challenges($user_id, $type = null) {
        global $wpdb;

        $challenges = $this->get_active_challenges($type);

        foreach ($challenges as &$challenge) {
            $progress = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}lexia_user_challenges
                 WHERE user_id = %d AND challenge_id = %d",
                $user_id, $challenge->id
            ));

            if ($progress) {
                $challenge->user_progress = $progress->progress;
                $challenge->completed = (bool) $progress->completed;
                $challenge->completed_at = $progress->completed_at;
            } else {
                $challenge->user_progress = 0;
                $challenge->completed = false;
                $challenge->completed_at = null;
            }

            $challenge->progress_percent = min(100, ($challenge->user_progress / $challenge->trigger_value) * 100);
        }

        return $challenges;
    }

    /**
     * Update challenge progress
     */
    public function update_challenge_progress($user_id, $trigger_type, $count = 1) {
        global $wpdb;

        // Get challenges matching this trigger
        $challenges = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}lexia_challenges
             WHERE is_active = 1
             AND trigger_type = %s
             AND (start_date IS NULL OR start_date <= NOW())
             AND (end_date IS NULL OR end_date >= NOW())",
            $trigger_type
        ));

        foreach ($challenges as $challenge) {
            // Get or create user progress
            $progress = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}lexia_user_challenges
                 WHERE user_id = %d AND challenge_id = %d",
                $user_id, $challenge->id
            ));

            if (!$progress) {
                $wpdb->insert(
                    $wpdb->prefix . 'lexia_user_challenges',
                    array(
                        'user_id' => $user_id,
                        'challenge_id' => $challenge->id,
                        'progress' => $count,
                    ),
                    array('%d', '%d', '%d')
                );
                $new_progress = $count;
            } else {
                if ($progress->completed) {
                    continue; // Already completed
                }

                $new_progress = $progress->progress + $count;
                $wpdb->update(
                    $wpdb->prefix . 'lexia_user_challenges',
                    array('progress' => $new_progress),
                    array('id' => $progress->id),
                    array('%d'),
                    array('%d')
                );
            }

            // Check for completion
            if ($new_progress >= $challenge->trigger_value) {
                $this->complete_challenge($user_id, $challenge);
            }
        }
    }

    /**
     * Complete a challenge
     */
    private function complete_challenge($user_id, $challenge) {
        global $wpdb;

        // Mark as completed
        $wpdb->update(
            $wpdb->prefix . 'lexia_user_challenges',
            array(
                'completed' => 1,
                'completed_at' => current_time('mysql')
            ),
            array(
                'user_id' => $user_id,
                'challenge_id' => $challenge->id
            ),
            array('%d', '%s'),
            array('%d', '%d')
        );

        // Award points
        if ($challenge->points_reward > 0) {
            Lexia_Gamification_Points_Engine::instance()->add_points(
                $user_id,
                $challenge->points_reward,
                "Challenge completed: {$challenge->name}"
            );
        }

        // Process bonus rewards
        if ($challenge->bonus_reward) {
            $bonus = json_decode($challenge->bonus_reward, true);
            $this->process_bonus_reward($user_id, $bonus);
        }

        // Notify user
        do_action('lexia_notify_user', $user_id, 'challenge_completed', array(
            'challenge' => $challenge
        ));

        do_action('lexia_challenge_completed', $user_id, $challenge);
    }

    /**
     * Process bonus rewards
     */
    private function process_bonus_reward($user_id, $bonus) {
        if (!$bonus) return;

        switch ($bonus['type'] ?? '') {
            case 'multiplier':
                // Store temporary multiplier
                update_user_meta($user_id, 'lexia_temp_multiplier', $bonus['value']);
                update_user_meta($user_id, 'lexia_temp_multiplier_expires', time() + ($bonus['duration'] ?? 3600));
                break;

            case 'badge':
                Lexia_Gamification_Achievements::instance()->award_achievement($user_id, $bonus['badge_id']);
                break;

            case 'reward':
                Lexia_Gamification_Rewards::instance()->redeem($user_id, $bonus['reward_id']);
                break;
        }
    }

    /**
     * Reset challenges
     */
    public function reset_challenges($type) {
        global $wpdb;

        $challenge_ids = $wpdb->get_col($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}lexia_challenges WHERE type = %s",
            $type
        ));

        if (!empty($challenge_ids)) {
            $ids = implode(',', array_map('intval', $challenge_ids));
            $wpdb->query("DELETE FROM {$wpdb->prefix}lexia_user_challenges WHERE challenge_id IN ($ids)");
        }
    }

    /**
     * Create new challenge
     */
    public function create_challenge($data) {
        global $wpdb;

        return $wpdb->insert(
            $wpdb->prefix . 'lexia_challenges',
            array(
                'name' => sanitize_text_field($data['name']),
                'slug' => sanitize_title($data['name']),
                'description' => sanitize_textarea_field($data['description'] ?? ''),
                'type' => sanitize_text_field($data['type'] ?? 'daily'),
                'trigger_type' => sanitize_text_field($data['trigger_type']),
                'trigger_value' => intval($data['trigger_value'] ?? 1),
                'points_reward' => intval($data['points_reward'] ?? 0),
                'bonus_reward' => !empty($data['bonus_reward']) ? wp_json_encode($data['bonus_reward']) : null,
                'start_date' => !empty($data['start_date']) ? $data['start_date'] : null,
                'end_date' => !empty($data['end_date']) ? $data['end_date'] : null,
                'is_active' => isset($data['is_active']) ? intval($data['is_active']) : 1,
            ),
            array('%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%d')
        );
    }

    /**
     * Get challenge types
     */
    public function get_challenge_types() {
        return array(
            'daily' => __('Daily', 'lexia-gamification'),
            'weekly' => __('Weekly', 'lexia-gamification'),
            'monthly' => __('Monthly', 'lexia-gamification'),
            'seasonal' => __('Seasonal', 'lexia-gamification'),
            'permanent' => __('Permanent', 'lexia-gamification'),
            'onboarding' => __('Onboarding', 'lexia-gamification'),
        );
    }

    /**
     * Get trigger types for challenges
     */
    public function get_trigger_types() {
        return array(
            'login' => __('User Logins', 'lexia-gamification'),
            'comment' => __('Comments', 'lexia-gamification'),
            'purchase' => __('Purchases', 'lexia-gamification'),
            'review' => __('Reviews', 'lexia-gamification'),
            'share' => __('Social Shares', 'lexia-gamification'),
            'referral' => __('Referrals', 'lexia-gamification'),
            'pageview' => __('Page Views', 'lexia-gamification'),
            'form_submit' => __('Form Submissions', 'lexia-gamification'),
            'points_earned' => __('Points Earned', 'lexia-gamification'),
            'reward_redeemed' => __('Rewards Redeemed', 'lexia-gamification'),
        );
    }
}
