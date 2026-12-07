<?php
/**
 * Recruiting list actions for a public player profile.
 *
 * @var int $player_id
 */

if (!defined('ABSPATH')) {
    exit;
}

$recruiting = SPP_Recruiting::get_instance();
if (!$recruiting->rest_coach_permission() || !SPP_Recruiting::can_add_player($player_id)) {
    return;
}

$coach_lists = $recruiting->get_recruiting_lists(get_current_user_id());
?>
<?php if ($coach_lists): ?>
    <form id="spp-add-to-list-form" method="post">
        <input type="hidden" name="player_id" value="<?php echo esc_attr((string) $player_id); ?>">
        <label for="spp-player-recruiting-list" class="screen-reader-text"><?php esc_html_e('Recruiting list', 'sports-player-platform'); ?></label>
        <select id="spp-player-recruiting-list" name="list_id" required>
            <option value=""><?php esc_html_e('Select Recruiting List...', 'sports-player-platform'); ?></option>
            <?php foreach ($coach_lists as $list): ?>
                <option value="<?php echo esc_attr((string) $list['id']); ?>"><?php echo esc_html($list['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="spp-btn-primary"><?php esc_html_e('Add to Recruiting List', 'sports-player-platform'); ?></button>
        <small id="spp-add-to-list-msg" role="status"></small>
    </form>
<?php endif; ?>
<a class="spp-btn-secondary" href="<?php echo esc_url(spp_page_url('dashboard/recruiting')); ?>">
    <?php esc_html_e('Manage Recruiting Lists', 'sports-player-platform'); ?>
</a>
