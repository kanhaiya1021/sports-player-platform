<?php
/**
 * Admin View: Platform Reports & Analytics
 *
 * @package Sports_Player_Platform
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap spp-admin-screen spp-admin-analytics">
    <h1><?php esc_html_e('Analytics', 'sports-player-platform'); ?></h1>

    <div class="spp-admin-kpi-grid">
        <div class="card spp-admin-kpi-card">
            <h3><?php esc_html_e('Total Revenue', 'sports-player-platform'); ?></h3>
            <p class="spp-admin-kpi-value">$<?php echo esc_html(number_format((float) $reports['total_revenue'], 2)); ?></p>
            <small><?php printf(esc_html__('This month: $%s', 'sports-player-platform'), esc_html(number_format((float) $reports['month_revenue'], 2))); ?></small>
        </div>

        <div class="card spp-admin-kpi-card">
            <h3><?php esc_html_e('Active Paid Members', 'sports-player-platform'); ?></h3>
            <p class="spp-admin-kpi-value"><?php echo absint($reports['active_paid']); ?></p>
            <small><?php printf(esc_html__('Free members: %d', 'sports-player-platform'), absint($reports['active_free'])); ?></small>
        </div>

        <div class="card spp-admin-kpi-card">
            <h3><?php esc_html_e('New Signups (Last 7 Calendar Days)', 'sports-player-platform'); ?></h3>
            <p class="spp-admin-kpi-value"><?php echo absint($reports['signups_7d']); ?></p>
            <small><?php printf(esc_html__('Last 30 days: %d', 'sports-player-platform'), absint($reports['signups_30d'])); ?></small>
        </div>

        <div class="card spp-admin-kpi-card">
            <h3><?php esc_html_e('Messages Sent (30d)', 'sports-player-platform'); ?></h3>
            <p class="spp-admin-kpi-value"><?php echo absint($reports['messages_30d']); ?></p>
            <small><?php printf(esc_html__('Total conversations: %d', 'sports-player-platform'), absint($reports['total_conversations'])); ?></small>
        </div>
    </div>

    <div class="spp-admin-card-grid">
        <section class="card spp-admin-card" aria-labelledby="spp-monthly-revenue-title">
            <h2 id="spp-monthly-revenue-title"><?php esc_html_e('Monthly revenue (USD)', 'sports-player-platform'); ?></h2>
            <?php $this->render_report_series($reports['monthly_revenue'], 2); ?>
        </section>
        <section class="card spp-admin-card" aria-labelledby="spp-annual-revenue-title">
            <h2 id="spp-annual-revenue-title"><?php esc_html_e('Annual revenue (USD)', 'sports-player-platform'); ?></h2>
            <?php $this->render_report_series($reports['annual_revenue'], 2); ?>
        </section>
        <section class="card spp-admin-card" aria-labelledby="spp-daily-signups-title">
            <h2 id="spp-daily-signups-title"><?php esc_html_e('Daily signups (today and previous 6 days)', 'sports-player-platform'); ?></h2>
            <?php $this->render_report_series($reports['daily_signups']); ?>
        </section>
    </div>
    <div class="spp-admin-wide-grid">
        <div>
            <h2 id="spp-top-viewed-players-title"><?php esc_html_e('Most Viewed Public Players (Last 30 Days)', 'sports-player-platform'); ?></h2>
            <div class="spp-admin-report-table-scroll" role="region" aria-labelledby="spp-top-viewed-players-title" tabindex="0">
                <table class="widefat striped spp-admin-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Player', 'sports-player-platform'); ?></th>
                            <th><?php esc_html_e('Views', 'sports-player-platform'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($reports['top_viewed_players'])): ?>
                            <?php foreach ($reports['top_viewed_players'] as $player): ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo esc_url(get_edit_post_link($player['player_id'])); ?>">
                                            <?php echo esc_html($player['post_title'] ?: ('#' . $player['player_id'])); ?>
                                        </a>
                                    </td>
                                    <td><strong><?php echo absint($player['view_count']); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2"><?php esc_html_e('No public player profile views in the last 30 days.', 'sports-player-platform'); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            <h2 id="spp-messages-per-day-title"><?php esc_html_e('Messages Per Day (Last 14 Days)', 'sports-player-platform'); ?></h2>
            <div class="spp-admin-report-table-scroll" role="region" aria-labelledby="spp-messages-per-day-title" tabindex="0">
                <table class="widefat striped spp-admin-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Date', 'sports-player-platform'); ?></th>
                            <th><?php esc_html_e('Messages Sent', 'sports-player-platform'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($reports['messages_per_day'])): ?>
                            <?php foreach ($reports['messages_per_day'] as $day): ?>
                                <tr>
                                    <td><?php echo esc_html($day['msg_date']); ?></td>
                                    <td><strong><?php echo absint($day['msg_count']); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="2"><?php esc_html_e('No messages sent in the last 14 days.', 'sports-player-platform'); ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <h2 id="spp-recent-transactions-title" class="spp-admin-section-title"><?php esc_html_e('Recent Payment Transactions', 'sports-player-platform'); ?></h2>
    <div class="spp-admin-report-table-scroll" role="region" aria-labelledby="spp-recent-transactions-title" tabindex="0">
        <table class="widefat striped spp-admin-table spp-admin-report-transactions">
            <thead>
                <tr>
                    <th><?php esc_html_e('User', 'sports-player-platform'); ?></th>
                    <th><?php esc_html_e('Gateway', 'sports-player-platform'); ?></th>
                    <th><?php esc_html_e('Amount', 'sports-player-platform'); ?></th>
                    <th><?php esc_html_e('Status', 'sports-player-platform'); ?></th>
                    <th><?php esc_html_e('Transaction ID', 'sports-player-platform'); ?></th>
                    <th><?php esc_html_e('Date', 'sports-player-platform'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($reports['recent_payments'])): ?>
                    <?php foreach ($reports['recent_payments'] as $payment): ?>
                        <tr>
                            <td><?php echo esc_html($payment['user_email'] ?: ('User #' . $payment['user_id'])); ?></td>
                            <td><?php echo esc_html(ucfirst($payment['gateway'])); ?></td>
                            <td><?php echo esc_html(strtoupper($payment['currency']) . ' ' . number_format((float) $payment['amount'], 2)); ?></td>
                            <td><?php echo esc_html(ucfirst($payment['status'])); ?></td>
                            <td><code><?php echo esc_html($payment['transaction_id']); ?></code></td>
                            <td><?php echo esc_html(date_i18n('Y-m-d H:i', strtotime($payment['created_at']))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6"><?php esc_html_e('No payment logs found.', 'sports-player-platform'); ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
