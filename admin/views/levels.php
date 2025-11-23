<?php
if (!defined('ABSPATH')) exit;

$levels = Lexia_Gamification_User_Levels::instance()->get_all_levels();
?>
<div class="wrap lexia-admin">
    <h1><?php _e('Membership Levels', 'lexia-gamification'); ?>
        <a href="#" class="page-title-action"><?php _e('Add New', 'lexia-gamification'); ?></a>
    </h1>

    <table class="wp-list-table widefat striped">
        <thead>
            <tr>
                <th><?php _e('Level', 'lexia-gamification'); ?></th>
                <th><?php _e('Points Required', 'lexia-gamification'); ?></th>
                <th><?php _e('Multiplier', 'lexia-gamification'); ?></th>
                <th><?php _e('Users', 'lexia-gamification'); ?></th>
                <th><?php _e('Actions', 'lexia-gamification'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($levels as $level): ?>
            <tr>
                <td>
                    <span class="lexia-level-badge" style="background-color: <?php echo esc_attr($level->color); ?>; color: white; padding: 4px 12px; border-radius: 4px;">
                        <?php echo esc_html($level->name); ?>
                    </span>
                </td>
                <td><?php echo number_format($level->points_required); ?></td>
                <td><?php echo $level->multiplier; ?>x</td>
                <td>
                    <?php
                    global $wpdb;
                    $count = $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_user_levels WHERE level_id = %d",
                        $level->id
                    ));
                    echo $count;
                    ?>
                </td>
                <td>
                    <button class="button button-small"><?php _e('Edit', 'lexia-gamification'); ?></button>
                    <button class="button button-small lexia-delete-btn" data-type="level" data-id="<?php echo $level->id; ?>">
                        <?php _e('Delete', 'lexia-gamification'); ?>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
