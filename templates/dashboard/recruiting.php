<?php
/**
 * Coach Recruiting Dashboard Template ([spp_recruiting])
 *
 * @var array      $lists
 * @var int        $active_list_id
 * @var array|null $active_list
 * @var array      $list_players
 * @var bool       $can_use_lists
 * @var string     $active_tab
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="spp-dashboard-wrap">
    <?php include SPP_PLUGIN_DIR . 'templates/dashboard/nav.php'; ?>

    <div class="spp-dashboard-page-header">
        <p class="spp-page-eyebrow"><?php esc_html_e('Build your recruiting board', 'sports-player-platform'); ?></p>
        <div>
            <h2><?php esc_html_e('Recruiting Lists', 'sports-player-platform'); ?></h2>
            <p><?php esc_html_e('Create focused player lists, keep private notes, export evaluations, and share selected public profiles.', 'sports-player-platform'); ?></p>
        </div>
        <?php if ($can_use_lists): ?>
            <button type="button" id="spp-toggle-create-list" class="spp-btn spp-btn-primary" aria-expanded="false" aria-controls="spp-create-list-form">
                <?php esc_html_e('+ Create List', 'sports-player-platform'); ?>
            </button>
        <?php endif; ?>
    </div>

    <?php if (!$can_use_lists): ?>
        <div class="spp-notice spp-notice-info">
            <p><?php esc_html_e('An active paid Coach membership is required to use recruiting lists.', 'sports-player-platform'); ?></p>
            <a class="spp-btn spp-btn-primary" href="<?php echo esc_url(spp_page_url('pricing')); ?>">
                <?php esc_html_e('View plans', 'sports-player-platform'); ?>
            </a>
        </div>
    </div>
    <?php return; endif; ?>

    <div id="spp-recruiting-feedback" class="spp-notice" role="status" hidden></div>

    <form id="spp-create-list-form" class="spp-card spp-form" method="post" hidden>
        <h4><?php esc_html_e('New Recruiting List', 'sports-player-platform'); ?></h4>
        <div class="spp-form-row">
            <p class="spp-form-field">
                <label for="spp_list_name"><?php esc_html_e('List Name *', 'sports-player-platform'); ?></label>
                <input type="text" id="spp_list_name" name="name" maxlength="255" required placeholder="<?php esc_attr_e('e.g., 2027 Midfield Targets', 'sports-player-platform'); ?>">
            </p>
            <p class="spp-form-field">
                <label for="spp_list_sport"><?php esc_html_e('Sport', 'sports-player-platform'); ?></label>
                <input type="text" id="spp_list_sport" name="sport" maxlength="100" placeholder="<?php esc_attr_e('e.g., Basketball', 'sports-player-platform'); ?>">
            </p>
        </div>
        <p class="spp-form-field">
            <label for="spp_list_desc"><?php esc_html_e('Description', 'sports-player-platform'); ?></label>
            <textarea id="spp_list_desc" name="description" rows="2"></textarea>
        </p>
        <button type="submit" class="spp-btn spp-btn-primary"><?php esc_html_e('Create List', 'sports-player-platform'); ?></button>
    </form>

    <?php if (empty($lists)): ?>
        <div class="spp-notice spp-notice-info">
            <p><?php esc_html_e('You have not created any recruiting lists yet.', 'sports-player-platform'); ?></p>
        </div>
    <?php else: ?>
        <div class="spp-stats-grid">
            <?php foreach ($lists as $list): ?>
                <?php $is_selected = ((int) $list['id'] === $active_list_id); ?>
                <a href="<?php echo esc_url(add_query_arg('list_id', $list['id'])); ?>" class="spp-stat-card spp-recruiting-list<?php echo $is_selected ? ' is-selected' : ''; ?>">
                    <div class="spp-stat-value" data-spp-list-count="<?php echo esc_attr((string) $list['id']); ?>"><?php echo esc_html((string) ($list['player_count'] ?? 0)); ?></div>
                    <div class="spp-stat-label"><strong><?php echo esc_html($list['name']); ?></strong></div>
                    <?php if (!empty($list['sport'])): ?>
                        <small><?php echo esc_html($list['sport']); ?></small>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($active_list): ?>
            <div class="spp-card">
                <div class="spp-messages-header">
                    <div>
                        <h3><?php echo esc_html($active_list['name']); ?></h3>
                        <?php if (!empty($active_list['description'])): ?>
                            <p class="spp-section-description"><?php echo esc_html($active_list['description']); ?></p>
                        <?php endif; ?>
                    </div>
                    <a href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=spp_export_recruiting_list&list_id=' . (int) $active_list['id']), 'spp_export_list_nonce')); ?>" class="spp-btn spp-btn-secondary">
                        <?php esc_html_e('Export CSV', 'sports-player-platform'); ?>
                    </a>
                </div>

                <section class="spp-recruiting-sharing" aria-labelledby="spp-sharing-title">
                    <h4 id="spp-sharing-title"><?php esc_html_e('Share list', 'sports-player-platform'); ?></h4>
                    <p><?php esc_html_e('Anyone with the link can see the list name, sport, and public players. Your description and notes stay private.', 'sports-player-platform'); ?></p>
                    <?php
                    $notices = [
                        'create' => __('Share link is ready.', 'sports-player-platform'),
                        'revoke' => __('Share link revoked.', 'sports-player-platform'),
                        'error' => __('Sharing could not be updated. Please try again.', 'sports-player-platform'),
                    ];
                    ?>
                    <?php if (isset($notices[$share_notice])): ?>
                        <p role="status"><?php echo esc_html($notices[$share_notice]); ?></p>
                    <?php endif; ?>
                    <?php if ($share_link !== ''): ?>
                        <div class="spp-form-field">
                            <label for="spp-recruiting-share-link"><?php esc_html_e('Share link', 'sports-player-platform'); ?></label>
                            <div class="spp-share-link-field">
                                <input id="spp-recruiting-share-link" type="url" value="<?php echo esc_attr($share_link); ?>" readonly>
                                <button type="button" id="spp-copy-share-link" class="spp-btn spp-btn-secondary" hidden><?php esc_html_e('Copy link', 'sports-player-platform'); ?></button>
                            </div>
                            <p id="spp-copy-share-status" role="status" hidden></p>
                        </div>
                    <?php endif; ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('spp_recruiting_share_' . $active_list_id); ?>
                        <input type="hidden" name="action" value="spp_recruiting_share">
                        <input type="hidden" name="list_id" value="<?php echo esc_attr((string) $active_list_id); ?>">
                        <?php if ($share_link !== ''): ?>
                            <button type="submit" name="share_operation" value="revoke" class="spp-btn spp-btn-secondary"><?php esc_html_e('Revoke link', 'sports-player-platform'); ?></button>
                        <?php else: ?>
                            <button type="submit" name="share_operation" value="create" class="spp-btn spp-btn-secondary"><?php esc_html_e('Create share link', 'sports-player-platform'); ?></button>
                        <?php endif; ?>
                    </form>
                </section>

                <p id="spp-recruiting-empty" <?php echo $list_players ? 'hidden' : ''; ?>><?php esc_html_e('No players in this list yet. Visit any player profile to add them.', 'sports-player-platform'); ?></p>
                <?php if ($list_players): ?>
                    <div class="spp-table-scroll" role="region" aria-label="<?php esc_attr_e('Players in selected recruiting list', 'sports-player-platform'); ?>" tabindex="0">
                    <table class="spp-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Player', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Notes', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Actions', 'sports-player-platform'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($list_players as $lp): ?>
                                <tr data-list-id="<?php echo esc_attr((string) $active_list['id']); ?>" data-player-id="<?php echo esc_attr((string) $lp['player_id']); ?>">
                                    <td>
                                        <a href="<?php echo esc_url(get_permalink((int) $lp['player_id'])); ?>">
                                            <?php echo esc_html($lp['player_name']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <textarea class="spp-list-notes-input" rows="2" aria-label="<?php esc_attr_e('Player notes', 'sports-player-platform'); ?>" style="width:100%; padding:6px;"><?php echo esc_textarea($lp['notes'] ?? ''); ?></textarea>
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <button type="button" class="spp-btn spp-btn-primary spp-save-list-notes" data-list-id="<?php echo esc_attr((string) $active_list['id']); ?>" data-player-id="<?php echo esc_attr((string) $lp['player_id']); ?>">
                                            <?php esc_html_e('Save', 'sports-player-platform'); ?>
                                        </button>
                                        <button type="button" class="spp-btn spp-btn-danger spp-remove-from-list" data-list-id="<?php echo esc_attr((string) $active_list['id']); ?>" data-player-id="<?php echo esc_attr((string) $lp['player_id']); ?>">
                                            <?php esc_html_e('Remove', 'sports-player-platform'); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
