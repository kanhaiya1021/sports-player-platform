<?php
/**
 * Single Player Profile Template (/players/{slug}/)
 *
 * Uses the Amelia landing-page design language: the same site header/footer,
 * dark ink background, condensed headings, red accents and rounded panels.
 */

if (!defined('ABSPATH')) {
    exit;
}

$spp_amelia_header = function_exists('amelia_render_home_block') ? (string) amelia_render_home_block('header') : '';

$spp_theme_logo    = get_theme_file_path('assets/images/faast-logos.webp');
$spp_theme_logo    = is_readable($spp_theme_logo) ? get_theme_file_uri('assets/images/faast-logos.webp') : '';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<div class="amelia-site spp-player-page">
    <?php if (trim($spp_amelia_header) !== ''): ?>
        <header class="amelia-header-part wp-block-template-part"><?php echo $spp_amelia_header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by the Amelia theme. ?></header>
    <?php else: ?>
        <header class="amelia-header-part wp-block-template-part">
            <div class="amelia-header" data-amelia-header>
                <?php if ($spp_theme_logo): ?>
                    <a class="amelia-logo amelia-logo-atlas" href="<?php echo esc_url(home_url('/')); ?>">
                        <img src="<?php echo esc_url($spp_theme_logo); ?>" class="amelia-logo-art" alt="<?php echo esc_attr(get_bloginfo('name')); ?>">
                    </a>
                <?php else: ?>
                    <a class="amelia-logo" href="<?php echo esc_url(home_url('/')); ?>"><?php echo esc_html(get_bloginfo('name')); ?></a>
                <?php endif; ?>
                <button class="amelia-menu-button" type="button" aria-expanded="false" aria-controls="amelia-primary-nav" hidden><?php esc_html_e('Menu', 'sports-player-platform'); ?></button>
                <nav class="amelia-nav" id="amelia-primary-nav" aria-label="<?php esc_attr_e('Primary navigation', 'sports-player-platform'); ?>">
                    <ul class="amelia-nav-list">
                        <li><a class="amelia-nav-link" href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('Home', 'sports-player-platform'); ?></a></li>
                        <li><a class="amelia-nav-link" href="<?php echo esc_url(get_post_type_archive_link('spp_event')); ?>"><?php esc_html_e('Tournaments', 'sports-player-platform'); ?></a></li>
                        <li><a class="amelia-nav-link" href="<?php echo esc_url(get_post_type_archive_link('player')); ?>"><?php esc_html_e('Players', 'sports-player-platform'); ?></a></li>
                        <li><a class="amelia-nav-link" href="<?php echo esc_url(get_post_type_archive_link('spp_coach_profile')); ?>"><?php esc_html_e('Coaches', 'sports-player-platform'); ?></a></li>
                        <li><a class="amelia-nav-link" href="<?php echo esc_url(spp_page_url('pricing')); ?>"><?php esc_html_e('Pricing', 'sports-player-platform'); ?></a></li>
                    </ul>
                    <div class="amelia-header-actions">
                        <a class="amelia-button amelia-button--signin" href="<?php echo esc_url(spp_page_url('login')); ?>"><?php esc_html_e('Sign-in', 'sports-player-platform'); ?></a>
                        <a class="amelia-button amelia-button--red amelia-button--contact" href="<?php echo esc_url(spp_page_url('contact')); ?>"><?php esc_html_e('Contact', 'sports-player-platform'); ?></a>
                    </div>
                </nav>
            </div>
        </header>
    <?php endif; ?>

    <main id="amelia-main" class="amelia-main">
        <?php while (have_posts()): the_post(); ?>
            <?php
            $player = get_post();
            $player_id = $player->ID;
            SPP_Public::get_instance()->track_player_view($player_id);

            $assets = SPP_PLUGIN_URL . 'assets/images/player-profile/';
            $field = static function (string $key) use ($player_id): string {
                $value = SPP_Player_Profile::get($player_id, $key);
                return is_scalar($value) ? trim((string) $value) : '';
            };
            $sport = $field('sport');
            $school = $field('school');
            $city = $field('location');
            $grad_year = $field('graduation_year');
            $height = $field('height');
            $weight = $field('weight');
            $jersey = ltrim($field('player_jersey'), '#');
            $bio = trim(get_the_content(null, false, $player));
            $summary = trim(wp_strip_all_tags($player->post_excerpt));
            $photo = get_the_post_thumbnail_url($player_id, 'full') ?: $field('avatar_url');
            $gallery = array_values(array_filter(SPP_Player_Profile::urls($field('image_gallery'))));
            $highlights = array_filter(SPP_Player_Profile::urls($field('videos_highlights')));
            $social_links = array_filter(SPP_Player_Profile::urls($field('social_media')));
            $poster = $field('highlight_poster_url') ?: (reset($gallery) ?: $photo);
            $awards = array_filter(array_map('trim', preg_split('/\R/', $field('awards'))));
            $gpa = $field('gpa');
            $teams = (array) SPP_Player_Profile::get($player_id, 'team_seasons');
            $seasons = (array) SPP_Player_Profile::get($player_id, 'season_stats');
            $seasons = is_array($seasons['rows'] ?? null) ? $seasons['rows'] : $seasons;
            $athletic_notes = $field('athletic_stats');
            $team_history = array();
            foreach ($teams as $row) {
                $team = is_array($row) && !empty($row['team_id']) ? get_post((int) $row['team_id']) : null;
                if ($team && $team->post_type === 'team' && $team->post_status === 'publish' && $team->post_password === '') {
                    $team_history[] = array('team' => $team, 'season' => (string) ($row['season'] ?? ''));
                }
            }

            $facts = array_filter(array(
                'sport.svg' => $sport,
                'education.svg' => $school,
                'location.svg' => implode(' | ', array_filter(array(
                    $city,
                    $grad_year !== '' ? sprintf(__('Class of %s', 'sports-player-platform'), $grad_year) : '',
                ))),
            ));
            $attributes = array_filter(array(
                __('Height', 'sports-player-platform') => $height !== '' ? $height . ' cm' : '',
                __('Weight', 'sports-player-platform') => $weight !== '' ? $weight . ' kg' : '',
                __('Position', 'sports-player-platform') => $field('playing_position'),
                __('School / Club', 'sports-player-platform') => $school ?: $field('club'),
                __('Grad year', 'sports-player-platform') => $grad_year,
            ), static fn (string $value): bool => $value !== '');

            $sport_metrics = SPP_Player_Profile::stat_sports();
            $author_id = SPP_Player_Profile::owner_id($player);
            $recruitable = $player->post_status === 'publish' && $player->post_password === '';
            ?>
            <div class="spp-profile-stage">
                <div class="amelia-container spp-profile-layout<?php echo $photo ? '' : ' spp-profile-layout--no-portrait'; ?>">
                    <?php if ($photo): ?>
                        <figure class="spp-profile-portrait">
                            <img src="<?php echo esc_url($photo); ?>" alt="<?php the_title_attribute(); ?>" fetchpriority="high" decoding="async">
                            <?php if ($jersey !== ''): ?>
                                <span class="spp-profile-jersey">#<?php echo esc_html($jersey); ?></span>
                            <?php endif; ?>
                        </figure>
                    <?php endif; ?>

                    <section class="spp-profile-card spp-profile-intro">
                        <h1><?php the_title(); ?></h1>
                        <?php if ($facts): ?>
                            <ul class="spp-profile-facts">
                                <?php foreach ($facts as $icon => $fact): ?>
                                    <li><img src="<?php echo esc_url($assets . $icon); ?>" alt=""><span><?php echo esc_html($fact); ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if ($summary !== ''): ?>
                            <p class="spp-profile-summary"><img src="<?php echo esc_url($assets . 'info.svg'); ?>" alt=""><span><?php echo esc_html($summary); ?></span></p>
                        <?php endif; ?>
                        <?php if ($bio !== ''): ?>
                            <div class="spp-profile-bio">
                                <h2><?php esc_html_e('About', 'sports-player-platform'); ?></h2>
                                <?php echo wp_kses_post(apply_filters('the_content', $bio)); ?>
                            </div>
                        <?php endif; ?>
                    </section>

                    <div class="spp-profile-left">
                        <?php if ($attributes || $athletic_notes !== '' || $seasons || $team_history): ?>
                            <section class="spp-profile-card spp-profile-athletics" id="athletic-profile">
                                <h2><?php esc_html_e('Athletic profile', 'sports-player-platform'); ?></h2>
                                <?php if ($attributes): ?>
                                    <dl class="spp-profile-attributes">
                                        <?php foreach ($attributes as $label => $value): ?>
                                            <div><dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html($value); ?></dd></div>
                                        <?php endforeach; ?>
                                    </dl>
                                <?php endif; ?>
                                <?php if ($athletic_notes !== '' || $seasons || $team_history): ?>
                                    <details class="spp-profile-season">
                                        <summary><?php esc_html_e('Season stats and teams', 'sports-player-platform'); ?></summary>
                                        <?php if ($athletic_notes !== ''): ?>
                                            <p><?php echo nl2br(esc_html($athletic_notes)); ?></p>
                                        <?php endif; ?>
                                        <?php foreach ($seasons as $row): ?>
                                            <?php if (is_array($row) && isset($row['metrics']) && is_array($row['metrics'])): ?>
                                                <?php $metric_labels = $sport_metrics[$row['sport'] ?? '']['metrics'] ?? array(); ?>
                                                <h3><?php echo esc_html(implode(' · ', array_filter(array($row['season'] ?? '', $row['competition'] ?? '')))); ?></h3>
                                                <dl class="spp-profile-attributes">
                                                    <?php foreach (array_intersect_key($row['metrics'], $metric_labels) as $metric => $value): ?>
                                                        <div><dt><?php echo esc_html($metric_labels[$metric]); ?></dt><dd><?php echo esc_html((string) $value); ?></dd></div>
                                                    <?php endforeach; ?>
                                                </dl>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                        <?php if ($team_history): ?>
                                            <ul class="spp-profile-team-list">
                                                <?php foreach ($team_history as $row): ?>
                                                    <li><a href="<?php echo esc_url(get_permalink($row['team'])); ?>"><?php echo esc_html(get_the_title($row['team'])); ?></a> <?php echo esc_html($row['season']); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </details>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>

                        <?php if ($recruitable): ?>
                            <section class="spp-profile-card spp-profile-recruiting" id="spp-contact">
                                <?php $spp_compact_profile = true; require SPP_PLUGIN_DIR . 'templates/membership/player-contact.php'; ?>
                                <div class="spp-action-list">
                                    <?php if ($author_id && is_user_logged_in() && SPP_Message_Store::relationship_allowed(get_current_user_id(), $author_id)): ?>
                                        <?php echo do_shortcode('[spp_message_form recipient_id="' . absint($author_id) . '"]'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted shortcode output. ?>
                                    <?php endif; ?>
                                    <?php if (is_user_logged_in() && ('coach' === SPP_Messaging::role(get_current_user_id()) || get_current_user_id() === $author_id)): ?>
                                        <?php foreach (SPP_Guardian::approved_parents($player_id) as $guardian): ?>
                                            <section class="spp-guardian-contact">
                                                <h3><?php printf(esc_html__('Message %s (%s)', 'sports-player-platform'), esc_html($guardian['display_name']), esc_html(ucfirst($guardian['relationship']))); ?></h3>
                                                <?php echo do_shortcode('[spp_message_form recipient_id="' . absint($guardian['parent_user_id']) . '"]'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted shortcode output. ?>
                                            </section>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <?php if (is_user_logged_in() && (current_user_can('view_saved_players') || current_user_can('manage_options')) && (current_user_can('manage_options') || spp_user_has_membership(get_current_user_id(), 'paid'))): ?>
                                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                            <input type="hidden" name="action" value="spp_save_player">
                                            <input type="hidden" name="player_id" value="<?php echo esc_attr((string) $player_id); ?>">
                                            <?php wp_nonce_field('spp_save_player_' . $player_id, '_wpnonce'); ?>
                                            <button type="submit" class="spp-btn-secondary"><?php esc_html_e('Save to shortlist', 'sports-player-platform'); ?></button>
                                        </form>
                                    <?php endif; ?>
                                    <?php require SPP_PLUGIN_DIR . 'templates/player/recruiting-list-form.php'; ?>
                                    <?php if (!is_user_logged_in()): ?>
                                        <a class="amelia-button" href="<?php echo esc_url(spp_page_url('login')); ?>"><?php esc_html_e('Sign in to recruit', 'sports-player-platform'); ?></a>
                                    <?php endif; ?>
                                    <?php if (!$spp_contact_allowed): ?>
                                        <a class="amelia-button amelia-button--red" href="<?php echo esc_url(spp_page_url('pricing')); ?>"><?php esc_html_e('View plans', 'sports-player-platform'); ?></a>
                                    <?php endif; ?>
                                    <?php foreach ($social_links as $url): ?>
                                        <a class="spp-profile-social" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(wp_parse_url($url, PHP_URL_HOST)); ?></a>
                                    <?php endforeach; ?>
                                </div>
                            </section>
                        <?php endif; ?>
                    </div>

                    <div class="spp-profile-right">
                        <?php if ($gpa !== '' || $awards): ?>
                            <section class="spp-profile-card" id="academics">
                                <h2><?php esc_html_e('Academic info & awards', 'sports-player-platform'); ?></h2>
                                <?php if ($gpa !== ''): ?>
                                    <p class="spp-profile-gpa"><strong><?php esc_html_e('GPA', 'sports-player-platform'); ?></strong> <?php echo esc_html($gpa); ?></p>
                                <?php endif; ?>
                                <?php if ($awards): ?>
                                    <ul class="spp-profile-awards">
                                        <?php foreach ($awards as $award): ?>
                                            <?php [$title, $description] = array_pad(explode(':', $award, 2), 2, ''); ?>
                                            <li>
                                                <img src="<?php echo esc_url($assets . 'award.svg'); ?>" alt="">
                                                <div>
                                                    <strong><?php echo esc_html(trim($title)); ?></strong>
                                                    <?php if (trim($description) !== ''): ?><p><?php echo esc_html(trim($description)); ?></p><?php endif; ?>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>

                        <?php if ($gallery): ?>
                            <section class="spp-profile-card" id="gallery" data-player-gallery>
                                <h2><?php esc_html_e('Photo gallery', 'sports-player-platform'); ?></h2>
                                <div class="spp-profile-gallery">
                                    <?php foreach ($gallery as $index => $url): ?>
                                        <a href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr(sprintf(__('Open photo %d', 'sports-player-platform'), $index + 1)); ?>" data-gallery-photo
                                            data-gallery-position="<?php echo esc_attr(sprintf(/* translators: 1: Photo number, 2: Total number of photos. */ __('Photo %1$d of %2$d', 'sports-player-platform'), $index + 1, count($gallery))); ?>">
                                            <img src="<?php echo esc_url($url); ?>" alt="" loading="lazy" decoding="async">
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                                <dialog class="spp-gallery-lightbox" aria-label="<?php esc_attr_e('Photo gallery', 'sports-player-platform'); ?>">
                                    <div class="spp-gallery-lightbox-toolbar">
                                        <button type="button" data-gallery-close autofocus aria-label="<?php esc_attr_e('Close gallery', 'sports-player-platform'); ?>">&times;</button>
                                    </div>
                                    <div class="spp-gallery-lightbox-frame">
                                        <?php if (count($gallery) > 1): ?>
                                            <button type="button" data-gallery-previous aria-label="<?php esc_attr_e('Previous photo', 'sports-player-platform'); ?>">&lsaquo;</button>
                                        <?php endif; ?>
                                        <div class="spp-gallery-lightbox-media">
                                            <p data-gallery-error role="status" hidden><?php esc_html_e('This photo could not be loaded.', 'sports-player-platform'); ?></p>
                                        </div>
                                        <?php if (count($gallery) > 1): ?>
                                            <button type="button" data-gallery-next aria-label="<?php esc_attr_e('Next photo', 'sports-player-platform'); ?>">&rsaquo;</button>
                                        <?php endif; ?>
                                    </div>
                                    <p class="spp-gallery-lightbox-position" aria-live="polite" aria-atomic="true" data-gallery-position-label></p>
                                </dialog>
                            </section>
                        <?php endif; ?>

                        <?php if ($highlights): ?>
                            <section class="spp-profile-card" id="highlights">
                                <h2><?php esc_html_e('Highlight video', 'sports-player-platform'); ?></h2>
                                <?php foreach ($highlights as $index => $url): ?>
                                    <?php
                                    $extension = strtolower(pathinfo((string) wp_parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));
                                    $is_video = in_array($extension, array('mp4', 'm4v', 'webm', 'ogv'), true);
                                    $embed = SPP_Dashboard_Media::embed_url($url);
                                    $label = count($highlights) > 1 ? sprintf(__('Play highlight video %d', 'sports-player-platform'), $index + 1) : __('Play highlight video', 'sports-player-platform');
                                    ?>
                                    <?php if ($is_video || $embed): ?>
                                        <details class="spp-profile-highlight">
                                            <summary class="spp-profile-play">
                                                <?php if ($poster): ?><img class="spp-profile-video-poster" src="<?php echo esc_url($poster); ?>" alt="" loading="lazy"><?php endif; ?>
                                                <img class="spp-profile-play-icon" src="<?php echo esc_url($assets . 'play.svg'); ?>" alt="">
                                                <span class="screen-reader-text spp-profile-play-label"><?php echo esc_html($label); ?></span>
                                                <span class="spp-profile-close-label"><?php esc_html_e('Close video', 'sports-player-platform'); ?></span>
                                            </summary>
                                            <?php if ($is_video): ?>
                                                <video src="<?php echo esc_url($url); ?>" <?php if ($poster): ?>poster="<?php echo esc_url($poster); ?>"<?php endif; ?> controls playsinline preload="none"></video>
                                            <?php else: ?>
                                                <iframe src="<?php echo esc_url($embed); ?>" title="<?php echo esc_attr($label); ?>" loading="lazy" allowfullscreen></iframe>
                                            <?php endif; ?>
                                        </details>
                                    <?php else: ?>
                                        <a class="amelia-button" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($label); ?></a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </section>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>

        <?php if (function_exists('amelia_render_home_block')): ?>
            <?php echo amelia_render_home_block('game-cta'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by the Amelia theme. ?>
        <?php endif; ?>
    </main>


    <?php if (function_exists('amelia_render_home_block')): ?>
        <?php block_footer_area(); ?>
    <?php else: ?>
        <footer class="amelia-footer-part wp-block-template-part">
            <div class="amelia-footer">
                <div class="amelia-footer-shade">
                    <div class="amelia-container amelia-footer-details">
                        <?php if ($spp_theme_logo): ?>
                            <div class="amelia-logo amelia-logo-atlas"><img src="<?php echo esc_url($spp_theme_logo); ?>" class="amelia-logo-art" alt="<?php echo esc_attr(get_bloginfo('name')); ?>"></div>
                        <?php endif; ?>
                        <p class="amelia-copyright">&copy; <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?></p>
                    </div>
                </div>
            </div>
        </footer>
    <?php endif; ?>
</div>
</div>
<?php wp_footer(); ?>
</body>
</html>
