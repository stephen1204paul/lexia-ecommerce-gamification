/**
 * Lexia Gamification - Frontend JavaScript
 */

(function($) {
    'use strict';

    const LexiaGamification = {
        init: function() {
            this.bindEvents();
            this.initWidget();
            this.checkNotifications();
        },

        bindEvents: function() {
            // Widget toggle
            $(document).on('click', '.lexia-widget-toggle', this.toggleWidget);

            // Widget navigation
            $(document).on('click', '.lexia-widget-nav a', this.switchTab);

            // Reward redemption
            $(document).on('click', '.lexia-redeem-btn', this.redeemReward);

            // Leaderboard period switch
            $(document).on('click', '.lexia-period-btn', this.switchPeriod);

            // Spin wheel
            $(document).on('click', '#lexia-spin-button', this.spinWheel);

            // Close widget when clicking outside
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.lexia-floating-widget').length) {
                    $('.lexia-widget-panel').slideUp(200);
                }
            });
        },

        initWidget: function() {
            // Load initial data
            if (lexiaGamificationData.isLoggedIn) {
                this.loadDashboard();
            }
        },

        toggleWidget: function(e) {
            e.stopPropagation();
            const panel = $('.lexia-widget-panel');

            if (panel.is(':visible')) {
                panel.slideUp(200);
            } else {
                panel.slideDown(200);
                LexiaGamification.loadDashboard();
            }
        },

        switchTab: function(e) {
            e.preventDefault();
            const tab = $(this).data('tab');

            $('.lexia-widget-nav a').removeClass('active');
            $(this).addClass('active');

            switch (tab) {
                case 'dashboard':
                    LexiaGamification.loadDashboard();
                    break;
                case 'challenges':
                    LexiaGamification.loadChallenges();
                    break;
                case 'rewards':
                    LexiaGamification.loadRewards();
                    break;
                case 'leaderboard':
                    LexiaGamification.loadLeaderboard();
                    break;
            }
        },

        loadDashboard: function() {
            $.get(lexiaGamificationData.restUrl + 'user/dashboard', {}, function(response) {
                if (response) {
                    const html = LexiaGamification.renderDashboard(response);
                    $('#lexia-widget-content').html(html);
                }
            });
        },

        loadChallenges: function() {
            $.get(lexiaGamificationData.restUrl + 'user/challenges', {}, function(response) {
                if (response) {
                    const html = LexiaGamification.renderChallenges(response);
                    $('#lexia-widget-content').html(html);
                }
            });
        },

        loadRewards: function() {
            $.get(lexiaGamificationData.restUrl + 'rewards', {}, function(response) {
                if (response) {
                    const html = LexiaGamification.renderRewards(response);
                    $('#lexia-widget-content').html(html);
                }
            });
        },

        loadLeaderboard: function(period = 'all') {
            $.get(lexiaGamificationData.restUrl + 'leaderboard', { period: period, limit: 5 }, function(response) {
                if (response) {
                    const html = LexiaGamification.renderLeaderboard(response);
                    $('#lexia-widget-content').html(html);
                }
            });
        },

        renderDashboard: function(data) {
            return `
                <div class="lexia-mini-stats">
                    <div class="lexia-mini-stat">
                        <span class="value">${data.streak.current_streak}</span>
                        <span class="label">Day Streak</span>
                    </div>
                    <div class="lexia-mini-stat">
                        <span class="value">${data.achievements_count}</span>
                        <span class="label">Achievements</span>
                    </div>
                </div>
                <div class="lexia-recent-transactions">
                    <h4>Recent Activity</h4>
                    ${data.recent_transactions.map(t => `
                        <div class="lexia-transaction">
                            <span class="reason">${t.reason}</span>
                            <span class="points ${t.points > 0 ? 'positive' : 'negative'}">
                                ${t.points > 0 ? '+' : ''}${t.points}
                            </span>
                        </div>
                    `).join('')}
                </div>
            `;
        },

        renderChallenges: function(challenges) {
            if (!challenges.length) {
                return '<p>No active challenges</p>';
            }

            return challenges.slice(0, 5).map(c => `
                <div class="lexia-challenge-mini ${c.completed ? 'completed' : ''}">
                    <div class="info">
                        <strong>${c.name}</strong>
                        <span class="type">${c.type}</span>
                    </div>
                    <div class="progress-wrap">
                        <div class="lexia-progress-bar">
                            <div class="lexia-progress-fill" style="width: ${c.progress_percent}%"></div>
                        </div>
                        <span>${c.user_progress}/${c.trigger_value}</span>
                    </div>
                    <span class="reward">+${c.points_reward}</span>
                </div>
            `).join('');
        },

        renderRewards: function(rewards) {
            if (!rewards.length) {
                return '<p>No rewards available</p>';
            }

            return rewards.slice(0, 4).map(r => `
                <div class="lexia-reward-mini ${r.can_redeem ? 'available' : 'locked'}">
                    <strong>${r.name}</strong>
                    <span class="cost">${r.points_cost} pts</span>
                    ${r.can_redeem ?
                        `<button class="lexia-redeem-btn-mini" data-id="${r.id}">Redeem</button>` :
                        `<span class="need">${r.points_needed} more</span>`
                    }
                </div>
            `).join('');
        },

        renderLeaderboard: function(data) {
            return data.leaderboard.map(u => `
                <div class="lexia-leader-mini ${u.rank <= 3 ? 'top-' + u.rank : ''}">
                    <span class="rank">#${u.rank}</span>
                    <span class="name">${u.display_name}</span>
                    <span class="score">${u.total_points}</span>
                </div>
            `).join('');
        },

        redeemReward: function() {
            const rewardId = $(this).data('reward-id') || $(this).data('id');
            const btn = $(this);

            btn.prop('disabled', true).text('...');

            $.ajax({
                url: lexiaGamificationData.restUrl + 'rewards/redeem',
                method: 'POST',
                data: JSON.stringify({ reward_id: rewardId }),
                contentType: 'application/json',
                headers: {
                    'X-WP-Nonce': lexiaGamificationData.nonce
                },
                success: function(response) {
                    if (response.success) {
                        LexiaGamification.showNotification({
                            type: 'success',
                            title: 'Reward Redeemed!',
                            message: response.message || 'Check your email for details.'
                        });
                        LexiaGamification.updatePoints();
                        btn.text('Redeemed!').addClass('redeemed');
                    } else {
                        LexiaGamification.showNotification({
                            type: 'error',
                            title: 'Error',
                            message: response.message || 'Could not redeem reward.'
                        });
                        btn.prop('disabled', false).text('Redeem');
                    }
                },
                error: function(xhr) {
                    const error = xhr.responseJSON;
                    LexiaGamification.showNotification({
                        type: 'error',
                        title: 'Error',
                        message: error.message || 'Could not redeem reward.'
                    });
                    btn.prop('disabled', false).text('Redeem');
                }
            });
        },

        switchPeriod: function() {
            const period = $(this).data('period');
            $('.lexia-period-btn').removeClass('active');
            $(this).addClass('active');
            LexiaGamification.loadLeaderboard(period);
        },

        spinWheel: function() {
            const btn = $(this);
            const wheelId = $('.lexia-spin-wheel-container').data('wheel-id');

            btn.prop('disabled', true);

            $.ajax({
                url: lexiaGamificationData.ajaxUrl,
                method: 'POST',
                data: {
                    action: 'lexia_spin_wheel',
                    wheel_id: wheelId,
                    nonce: lexiaGamificationData.nonce
                },
                success: function(response) {
                    if (response.success) {
                        LexiaGamification.animateWheel(response.data);
                    } else {
                        LexiaGamification.showNotification({
                            type: 'error',
                            title: 'Error',
                            message: response.data || 'Could not spin wheel.'
                        });
                        btn.prop('disabled', false);
                    }
                }
            });
        },

        animateWheel: function(result) {
            const wheel = $('#lexia-wheel-spinner');
            const segmentIndex = result.segment_index;
            const totalSegments = wheel.find('.lexia-wheel-segment').length;
            const segmentAngle = 360 / totalSegments;

            // Calculate rotation (5 full spins + landing position)
            const rotation = 1800 + (360 - (segmentIndex * segmentAngle) - (segmentAngle / 2));

            wheel.css('transform', `rotate(${rotation}deg)`);

            // Show result after animation
            setTimeout(function() {
                $('#lexia-spin-result').html(`
                    <div class="result-content">
                        <h3>${result.message}</h3>
                    </div>
                `).fadeIn();

                LexiaGamification.updatePoints();

                // Update spins remaining
                if (result.spins_remaining > 0) {
                    $('#lexia-spin-button').prop('disabled', false);
                    $('.lexia-spins-remaining').text(result.spins_remaining + ' spins remaining today');
                } else {
                    $('.lexia-spins-remaining').text('Come back tomorrow!');
                }

                // Celebration animation
                if (result.result.type === 'points' && result.result.value > 50) {
                    LexiaGamification.celebrate();
                }
            }, 4000);
        },

        showNotification: function(data) {
            const notification = $(`
                <div class="lexia-notification">
                    <div class="lexia-notification-icon" style="background: ${this.getNotificationColor(data.type)}">
                        ${this.getNotificationIcon(data.type)}
                    </div>
                    <div class="lexia-notification-content">
                        <h4>${data.title}</h4>
                        <p>${data.message}</p>
                    </div>
                </div>
            `);

            $('#lexia-notifications-container').append(notification);

            // Play sound if enabled
            if (lexiaGamificationData.settings.enableSounds) {
                this.playSound(data.type);
            }

            // Auto remove
            setTimeout(function() {
                notification.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        },

        getNotificationColor: function(type) {
            const colors = {
                success: '#10b981',
                error: '#ef4444',
                warning: '#f59e0b',
                info: '#3b82f6'
            };
            return colors[type] || colors.info;
        },

        getNotificationIcon: function(type) {
            const icons = {
                success: '✓',
                error: '✕',
                warning: '!',
                info: 'i'
            };
            return icons[type] || icons.info;
        },

        playSound: function(type) {
            // Simple notification sound (can be replaced with actual audio files)
            const context = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = context.createOscillator();
            const gainNode = context.createGain();

            oscillator.connect(gainNode);
            gainNode.connect(context.destination);

            oscillator.type = 'sine';
            oscillator.frequency.value = type === 'success' ? 800 : 400;

            gainNode.gain.setValueAtTime(0.3, context.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, context.currentTime + 0.3);

            oscillator.start(context.currentTime);
            oscillator.stop(context.currentTime + 0.3);
        },

        updatePoints: function() {
            $.get(lexiaGamificationData.restUrl + 'user/points', {}, function(response) {
                if (response) {
                    $('.lexia-points-value').text(response.balance.toLocaleString());
                }
            });
        },

        checkNotifications: function() {
            if (!lexiaGamificationData.isLoggedIn) return;

            // Poll for new notifications every 30 seconds
            setInterval(function() {
                $.get(lexiaGamificationData.restUrl + 'user/notifications', { limit: 1 }, function(response) {
                    if (response && response.unread_count > 0) {
                        const badge = $('.lexia-notification-badge');
                        if (badge.length) {
                            badge.text(response.unread_count);
                        } else {
                            $('.lexia-widget-toggle').append(
                                `<span class="lexia-notification-badge">${response.unread_count}</span>`
                            );
                        }
                    }
                });
            }, 30000);
        },

        celebrate: function() {
            // Create confetti effect
            const colors = ['#ff6b6b', '#feca57', '#48dbfb', '#ff9ff3', '#54a0ff'];

            for (let i = 0; i < 50; i++) {
                const confetti = $('<div class="lexia-confetti"></div>');
                confetti.css({
                    position: 'fixed',
                    left: Math.random() * 100 + 'vw',
                    top: '-10px',
                    width: '10px',
                    height: '10px',
                    background: colors[Math.floor(Math.random() * colors.length)],
                    borderRadius: Math.random() > 0.5 ? '50%' : '0',
                    animation: `confetti ${2 + Math.random() * 2}s ease-out forwards`,
                    animationDelay: Math.random() * 0.5 + 's',
                    zIndex: 99999
                });

                $('body').append(confetti);

                setTimeout(function() {
                    confetti.remove();
                }, 4000);
            }
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        LexiaGamification.init();
    });

    // Expose to global scope for external use
    window.LexiaGamification = LexiaGamification;

})(jQuery);
