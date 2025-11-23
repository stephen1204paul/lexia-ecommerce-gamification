<?php
if (!defined('ABSPATH')) exit;
?>
<div class="wrap lexia-admin">
    <h1><?php _e('Gamification Settings', 'lexia-gamification'); ?></h1>

    <form id="lexia-settings-form" method="post">
        <div class="lexia-settings-section">
            <h2><?php _e('General Settings', 'lexia-gamification'); ?></h2>

            <div class="lexia-form-group">
                <label><?php _e('Point Name (Singular)', 'lexia-gamification'); ?></label>
                <input type="text" name="point_name_singular" value="<?php echo esc_attr(get_option('lexia_gamification_point_name_singular', 'Point')); ?>">
            </div>

            <div class="lexia-form-group">
                <label><?php _e('Point Name (Plural)', 'lexia-gamification'); ?></label>
                <input type="text" name="point_name_plural" value="<?php echo esc_attr(get_option('lexia_gamification_point_name_plural', 'Points')); ?>">
            </div>

            <div class="lexia-form-group">
                <label><?php _e('New User Bonus', 'lexia-gamification'); ?></label>
                <input type="number" name="new_user_bonus" value="<?php echo esc_attr(get_option('lexia_gamification_new_user_bonus', 100)); ?>">
                <p class="description"><?php _e('Points awarded to new users upon registration', 'lexia-gamification'); ?></p>
            </div>

            <div class="lexia-form-group">
                <label><?php _e('Daily Login Bonus', 'lexia-gamification'); ?></label>
                <input type="number" name="daily_login_bonus" value="<?php echo esc_attr(get_option('lexia_gamification_daily_login_bonus', 10)); ?>">
            </div>

            <div class="lexia-form-group">
                <label><?php _e('Points Expiry (Days)', 'lexia-gamification'); ?></label>
                <input type="number" name="points_expiry_days" value="<?php echo esc_attr(get_option('lexia_gamification_points_expiry_days', 365)); ?>">
                <p class="description"><?php _e('Set to 0 for no expiry', 'lexia-gamification'); ?></p>
            </div>
        </div>

        <div class="lexia-settings-section">
            <h2><?php _e('Display Settings', 'lexia-gamification'); ?></h2>

            <div class="lexia-form-group">
                <label class="lexia-toggle">
                    <input type="checkbox" name="enable_leaderboard" <?php checked(get_option('lexia_gamification_enable_leaderboard', true)); ?>>
                    <span class="lexia-toggle-slider"></span>
                </label>
                <?php _e('Enable Leaderboard', 'lexia-gamification'); ?>
            </div>

            <div class="lexia-form-group">
                <label class="lexia-toggle">
                    <input type="checkbox" name="enable_animations" <?php checked(get_option('lexia_gamification_enable_animations', true)); ?>>
                    <span class="lexia-toggle-slider"></span>
                </label>
                <?php _e('Enable Animations', 'lexia-gamification'); ?>
            </div>

            <div class="lexia-form-group">
                <label class="lexia-toggle">
                    <input type="checkbox" name="enable_sound_effects" <?php checked(get_option('lexia_gamification_enable_sound_effects', true)); ?>>
                    <span class="lexia-toggle-slider"></span>
                </label>
                <?php _e('Enable Sound Effects', 'lexia-gamification'); ?>
            </div>

            <div class="lexia-form-group">
                <label class="lexia-toggle">
                    <input type="checkbox" name="enable_notifications" <?php checked(get_option('lexia_gamification_enable_notifications', true)); ?>>
                    <span class="lexia-toggle-slider"></span>
                </label>
                <?php _e('Enable On-site Notifications', 'lexia-gamification'); ?>
            </div>
        </div>

        <div class="lexia-settings-section">
            <h2><?php _e('Fraud Protection', 'lexia-gamification'); ?></h2>

            <div class="lexia-form-group">
                <label class="lexia-toggle">
                    <input type="checkbox" name="enable_fraud_detection" <?php checked(get_option('lexia_gamification_enable_fraud_detection', true)); ?>>
                    <span class="lexia-toggle-slider"></span>
                </label>
                <?php _e('Enable Fraud Detection', 'lexia-gamification'); ?>
            </div>

            <div class="lexia-form-group">
                <label><?php _e('Max Points Per Day', 'lexia-gamification'); ?></label>
                <input type="number" name="max_points_per_day" value="<?php echo esc_attr(get_option('lexia_gamification_max_points_per_day', 1000)); ?>">
                <p class="description"><?php _e('Maximum points a user can earn in a single day', 'lexia-gamification'); ?></p>
            </div>
        </div>

        <?php if (class_exists('WooCommerce')): ?>
        <div class="lexia-settings-section">
            <h2><?php _e('WooCommerce Settings', 'lexia-gamification'); ?></h2>

            <div class="lexia-form-group">
                <label><?php _e('Points Per Dollar Spent', 'lexia-gamification'); ?></label>
                <input type="number" name="woo_points_per_dollar" value="<?php echo esc_attr(get_option('lexia_gamification_woo_points_per_dollar', 1)); ?>" step="0.1">
            </div>

            <div class="lexia-form-group">
                <label><?php _e('Point Value (in currency)', 'lexia-gamification'); ?></label>
                <input type="number" name="woo_points_value" value="<?php echo esc_attr(get_option('lexia_gamification_woo_points_value', 0.01)); ?>" step="0.001">
                <p class="description"><?php _e('Value of each point when redeeming for discount', 'lexia-gamification'); ?></p>
            </div>

            <div class="lexia-form-group">
                <label><?php _e('Max Discount Percentage', 'lexia-gamification'); ?></label>
                <input type="number" name="woo_max_discount" value="<?php echo esc_attr(get_option('lexia_gamification_woo_max_discount', 50)); ?>" min="0" max="100">%
            </div>

            <div class="lexia-form-group">
                <label><?php _e('Review Points', 'lexia-gamification'); ?></label>
                <input type="number" name="woo_review_points" value="<?php echo esc_attr(get_option('lexia_gamification_woo_review_points', 25)); ?>">
            </div>
        </div>
        <?php endif; ?>

        <div class="lexia-settings-section">
            <h2><?php _e('Streaks', 'lexia-gamification'); ?></h2>

            <div class="lexia-form-group">
                <label><?php _e('Streak Multiplier', 'lexia-gamification'); ?></label>
                <input type="number" name="streak_multiplier" value="<?php echo esc_attr(get_option('lexia_gamification_streak_multiplier', 1.1)); ?>" step="0.01" min="1">
                <p class="description"><?php _e('Bonus multiplier applied for each day of streak', 'lexia-gamification'); ?></p>
            </div>
        </div>

        <p>
            <button type="submit" class="button button-primary"><?php _e('Save Settings', 'lexia-gamification'); ?></button>
        </p>
    </form>
</div>
