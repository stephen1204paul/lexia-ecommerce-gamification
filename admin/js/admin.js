/**
 * Lexia Gamification - Admin JavaScript
 */

(function($) {
    'use strict';

    const LexiaAdmin = {
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            // Save settings
            $(document).on('submit', '#lexia-settings-form', this.saveSettings);

            // Toggle switches
            $(document).on('change', '.lexia-toggle input', this.handleToggle);

            // Delete confirmation
            $(document).on('click', '.lexia-delete-btn', this.confirmDelete);

            // Modal handlers
            $(document).on('click', '.lexia-modal-close, .lexia-modal-overlay', this.closeModal);
            $(document).on('click', '.lexia-modal', function(e) { e.stopPropagation(); });

            // User point adjustment
            $(document).on('submit', '#lexia-adjust-points-form', this.adjustPoints);
        },

        saveSettings: function(e) {
            e.preventDefault();

            const form = $(this);
            const data = {
                action: 'lexia_admin_save_settings',
                nonce: lexiaGamification.nonce,
                settings: {}
            };

            form.find('input, select, textarea').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    if ($(this).attr('type') === 'checkbox') {
                        data.settings[name] = $(this).is(':checked') ? 1 : 0;
                    } else {
                        data.settings[name] = $(this).val();
                    }
                }
            });

            $.post(lexiaGamification.ajaxUrl, data, function(response) {
                if (response.success) {
                    LexiaAdmin.showNotice('Settings saved successfully!', 'success');
                } else {
                    LexiaAdmin.showNotice('Error saving settings.', 'error');
                }
            });
        },

        handleToggle: function() {
            const input = $(this);
            const name = input.attr('name');
            const value = input.is(':checked') ? 1 : 0;

            $.post(lexiaGamification.ajaxUrl, {
                action: 'lexia_admin_save_settings',
                nonce: lexiaGamification.nonce,
                settings: { [name]: value }
            });
        },

        confirmDelete: function(e) {
            e.preventDefault();

            if (!confirm('Are you sure you want to delete this item?')) {
                return;
            }

            const btn = $(this);
            const itemType = btn.data('type');
            const itemId = btn.data('id');

            $.post(lexiaGamification.ajaxUrl, {
                action: 'lexia_admin_delete_' + itemType,
                nonce: lexiaGamification.nonce,
                id: itemId
            }, function(response) {
                if (response.success) {
                    btn.closest('tr, .lexia-item').fadeOut(300, function() {
                        $(this).remove();
                    });
                    LexiaAdmin.showNotice('Item deleted successfully!', 'success');
                } else {
                    LexiaAdmin.showNotice('Error deleting item.', 'error');
                }
            });
        },

        closeModal: function() {
            $('.lexia-modal-overlay').fadeOut(200);
        },

        openModal: function(content) {
            const modal = $(`
                <div class="lexia-modal-overlay">
                    <div class="lexia-modal">
                        ${content}
                    </div>
                </div>
            `);

            $('body').append(modal);
            modal.fadeIn(200);
        },

        adjustPoints: function(e) {
            e.preventDefault();

            const form = $(this);
            const userId = form.find('[name="user_id"]').val();
            const points = form.find('[name="points"]').val();
            const reason = form.find('[name="reason"]').val();

            $.ajax({
                url: lexiaGamification.restUrl + 'admin/users/' + userId + '/points',
                method: 'POST',
                data: JSON.stringify({ points: parseInt(points), reason: reason }),
                contentType: 'application/json',
                headers: {
                    'X-WP-Nonce': lexiaGamification.restNonce
                },
                success: function(response) {
                    if (response.success) {
                        LexiaAdmin.showNotice('Points adjusted successfully! New balance: ' + response.new_balance, 'success');
                        LexiaAdmin.closeModal();
                        location.reload();
                    } else {
                        LexiaAdmin.showNotice('Error adjusting points.', 'error');
                    }
                }
            });
        },

        showNotice: function(message, type) {
            const notice = $(`
                <div class="notice notice-${type} is-dismissible">
                    <p>${message}</p>
                </div>
            `);

            $('.wrap h1').after(notice);

            setTimeout(function() {
                notice.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 3000);
        }
    };

    $(document).ready(function() {
        LexiaAdmin.init();
    });

    window.LexiaAdmin = LexiaAdmin;

})(jQuery);
