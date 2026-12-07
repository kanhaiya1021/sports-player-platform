<?php
/**
 * Admin view for transactional email attempts.
 *
 * @package Sports_Player_Platform
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="wrap spp-admin-screen">
    <h1><?php esc_html_e('Email Activity', 'sports-player-platform'); ?></h1>
    <p><?php esc_html_e('Sent means WordPress accepted the message for sending. Check your mail provider for delivery confirmation.', 'sports-player-platform'); ?></p>

    <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" class="spp-admin-toolbar">
        <input type="hidden" name="page" value="spp-email-logs">
        <label class="screen-reader-text" for="spp-email-search"><?php esc_html_e('Search by recipient, subject, or template', 'sports-player-platform'); ?></label>
        <input id="spp-email-search" type="search" name="s" value="<?php echo esc_attr($filters['s']); ?>"
            placeholder="<?php esc_attr_e('Search email logs', 'sports-player-platform'); ?>">
        <label class="screen-reader-text" for="spp-email-status"><?php esc_html_e('Filter by status', 'sports-player-platform'); ?></label>
        <select id="spp-email-status" name="status">
            <option value=""><?php esc_html_e('All statuses', 'sports-player-platform'); ?></option>
            <?php foreach ($statuses as $value => $label): ?>
                <option value="<?php echo esc_attr($value); ?>" <?php selected($filters['status'], $value); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="button"><?php esc_html_e('Filter', 'sports-player-platform'); ?></button>
        <?php if ($filters['s'] !== '' || $filters['status'] !== ''): ?>
            <a class="button" href="<?php echo esc_url($page_url); ?>"><?php esc_html_e('Clear filters', 'sports-player-platform'); ?></a>
        <?php endif; ?>
    </form>

    <div class="tablenav top">
        <?php if (!$query_failed): ?>
            <span class="displaying-num"><?php echo esc_html(sprintf(_n('%s email attempt', '%s email attempts', (int) $total, 'sports-player-platform'), number_format_i18n((int) $total))); ?></span>
        <?php endif; ?>
    </div>

    <?php if ($query_failed): ?>
        <div class="notice notice-error inline">
            <p><?php esc_html_e('Email logs could not be loaded.', 'sports-player-platform'); ?></p>
        </div>
    <?php else: ?>
        <table class="widefat striped spp-admin-table">
            <thead>
                <tr>
                    <th scope="col"><?php esc_html_e('Recipient', 'sports-player-platform'); ?></th>
                    <th scope="col"><?php esc_html_e('Subject', 'sports-player-platform'); ?></th>
                    <th scope="col"><?php esc_html_e('Template', 'sports-player-platform'); ?></th>
                    <th scope="col"><?php esc_html_e('Status', 'sports-player-platform'); ?></th>
                    <th scope="col"><?php esc_html_e('Attempted at', 'sports-player-platform'); ?></th>
                    <th scope="col"><?php esc_html_e('Error', 'sports-player-platform'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?php echo esc_html($log['recipient']); ?></td>
                        <td><?php echo esc_html($log['subject']); ?></td>
                        <td><?php echo esc_html($log['template']); ?></td>
                        <td><?php echo esc_html($statuses[$log['status']] ?? $log['status']); ?></td>
                        <td><?php echo $log['sent_timestamp'] === null ? '&mdash;' : esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), (int) $log['sent_timestamp'])); ?></td>
                        <td><?php echo esc_html($log['error_message'] ?? ''); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$logs): ?>
                    <tr><td colspan="6"><?php esc_html_e('No email attempts found.', 'sports-player-platform'); ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ($total_pages > 1): ?>
            <nav class="tablenav bottom" aria-label="<?php esc_attr_e('Email log pagination', 'sports-player-platform'); ?>">
                <div class="tablenav-pages">
                    <?php if ($paged > 1): ?>
                        <a class="button" href="<?php echo esc_url(add_query_arg('paged', $paged - 1, $filtered_url)); ?>"><?php esc_html_e('Previous page', 'sports-player-platform'); ?></a>
                    <?php endif; ?>
                    <span class="paging-input">
                        <?php
                        /* translators: 1: Current page number, 2: Total page count. */
                        echo esc_html(sprintf(__('Page %1$s of %2$s', 'sports-player-platform'), number_format_i18n($paged), number_format_i18n($total_pages)));
                        ?>
                    </span>
                    <?php if ($paged < $total_pages): ?>
                        <a class="button" href="<?php echo esc_url(add_query_arg('paged', $paged + 1, $filtered_url)); ?>"><?php esc_html_e('Next page', 'sports-player-platform'); ?></a>
                    <?php endif; ?>
                </div>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
