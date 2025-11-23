<?php
if (!defined('ABSPATH')) exit;

$achievements = Lexia_Gamification_Achievements::instance()->get_all_achievements(true);
$rarities = Lexia_Gamification_Achievements::instance()->get_rarities();
?>
<div class="wrap lexia-admin">
    <h1><?php _e('Achievements & Badges', 'lexia-gamification'); ?>
        <a href="#" class="page-title-action"><?php _e('Add New', 'lexia-gamification'); ?></a>
    </h1>

    <table class="wp-list-table widefat striped">
        <thead>
            <tr>
                <th><?php _e('Achievement', 'lexia-gamification'); ?></th>
                <th><?php _e('Rarity', 'lexia-gamification'); ?></th>
                <th><?php _e('Requirement', 'lexia-gamification'); ?></th>
                <th><?php _e('Reward', 'lexia-gamification'); ?></th>
                <th><?php _e('Earned By', 'lexia-gamification'); ?></th>
                <th><?php _e('Status', 'lexia-gamification'); ?></th>
                <th><?php _e('Actions', 'lexia-gamification'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($achievements as $achievement): ?>
            <tr>
                <td>
                    <strong><?php echo esc_html($achievement->name); ?></strong>
                    <?php if ($achievement->is_secret): ?>
                        <span class="dashicons dashicons-hidden" title="<?php esc_attr_e('Secret Achievement', 'lexia-gamification'); ?>"></span>
                    <?php endif; ?>
                    <br><span class="description"><?php echo esc_html($achievement->description); ?></span>
                </td>
                <td>
                    <span style="color: <?php echo esc_attr($rarities[$achievement->rarity]['color']); ?>; font-weight: 600;">
                        <?php echo esc_html($rarities[$achievement->rarity]['label']); ?>
                    </span>
                </td>
                <td><?php echo $achievement->trigger_value; ?> <?php echo esc_html($achievement->trigger_type); ?></td>
                <td><?php echo number_format($achievement->points_reward); ?> pts</td>
                <td>
                    <?php
                    global $wpdb;
                    $earned = $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_user_achievements WHERE achievement_id = %d AND completed = 1",
                        $achievement->id
                    ));
                    echo $earned;
                    ?> users
                </td>
                <td>
                    <span class="lexia-status <?php echo $achievement->is_active ? 'lexia-status-active' : 'lexia-status-inactive'; ?>">
                        <?php echo $achievement->is_active ? __('Active', 'lexia-gamification') : __('Inactive', 'lexia-gamification'); ?>
                    </span>
                </td>
                <td>
                    <button class="button button-small"><?php _e('Edit', 'lexia-gamification'); ?></button>
                    <button class="button button-small lexia-delete-btn" data-type="achievement" data-id="<?php echo $achievement->id; ?>">
                        <?php _e('Delete', 'lexia-gamification'); ?>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
