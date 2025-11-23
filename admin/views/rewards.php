<?php
if (!defined('ABSPATH')) exit;

$rewards = Lexia_Gamification_Rewards::instance()->get_rewards(array('is_active' => null));
?>
<div class="wrap lexia-admin">
    <h1><?php _e('Rewards Catalog', 'lexia-gamification'); ?>
        <a href="#" class="page-title-action"><?php _e('Add New', 'lexia-gamification'); ?></a>
    </h1>

    <table class="wp-list-table widefat striped">
        <thead>
            <tr>
                <th><?php _e('Reward', 'lexia-gamification'); ?></th>
                <th><?php _e('Type', 'lexia-gamification'); ?></th>
                <th><?php _e('Cost', 'lexia-gamification'); ?></th>
                <th><?php _e('Stock', 'lexia-gamification'); ?></th>
                <th><?php _e('Redemptions', 'lexia-gamification'); ?></th>
                <th><?php _e('Status', 'lexia-gamification'); ?></th>
                <th><?php _e('Actions', 'lexia-gamification'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rewards)): ?>
            <tr>
                <td colspan="7"><?php _e('No rewards created yet.', 'lexia-gamification'); ?></td>
            </tr>
            <?php else: ?>
            <?php foreach ($rewards as $reward): ?>
            <tr>
                <td>
                    <strong><?php echo esc_html($reward->name); ?></strong>
                    <br><span class="description"><?php echo esc_html(wp_trim_words($reward->description, 10)); ?></span>
                </td>
                <td><?php echo esc_html(ucfirst(str_replace('_', ' ', $reward->type))); ?></td>
                <td><?php echo number_format($reward->points_cost); ?> <?php echo esc_html(get_option('lexia_gamification_point_name_plural', 'Points')); ?></td>
                <td>
                    <?php echo $reward->stock === -1 ? __('Unlimited', 'lexia-gamification') : $reward->stock; ?>
                </td>
                <td>
                    <?php
                    global $wpdb;
                    $redemptions = $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM {$wpdb->prefix}lexia_redemptions WHERE reward_id = %d",
                        $reward->id
                    ));
                    echo $redemptions;
                    ?>
                </td>
                <td>
                    <span class="lexia-status <?php echo $reward->is_active ? 'lexia-status-active' : 'lexia-status-inactive'; ?>">
                        <?php echo $reward->is_active ? __('Active', 'lexia-gamification') : __('Inactive', 'lexia-gamification'); ?>
                    </span>
                </td>
                <td>
                    <button class="button button-small"><?php _e('Edit', 'lexia-gamification'); ?></button>
                    <button class="button button-small lexia-delete-btn" data-type="reward" data-id="<?php echo $reward->id; ?>">
                        <?php _e('Delete', 'lexia-gamification'); ?>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
