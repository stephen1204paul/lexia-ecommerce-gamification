<?php
if (!defined('ABSPATH')) exit;

global $wpdb;
$triggers = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}lexia_triggers ORDER BY name ASC");
?>
<div class="wrap lexia-admin">
    <h1><?php _e('Points & Triggers', 'lexia-gamification'); ?>
        <a href="#" class="page-title-action" onclick="LexiaAdmin.openModal(document.getElementById('add-trigger-modal').innerHTML); return false;">
            <?php _e('Add New', 'lexia-gamification'); ?>
        </a>
    </h1>

    <table class="wp-list-table widefat striped">
        <thead>
            <tr>
                <th><?php _e('Name', 'lexia-gamification'); ?></th>
                <th><?php _e('Event Type', 'lexia-gamification'); ?></th>
                <th><?php _e('Points', 'lexia-gamification'); ?></th>
                <th><?php _e('Limit', 'lexia-gamification'); ?></th>
                <th><?php _e('Status', 'lexia-gamification'); ?></th>
                <th><?php _e('Actions', 'lexia-gamification'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($triggers as $trigger): ?>
            <tr>
                <td><strong><?php echo esc_html($trigger->name); ?></strong></td>
                <td><code><?php echo esc_html($trigger->event_type); ?></code></td>
                <td><?php echo $trigger->points; ?></td>
                <td>
                    <?php if ($trigger->limit_per_user): ?>
                        <?php echo $trigger->limit_per_user; ?>/<?php echo $trigger->limit_period ?: 'lifetime'; ?>
                    <?php else: ?>
                        <span class="description"><?php _e('Unlimited', 'lexia-gamification'); ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="lexia-status <?php echo $trigger->is_active ? 'lexia-status-active' : 'lexia-status-inactive'; ?>">
                        <?php echo $trigger->is_active ? __('Active', 'lexia-gamification') : __('Inactive', 'lexia-gamification'); ?>
                    </span>
                </td>
                <td>
                    <button class="button button-small"><?php _e('Edit', 'lexia-gamification'); ?></button>
                    <button class="button button-small lexia-delete-btn" data-type="trigger" data-id="<?php echo $trigger->id; ?>">
                        <?php _e('Delete', 'lexia-gamification'); ?>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script type="text/template" id="add-trigger-modal">
    <div class="lexia-modal-header">
        <h3><?php _e('Add New Trigger', 'lexia-gamification'); ?></h3>
        <button class="lexia-modal-close">&times;</button>
    </div>
    <div class="lexia-modal-body">
        <form id="add-trigger-form">
            <div class="lexia-form-group">
                <label><?php _e('Name', 'lexia-gamification'); ?></label>
                <input type="text" name="name" required>
            </div>
            <div class="lexia-form-group">
                <label><?php _e('Event Type', 'lexia-gamification'); ?></label>
                <select name="event_type" required>
                    <?php
                    $event_types = Lexia_Gamification_Triggers::instance()->get_event_types();
                    foreach ($event_types as $key => $label):
                    ?>
                        <option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="lexia-form-group">
                <label><?php _e('Points', 'lexia-gamification'); ?></label>
                <input type="number" name="points" required min="0">
            </div>
            <div class="lexia-form-group">
                <label><?php _e('Limit Per User', 'lexia-gamification'); ?></label>
                <input type="number" name="limit_per_user" min="0" value="0">
                <p class="description"><?php _e('0 for unlimited', 'lexia-gamification'); ?></p>
            </div>
            <div class="lexia-form-group">
                <label><?php _e('Limit Period', 'lexia-gamification'); ?></label>
                <select name="limit_period">
                    <option value=""><?php _e('Lifetime', 'lexia-gamification'); ?></option>
                    <option value="daily"><?php _e('Daily', 'lexia-gamification'); ?></option>
                    <option value="weekly"><?php _e('Weekly', 'lexia-gamification'); ?></option>
                    <option value="monthly"><?php _e('Monthly', 'lexia-gamification'); ?></option>
                </select>
            </div>
        </form>
    </div>
    <div class="lexia-modal-footer">
        <button class="button" onclick="LexiaAdmin.closeModal()"><?php _e('Cancel', 'lexia-gamification'); ?></button>
        <button class="button button-primary"><?php _e('Add Trigger', 'lexia-gamification'); ?></button>
    </div>
</script>
