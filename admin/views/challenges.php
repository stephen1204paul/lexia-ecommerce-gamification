<?php
if (!defined('ABSPATH')) exit;

global $wpdb;
$challenges = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}lexia_challenges ORDER BY type, name ASC");
?>
<div class="wrap lexia-admin">
    <h1><?php _e('Challenges', 'lexia-gamification'); ?>
        <a href="#" class="page-title-action"><?php _e('Add New', 'lexia-gamification'); ?></a>
    </h1>

    <table class="wp-list-table widefat striped">
        <thead>
            <tr>
                <th><?php _e('Challenge', 'lexia-gamification'); ?></th>
                <th><?php _e('Type', 'lexia-gamification'); ?></th>
                <th><?php _e('Goal', 'lexia-gamification'); ?></th>
                <th><?php _e('Reward', 'lexia-gamification'); ?></th>
                <th><?php _e('Completions', 'lexia-gamification'); ?></th>
                <th><?php _e('Status', 'lexia-gamification'); ?></th>
                <th><?php _e('Actions', 'lexia-gamification'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($challenges)): ?>
            <tr>
                <td colspan="7"><?php _e('No challenges created yet.', 'lexia-gamification'); ?></td>
            </tr>
            <?php else: ?>
            <?php foreach ($challenges as $challenge): ?>
            <tr>
                <td>
                    <strong><?php echo esc_html($challenge->name); ?></strong>
                    <br><span class="description"><?php echo esc_html(wp_trim_words($challenge->description, 10)); ?></span>
                </td>
                <td>
                    <span class="lexia-status"><?php echo ucfirst($challenge->type); ?></span>
                </td>
                <td><?php echo $challenge->trigger_value; ?> <?php echo esc_html($challenge->trigger_type); ?></td>
                <td><?php echo number_format($challenge->points_reward); ?> pts</td>
                <td>
                    <?php
                    $completions = $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_user_challenges WHERE challenge_id = %d AND completed = 1",
                        $challenge->id
                    ));
                    echo $completions;
                    ?>
                </td>
                <td>
                    <span class="lexia-status <?php echo $challenge->is_active ? 'lexia-status-active' : 'lexia-status-inactive'; ?>">
                        <?php echo $challenge->is_active ? __('Active', 'lexia-gamification') : __('Inactive', 'lexia-gamification'); ?>
                    </span>
                </td>
                <td>
                    <button class="button button-small"><?php _e('Edit', 'lexia-gamification'); ?></button>
                    <button class="button button-small lexia-delete-btn" data-type="challenge" data-id="<?php echo $challenge->id; ?>">
                        <?php _e('Delete', 'lexia-gamification'); ?>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
