<?php
if (!defined('ABSPATH')) exit;

global $wpdb;

// Get users with points
$users = $wpdb->get_results(
    "SELECT u.ID, u.display_name, u.user_email, up.balance, up.lifetime_earned,
            l.name as level_name, l.color as level_color
     FROM {$wpdb->users} u
     LEFT JOIN {$wpdb->prefix}lexia_user_points up ON u.ID = up.user_id AND up.currency = 'points'
     LEFT JOIN {$wpdb->prefix}lexia_user_levels ul ON u.ID = ul.user_id
     LEFT JOIN {$wpdb->prefix}lexia_levels l ON ul.level_id = l.id
     ORDER BY up.lifetime_earned DESC
     LIMIT 50"
);
?>
<div class="wrap lexia-admin">
    <h1><?php _e('User Management', 'lexia-gamification'); ?></h1>

    <div class="lexia-user-search">
        <input type="text" id="user-search" placeholder="<?php esc_attr_e('Search users...', 'lexia-gamification'); ?>">
        <button class="button"><?php _e('Search', 'lexia-gamification'); ?></button>
    </div>

    <table class="wp-list-table widefat striped">
        <thead>
            <tr>
                <th><?php _e('User', 'lexia-gamification'); ?></th>
                <th><?php _e('Level', 'lexia-gamification'); ?></th>
                <th><?php _e('Current Points', 'lexia-gamification'); ?></th>
                <th><?php _e('Lifetime Earned', 'lexia-gamification'); ?></th>
                <th><?php _e('Actions', 'lexia-gamification'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
            <tr>
                <td>
                    <?php echo get_avatar($user->ID, 32); ?>
                    <strong><?php echo esc_html($user->display_name); ?></strong>
                    <br><span class="description"><?php echo esc_html($user->user_email); ?></span>
                </td>
                <td>
                    <?php if ($user->level_name): ?>
                        <span style="background-color: <?php echo esc_attr($user->level_color); ?>; color: white; padding: 2px 8px; border-radius: 3px; font-size: 11px;">
                            <?php echo esc_html($user->level_name); ?>
                        </span>
                    <?php else: ?>
                        <span class="description"><?php _e('None', 'lexia-gamification'); ?></span>
                    <?php endif; ?>
                </td>
                <td><strong><?php echo number_format($user->balance ?? 0); ?></strong></td>
                <td><?php echo number_format($user->lifetime_earned ?? 0); ?></td>
                <td>
                    <button class="button button-small" onclick="LexiaAdmin.openModal(document.getElementById('adjust-points-modal').innerHTML.replace(/{user_id}/g, '<?php echo $user->ID; ?>').replace(/{user_name}/g, '<?php echo esc_js($user->display_name); ?>')); return false;">
                        <?php _e('Adjust Points', 'lexia-gamification'); ?>
                    </button>
                    <a href="<?php echo admin_url('user-edit.php?user_id=' . $user->ID); ?>" class="button button-small">
                        <?php _e('View', 'lexia-gamification'); ?>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script type="text/template" id="adjust-points-modal">
    <div class="lexia-modal-header">
        <h3><?php _e('Adjust Points for', 'lexia-gamification'); ?> {user_name}</h3>
        <button class="lexia-modal-close">&times;</button>
    </div>
    <div class="lexia-modal-body">
        <form id="lexia-adjust-points-form">
            <input type="hidden" name="user_id" value="{user_id}">
            <div class="lexia-form-group">
                <label><?php _e('Points', 'lexia-gamification'); ?></label>
                <input type="number" name="points" required>
                <p class="description"><?php _e('Use negative values to deduct points', 'lexia-gamification'); ?></p>
            </div>
            <div class="lexia-form-group">
                <label><?php _e('Reason', 'lexia-gamification'); ?></label>
                <input type="text" name="reason" value="<?php esc_attr_e('Admin adjustment', 'lexia-gamification'); ?>">
            </div>
        </form>
    </div>
    <div class="lexia-modal-footer">
        <button class="button" onclick="LexiaAdmin.closeModal()"><?php _e('Cancel', 'lexia-gamification'); ?></button>
        <button class="button button-primary" onclick="document.getElementById('lexia-adjust-points-form').dispatchEvent(new Event('submit'))">
            <?php _e('Adjust Points', 'lexia-gamification'); ?>
        </button>
    </div>
</script>
