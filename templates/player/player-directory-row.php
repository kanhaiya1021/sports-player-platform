<?php
/** @var WP_Post $player */
defined('ABSPATH') || exit;

$player_id = $player->ID;
$position = class_exists('SPP_Player_Profile') ? (string) SPP_Player_Profile::get($player_id, 'playing_position') : (string) get_post_meta($player_id, 'playing_position', true);
$school = (string) get_post_meta($player_id, 'school', true);
$year = (string) get_post_meta($player_id, 'graduation_year', true);
$sport = (string) get_post_meta($player_id, 'sport', true);
$location = (string) get_post_meta($player_id, 'location', true);
$avatar = class_exists('SPP_Player_Profile') ? (string) SPP_Player_Profile::get($player_id, 'avatar_url') : (string) get_post_meta($player_id, 'avatar_url', true);
$rank = $row_number;
?>
<tr class="spp-directory-row">
    <td class="spp-directory-rank"><?php echo esc_html(str_pad((string) $rank, 2, '0', STR_PAD_LEFT)); ?></td>
    <th scope="row">
    <a class="spp-directory-athlete" href="<?php echo esc_url(get_permalink($player_id)); ?>">
        <?php if (has_post_thumbnail($player_id)): ?>
            <?php echo get_the_post_thumbnail($player_id, 'thumbnail', ['loading' => 'lazy', 'alt' => '']); ?>
        <?php elseif ($avatar !== ''): ?>
            <img src="<?php echo esc_url($avatar); ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="spp-directory-avatar-fallback" aria-hidden="true"><?php echo esc_html(mb_substr(get_the_title($player_id), 0, 1)); ?></span>
        <?php endif; ?>
        <strong><?php echo esc_html(get_the_title($player_id)); ?></strong>
    </a>
    </th>
    <td><?php echo esc_html($position ?: '—'); ?></td>
    <td><?php echo esc_html($year ?: '—'); ?></td>
    <td><?php echo esc_html($school ?: '—'); ?></td>
    <td><?php echo esc_html(trim($location . ($location && $sport ? ' · ' : '') . $sport) ?: '—'); ?></td>
</tr>
