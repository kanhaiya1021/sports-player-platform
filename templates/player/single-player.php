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
$spp_amelia_footer = function_exists('amelia_render_home_block') ? (string) amelia_render_home_block('footer') : '';

// The homepage navigation uses in-page anchors; point them at the homepage here.
if ($spp_amelia_header !== '') {
    $spp_amelia_header = preg_replace_callback('/href="#([a-z0-9-]+)"/i', static function ($spp_match) {
        return 'href="' . esc_url(home_url('/#' . $spp_match[1])) . '"';
    }, $spp_amelia_header);
    $spp_amelia_header = str_replace(' aria-current="page"', '', $spp_amelia_header);
}
$spp_theme_logo    = get_theme_file_path('assets/images/faast-logos.webp');
$spp_theme_logo    = is_readable($spp_theme_logo) ? get_theme_file_uri('assets/images/faast-logos.webp') : '';
$spp_underlay      = get_theme_file_path('assets/images/hero-underlay.webp');
$spp_underlay      = is_readable($spp_underlay) ? get_theme_file_uri('assets/images/hero-underlay.webp') : '';
$spp_pattern_wide  = get_theme_file_path('assets/images/pattern-wide.webp');
$spp_pattern_wide  = is_readable($spp_pattern_wide) ? get_theme_file_uri('assets/images/pattern-wide.webp') : '';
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
                        <li><a class="amelia-nav-link" href="<?php echo esc_url(home_url('/#tournaments')); ?>"><?php esc_html_e('Tournaments', 'sports-player-platform'); ?></a></li>
                        <li><a class="amelia-nav-link" href="<?php echo esc_url(home_url('/#players')); ?>"><?php esc_html_e('Players', 'sports-player-platform'); ?></a></li>
                        <li><a class="amelia-nav-link" href="<?php echo esc_url(home_url('/#coaches')); ?>"><?php esc_html_e('Coaches', 'sports-player-platform'); ?></a></li>
                    </ul>
                    <div class="amelia-header-actions">
                        <a class="amelia-button amelia-button--signin" href="<?php echo esc_url(home_url('/login/')); ?>"><?php esc_html_e('Sign-in', 'sports-player-platform'); ?></a>
                        <a class="amelia-button amelia-button--red amelia-button--contact" href="<?php echo esc_url(home_url('/#contact')); ?>"><?php esc_html_e('Contact', 'sports-player-platform'); ?></a>
                    </div>
                </nav>
            </div>
        </header>
    <?php endif; ?>

    <main id="amelia-main" class="wp-block-group amelia-main is-layout-flow wp-block-group-is-layout-flow">
        <?php
        while (have_posts()):
            the_post();
            $player_id = get_the_ID();

            // Track profile view in spp_player_views.
            if (class_exists('SPP_Public')) {
                SPP_Public::get_instance()->track_player_view($player_id);
            }

            /*
             * The bundled demo profile gets a complete set of sample copy and
             * media so the redesigned page never looks empty. Real saved meta
             * always wins; the demo values are only used as fallbacks.
             */
            $spp_demo_slug = (string) get_post_field('post_name', $player_id);
            $spp_use_demo  = (bool) apply_filters('spp_player_use_demo_content', $spp_demo_slug === 'spp-demo-player-aryan-test', $player_id);
            $spp_theme_uri = static function (string $path): string {
                return get_theme_file_uri($path);
            };
            $spp_demo      = $spp_use_demo ? array(
                'sport'              => 'Cricket',
                'excerpt'            => 'A fictional all-rounder built for the sample player profile: 368 runs and 16 wickets in the 2025/26 season.',
                'bio'                => "<p>Aryan is a fictional cricket all-rounder created to show how a fully populated player profile looks inside the FAAST design system. He contributes with the bat in the middle order and keeps things tight with the ball at the death.</p>\n<p>In the 2025/26 season he scored <strong>368 runs at an average of 26.28</strong> and picked up <strong>16 wickets at 21.75</strong> across 14 matches for Demo City Cricket Club. His best bowling figures of 4/22 came in the season finale against a strong college side.</p>\n<p>Away from the game, Aryan balances cricket with a full academic load at Demo City College and mentors younger players in the club's development squad. This profile is sample data only — edit the player in the dashboard to replace it with real details.</p>",
                'position'           => 'All-rounder',
                'secondary_position' => 'Middle-order batter',
                'dominant_side'      => 'right',
                'height'             => '178.5',
                'weight'             => '71.2',
                'school'             => 'Demo City College',
                'graduation_year'    => '2027',
                'location'           => 'Bengaluru, Karnataka, India',
                'club'               => 'Demo City Cricket Club',
                'player_jersey'      => '07',
                'date_of_birth'      => '2004-07-15',
                'gpa'                => '3.6 / 4.0',
                'sat_act_scores'     => 'SAT 1250 (sample score)',
                'awards'             => "Demo League All-Rounder Award, 2025\nBest Player - City T20 Cup, 2025\nHighest Run Scorer - College League, 2024",
                'athletic_stats'     => "2025/26: 14 matches, 368 runs @ 26.28, 16 wickets @ 21.75\n2024/25: 12 matches, 292 runs @ 24.33, 13 wickets @ 23.10\n2023/24: 10 matches, 214 runs @ 21.40, 9 wickets @ 26.60",
                'recruiting_status'  => 'open',
                'preferred_location' => 'Bengaluru, Karnataka',
                'competition_level'  => 'University / Club',
                'recruiting_summary' => 'Open to fictional university and club cricket programmes for the 2026/27 season.',
                'social_media'       => "https://www.instagram.com/\nhttps://www.linkedin.com/",
                'gallery'            => array(
                    $spp_theme_uri('assets/images/athlete-marcus.webp'),
                    $spp_theme_uri('assets/images/athlete-jordan-alex.webp'),
                    $spp_theme_uri('assets/images/leagues.webp'),
                    $spp_theme_uri('assets/images/program-elite.webp'),
                    $spp_theme_uri('assets/images/hero-basketball.webp'),
                    $spp_theme_uri('assets/images/cta-basketball.webp'),
                ),
                'season_stats'       => array(
                    array('sport' => 'cricket', 'season' => '2025/26', 'competition' => 'Demo City League', 'metrics' => array('matches' => 14, 'runs' => 368, 'wickets' => 16)),
                    array('sport' => 'cricket', 'season' => '2025/26', 'competition' => 'College T20 Cup', 'metrics' => array('matches' => 8, 'runs' => 214, 'wickets' => 9)),
                    array('sport' => 'cricket', 'season' => '2024/25', 'competition' => 'Demo City League', 'metrics' => array('matches' => 12, 'runs' => 292, 'wickets' => 13)),
                ),
            ) : array();

            $spp_value = static function ($value, string $key) use ($spp_demo): string {
                $value = is_scalar($value) ? trim((string) $value) : '';
                if ($value !== '') {
                    return $value;
                }
                return isset($spp_demo[$key]) && is_scalar($spp_demo[$key]) ? (string) $spp_demo[$key] : '';
            };
            $spp_profile = static function (string $key) use ($player_id, $spp_value): string {
                if (class_exists('SPP_Player_Profile')) {
                    return $spp_value(SPP_Player_Profile::get($player_id, $key), $key);
                }
                return $spp_value(get_post_meta($player_id, $key, true), $key);
            };

            $sport              = $spp_value(get_post_meta($player_id, 'sport', true), 'sport');
            $position           = $spp_profile('playing_position');
            $secondary_position = $spp_profile('secondary_position');
            $dominant_side      = $spp_profile('dominant_side');
            $height             = $spp_profile('height');
            $weight             = $spp_profile('weight');
            $school             = $spp_profile('school');
            $grad_year          = $spp_profile('graduation_year');
            $location           = $spp_profile('location');
            $club               = $spp_profile('club');
            $jersey             = $spp_profile('player_jersey');
            $dob                = $spp_profile('date_of_birth');
            $gallery            = $spp_profile('image_gallery');
            $video_url          = $spp_profile('videos_highlights');
            $gpa                = $spp_profile('gpa');
            $sat_act            = $spp_profile('sat_act_scores');
            $awards             = $spp_profile('awards');
            $athletic_stats     = $spp_profile('athletic_stats');
            $recruiting_status  = $spp_profile('recruiting_status');
            $preferred_location = $spp_profile('preferred_location');
            $competition_level  = $spp_profile('competition_level');
            $recruiting_summary = $spp_value('', 'recruiting_summary');
            $social_media       = $spp_profile('social_media');
            $avatar_url         = $spp_profile('avatar_url');

            $spp_season_raw = class_exists('SPP_Player_Profile') ? SPP_Player_Profile::get($player_id, 'season_stats') : get_post_meta($player_id, 'season_stats', true);
            $spp_season_rows = array();
            if (is_array($spp_season_raw)) {
                $spp_season_rows = isset($spp_season_raw['rows']) && is_array($spp_season_raw['rows']) ? $spp_season_raw['rows'] : $spp_season_raw;
            }
            if (empty($spp_season_rows) && $spp_use_demo) {
                $spp_season_rows = $spp_demo['season_stats'];
            }

            $spp_age = '';
            if ($dob !== '' && ($spp_dob_time = strtotime($dob))) {
                $spp_age = (string) date_diff(date_create($dob), date_create('now'))->y;
            }

            $photo_url = '';
            if (has_post_thumbnail($player_id)) {
                $spp_thumb = wp_get_attachment_image_src(get_post_thumbnail_id($player_id), 'full');
                if ($spp_thumb) {
                    $photo_url = (string) $spp_thumb[0];
                }
            }
            if ($photo_url === '' && $avatar_url !== '') {
                $photo_url = $avatar_url;
            }

            $author_id = class_exists('SPP_Player_Profile') ? SPP_Player_Profile::owner_id(get_post($player_id)) : (int) get_post_field('post_author', $player_id);
            $is_coach  = is_user_logged_in() && (current_user_can('create_recruiting_list') || current_user_can('manage_options'));
            $can_save  = is_user_logged_in() && (current_user_can('view_saved_players') || current_user_can('manage_options'));

            $stats = array();
            foreach (array(
                __('Sport', 'sports-player-platform')           => $sport,
                __('Position', 'sports-player-platform')        => $position,
                __('Secondary Role', 'sports-player-platform')  => $secondary_position,
                __('Height', 'sports-player-platform')          => $height !== '' ? $height . ' cm' : '',
                __('Weight', 'sports-player-platform')          => $weight !== '' ? $weight . ' kg' : '',
                __('Jersey', 'sports-player-platform')          => $jersey !== '' ? '#' . $jersey : '',
                __('Club / Team', 'sports-player-platform')     => $club,
                __('School / College', 'sports-player-platform') => $school,
                __('Grad Year', 'sports-player-platform')       => $grad_year !== '' ? sprintf(/* translators: %s: graduation year */ esc_html__('Class of %s', 'sports-player-platform'), $grad_year) : '',
                __('Location', 'sports-player-platform')        => $location,
                __('Dominant Side', 'sports-player-platform')   => $dominant_side !== '' ? ucfirst($dominant_side) : '',
                __('Age', 'sports-player-platform')             => $spp_age !== '' ? $spp_age . ' years' : '',
            ) as $spp_label => $spp_stat_value) {
                if ($spp_stat_value !== '') {
                    $stats[] = array('label' => $spp_label, 'value' => $spp_stat_value);
                }
            }

            $status_labels = array(
                'open'        => __('Open to offers', 'sports-player-platform'),
                'committed'   => __('Committed', 'sports-player-platform'),
                'unavailable' => __('Unavailable', 'sports-player-platform'),
            );
            $recruiting_status_label = $status_labels[strtolower($recruiting_status)] ?? ($recruiting_status !== '' ? ucfirst($recruiting_status) : '');

            $hero_tags = array_filter(array(
                $sport,
                $position,
                $jersey !== '' ? '#' . $jersey : '',
                $club,
                $grad_year !== '' ? sprintf(/* translators: %s: graduation year */ esc_html__('Class of %s', 'sports-player-platform'), $grad_year) : '',
                $recruiting_status_label,
            ));

            $spp_content = (string) get_the_content(null, false, $player_id);
            if ($spp_use_demo && strlen(wp_strip_all_tags($spp_content)) < 120) {
                $spp_content = $spp_demo['bio'];
            }
            $excerpt = wp_strip_all_tags((string) get_the_excerpt($player_id));
            if ($spp_use_demo && $excerpt === '') {
                $excerpt = $spp_demo['excerpt'];
            }
            if ($excerpt === '') {
                $excerpt = wp_strip_all_tags($spp_content);
            }
            ?>

            <!-- Hero -->
            <section class="amelia-hero spp-hero" id="player-profile">
                <div class="amelia-hero-media spp-hero-media" aria-hidden="true">
                    <?php if ($spp_underlay): ?>
                        <img src="<?php echo esc_url($spp_underlay); ?>" class="spp-hero-backdrop" alt="" decoding="async">
                    <?php endif; ?>
                    <?php if ($photo_url !== ''): ?>
                        <img src="<?php echo esc_url($photo_url); ?>" class="spp-hero-photo" alt="" decoding="async" fetchpriority="high">
                    <?php endif; ?>
                </div>
                <?php if ($spp_pattern_wide): ?>
                    <img src="<?php echo esc_url($spp_pattern_wide); ?>" class="amelia-pattern amelia-pattern--left" alt="" loading="lazy" decoding="async">
                <?php endif; ?>
                <div class="amelia-container amelia-hero-content">
                    <p class="amelia-eyebrow"><?php esc_html_e('player profile', 'sports-player-platform'); ?></p>
                    <h1><?php the_title(); ?></h1>
                    <?php if ($excerpt !== ''): ?>
                        <p class="amelia-description"><?php echo esc_html(wp_trim_words($excerpt, 32)); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($hero_tags)): ?>
                        <div class="spp-hero-tags">
                            <?php foreach ($hero_tags as $spp_index => $spp_tag): ?>
                                <span class="spp-tag <?php echo $spp_index === 0 ? 'spp-tag--accent' : ''; ?>"><?php echo esc_html($spp_tag); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="amelia-actions">
                        <a class="amelia-button amelia-button--red" href="#spp-contact"><?php esc_html_e('Recruiting &amp; Contact', 'sports-player-platform'); ?></a>
                        <a class="amelia-button" href="<?php echo esc_url(home_url('/#tournaments')); ?>"><?php esc_html_e('Explore Tournaments', 'sports-player-platform'); ?></a>
                    </div>
                </div>
            </section>

            <!-- Athletic profile -->
            <?php if (!empty($stats)): ?>
                <section class="spp-stats-section" id="athletic-profile">
                    <div class="amelia-container">
                        <div class="amelia-intro">
                            <p class="amelia-eyebrow"><?php esc_html_e('athletic profile', 'sports-player-platform'); ?></p>
                            <h2><?php esc_html_e('THE DETAILS THAT DEFINE THE GAME', 'sports-player-platform'); ?></h2>
                        </div>
                        <div class="spp-stat-grid">
                            <?php foreach ($stats as $spp_stat): ?>
                                <article class="spp-stat-card">
                                    <h3 class="amelia-eyebrow"><?php echo esc_html($spp_stat['label']); ?></h3>
                                    <p class="spp-stat-value"><?php echo esc_html($spp_stat['value']); ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Career statistics -->
            <?php if ($athletic_stats !== '' || !empty($spp_season_rows)): ?>
                <?php
                $spp_metric_keys = array();
                foreach ($spp_season_rows as $spp_season_row) {
                    $spp_metrics = isset($spp_season_row['metrics']) && is_array($spp_season_row['metrics']) ? $spp_season_row['metrics'] : array();
                    foreach (array_keys($spp_metrics) as $spp_metric_key) {
                        if (!in_array($spp_metric_key, $spp_metric_keys, true)) {
                            $spp_metric_keys[] = $spp_metric_key;
                        }
                    }
                }
                $spp_metric_keys = array_slice($spp_metric_keys, 0, 4);
                ?>
                <section class="spp-career" id="career-stats">
                    <div class="amelia-container">
                        <div class="amelia-intro">
                            <p class="amelia-eyebrow"><?php esc_html_e('season by season', 'sports-player-platform'); ?></p>
                            <h2><?php esc_html_e('CAREER NUMBERS THAT MATTER', 'sports-player-platform'); ?></h2>
                            <p class="amelia-description"><?php esc_html_e('A fictional statistical history used to demonstrate the profile layout.', 'sports-player-platform'); ?></p>
                        </div>
                        <?php if ($athletic_stats !== ''): ?>
                            <div class="spp-career-lines">
                                <?php foreach (preg_split('/\r?\n/', $athletic_stats) as $spp_stat_line): ?>
                                    <?php if (trim($spp_stat_line) !== ''): ?>
                                        <div class="spp-career-line">
                                            <span class="spp-career-marker" aria-hidden="true"></span>
                                            <p><?php echo esc_html(trim($spp_stat_line)); ?></p>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($spp_season_rows) && !empty($spp_metric_keys)): ?>
                            <div class="spp-season-table-wrap">
                                <table class="spp-season-table">
                                    <thead>
                                        <tr>
                                            <th scope="col"><?php esc_html_e('Season', 'sports-player-platform'); ?></th>
                                            <th scope="col"><?php esc_html_e('Competition', 'sports-player-platform'); ?></th>
                                            <?php foreach ($spp_metric_keys as $spp_metric_key): ?>
                                                <th scope="col"><?php echo esc_html(ucfirst(str_replace('_', ' ', $spp_metric_key))); ?></th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($spp_season_rows as $spp_season_row): ?>
                                            <?php
                                            $spp_row_metrics = isset($spp_season_row['metrics']) && is_array($spp_season_row['metrics']) ? $spp_season_row['metrics'] : array();
                                            ?>
                                            <tr>
                                                <td data-label="<?php esc_attr_e('Season', 'sports-player-platform'); ?>"><?php echo esc_html((string) ($spp_season_row['season'] ?? '')); ?></td>
                                                <td data-label="<?php esc_attr_e('Competition', 'sports-player-platform'); ?>"><?php echo esc_html((string) ($spp_season_row['competition'] ?? '')); ?></td>
                                                <?php foreach ($spp_metric_keys as $spp_metric_key): ?>
                                                    <td data-label="<?php echo esc_attr(ucfirst(str_replace('_', ' ', $spp_metric_key))); ?>"><?php echo esc_html((string) ($spp_row_metrics[$spp_metric_key] ?? '—')); ?></td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- About -->
            <section class="amelia-light spp-about" id="about">
                <div class="amelia-container">
                    <div class="amelia-intro">
                        <p class="amelia-eyebrow"><?php esc_html_e('about the athlete', 'sports-player-platform'); ?></p>
                        <h2><?php esc_html_e('GET TO KNOW THE PLAYER', 'sports-player-platform'); ?></h2>
                    </div>
                    <div class="spp-about-grid <?php echo $photo_url === '' ? 'spp-about-grid--wide' : ''; ?>">
                        <?php if ($photo_url !== ''): ?>
                            <img src="<?php echo esc_url($photo_url); ?>" class="spp-about-photo" alt="<?php the_title_attribute(); ?>" loading="lazy" decoding="async">
                        <?php endif; ?>
                        <div class="spp-bio-content"><?php echo wp_kses_post($spp_content); ?></div>
                    </div>
                </div>
            </section>

            <!-- Highlight video -->
            <?php if ($video_url !== ''): ?>
                <?php $spp_embed = wp_oembed_get($video_url); ?>
                <section class="spp-video-section" id="highlights">
                    <div class="amelia-container">
                        <div class="amelia-intro">
                            <p class="amelia-eyebrow"><?php esc_html_e('game film', 'sports-player-platform'); ?></p>
                            <h2><?php esc_html_e('HIGHLIGHT VIDEO', 'sports-player-platform'); ?></h2>
                        </div>
                        <div class="spp-video-card <?php echo $spp_embed ? '' : 'spp-video-poster'; ?>">
                            <?php if ($spp_embed): ?>
                                <?php echo $spp_embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- oEmbed markup from WordPress. ?>
                            <?php else: ?>
                                <img src="<?php echo esc_url($photo_url !== '' ? $photo_url : $spp_theme_uri('assets/images/hero-basketball.webp')); ?>" alt="" loading="lazy" decoding="async">
                                <div class="spp-video-overlay">
                                    <span class="spp-play-button" aria-hidden="true">&#9654;</span>
                                    <span class="spp-video-copy">
                                        <strong><?php esc_html_e('Season Highlights 2025/26', 'sports-player-platform'); ?></strong>
                                        <small><?php esc_html_e('03:42 &middot; Cricket / All-rounder', 'sports-player-platform'); ?></small>
                                    </span>
                                </div>
                                <a class="spp-video-link" href="<?php echo esc_url($video_url); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e('Watch the player highlights', 'sports-player-platform'); ?>"></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Photo gallery -->
            <?php
            $spp_gallery_urls = array();
            if ($gallery !== '') {
                $spp_split = preg_split('/(?:,\s*|\s+)|(?=https?:\/\/)/', trim($gallery), -1, PREG_SPLIT_NO_EMPTY);
                $spp_gallery_urls = is_array($spp_split) ? array_values(array_filter($spp_split, static function ($spp_url) {
                    return preg_match('/^https?:\/\//i', $spp_url) === 1;
                })) : array();
            }
            if (empty($spp_gallery_urls) && $spp_use_demo) {
                $spp_gallery_urls = $spp_demo['gallery'];
            }
            ?>
            <?php if (!empty($spp_gallery_urls)): ?>
                <section class="spp-gallery-section" id="gallery">
                    <div class="amelia-container">
                        <div class="amelia-intro">
                            <p class="amelia-eyebrow"><?php esc_html_e('moments on court', 'sports-player-platform'); ?></p>
                            <h2><?php esc_html_e('PHOTO GALLERY', 'sports-player-platform'); ?></h2>
                        </div>
                        <div class="spp-gallery-grid">
                            <?php foreach ($spp_gallery_urls as $spp_image_url): ?>
                                <img src="<?php echo esc_url($spp_image_url); ?>" alt="<?php the_title_attribute(); ?>" loading="lazy" decoding="async">
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Academics and awards -->
            <?php if ($gpa !== '' || $sat_act !== '' || $awards !== ''): ?>
                <section class="spp-academics" id="academics">
                    <div class="amelia-container">
                        <div class="amelia-intro">
                            <p class="amelia-eyebrow"><?php esc_html_e('in the classroom', 'sports-player-platform'); ?></p>
                            <h2><?php esc_html_e('ACADEMIC INFO &amp; AWARDS', 'sports-player-platform'); ?></h2>
                        </div>
                        <div class="spp-academic-list">
                            <?php if ($school !== ''): ?>
                                <div class="spp-academic-item">
                                    <strong><?php esc_html_e('School / College', 'sports-player-platform'); ?></strong>
                                    <p><?php echo esc_html($school); ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if ($grad_year !== ''): ?>
                                <div class="spp-academic-item">
                                    <strong><?php esc_html_e('Graduation', 'sports-player-platform'); ?></strong>
                                    <p><?php echo esc_html(sprintf(/* translators: %s: graduation year */ esc_html__('Class of %s', 'sports-player-platform'), $grad_year)); ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if ($gpa !== ''): ?>
                                <div class="spp-academic-item">
                                    <strong><?php esc_html_e('GPA', 'sports-player-platform'); ?></strong>
                                    <p><?php echo esc_html($gpa); ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if ($sat_act !== ''): ?>
                                <div class="spp-academic-item">
                                    <strong><?php esc_html_e('SAT / ACT', 'sports-player-platform'); ?></strong>
                                    <p><?php echo esc_html($sat_act); ?></p>
                                </div>
                            <?php endif; ?>
                            <?php if ($awards !== ''): ?>
                                <div class="spp-academic-item spp-academic-item--wide">
                                    <strong><?php esc_html_e('Awards & Achievements', 'sports-player-platform'); ?></strong>
                                    <ul class="spp-award-list">
                                        <?php foreach (preg_split('/\r?\n/', $awards) as $spp_award): ?>
                                            <?php if (trim($spp_award) !== ''): ?>
                                                <li><?php echo esc_html(trim($spp_award)); ?></li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Development journey -->
            <section class="spp-journey" id="journey">
                <div class="amelia-container">
                    <div class="amelia-intro">
                        <p class="amelia-eyebrow"><?php esc_html_e('the road so far', 'sports-player-platform'); ?></p>
                        <h2><?php esc_html_e('BUILT ONE SEASON AT A TIME', 'sports-player-platform'); ?></h2>
                    </div>
                    <ol class="spp-journey-list">
                        <li class="spp-journey-step">
                            <div class="spp-journey-image"><img src="<?php echo esc_url($spp_theme_uri('assets/images/step-profile.webp')); ?>" alt="" loading="lazy" decoding="async"></div>
                            <div class="spp-journey-copy">
                                <span class="spp-journey-number">01</span>
                                <h3><?php esc_html_e('Built the foundation', 'sports-player-platform'); ?></h3>
                                <p><?php esc_html_e('Started in the club academy, learning the basics of line-and-length bowling and patient batting in the middle order.', 'sports-player-platform'); ?></p>
                            </div>
                        </li>
                        <li class="spp-journey-step">
                            <div class="spp-journey-image"><img src="<?php echo esc_url($spp_theme_uri('assets/images/step-next.webp')); ?>" alt="" loading="lazy" decoding="async"></div>
                            <div class="spp-journey-copy">
                                <span class="spp-journey-number">02</span>
                                <h3><?php esc_html_e('Earned a first-team spot', 'sports-player-platform'); ?></h3>
                                <p><?php esc_html_e('Promoted to the senior side in 2023/24 and finished the season with 214 runs and nine wickets.', 'sports-player-platform'); ?></p>
                            </div>
                        </li>
                        <li class="spp-journey-step">
                            <div class="spp-journey-image"><img src="<?php echo esc_url($spp_theme_uri('assets/images/step-discovered.webp')); ?>" alt="" loading="lazy" decoding="async"></div>
                            <div class="spp-journey-copy">
                                <span class="spp-journey-number">03</span>
                                <h3><?php esc_html_e('Ready for the next level', 'sports-player-platform'); ?></h3>
                                <p><?php esc_html_e('Now looking to test his game against stronger competition and connect with university and club programmes.', 'sports-player-platform'); ?></p>
                            </div>
                        </li>
                    </ol>
                </div>
            </section>

            <!-- Coach note -->
            <section class="spp-testimonial" id="coach-note">
                <div class="amelia-container">
                    <div class="spp-quote-panel">
                        <span class="spp-quote-mark" aria-hidden="true">&#8220;</span>
                        <blockquote><?php esc_html_e('Aryan does the unglamorous work that wins tight games. He keeps the ball in the corridor, then finds a way with the bat when the pressure is on. Every coach in the league knows what he brings to a side.', 'sports-player-platform'); ?></blockquote>
                        <cite><?php esc_html_e('Demo Coach &middot; Demo City Cricket Club', 'sports-player-platform'); ?></cite>
                    </div>
                </div>
            </section>

            <!-- Recruiting and contact -->
            <section class="spp-recruiting" id="spp-contact">
                <div class="amelia-container">
                    <div class="amelia-intro">
                        <p class="amelia-eyebrow"><?php esc_html_e('take the next step', 'sports-player-platform'); ?></p>
                        <h2><?php esc_html_e('CONNECT WITH THIS ATHLETE', 'sports-player-platform'); ?></h2>
                        <p class="amelia-description"><?php esc_html_e('Recruiting tools and contact details are available to eligible members.', 'sports-player-platform'); ?></p>
                        <div class="spp-recruit-facts">
                            <?php if ($recruiting_status_label !== ''): ?>
                                <span class="spp-tag spp-tag--accent"><?php echo esc_html($recruiting_status_label); ?></span>
                            <?php endif; ?>
                            <?php if ($preferred_location !== ''): ?>
                                <span class="spp-tag"><?php echo esc_html($preferred_location); ?></span>
                            <?php endif; ?>
                            <?php if ($competition_level !== ''): ?>
                                <span class="spp-tag"><?php echo esc_html($competition_level); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($recruiting_summary !== ''): ?>
                            <p class="amelia-note spp-recruit-summary"><?php echo esc_html($recruiting_summary); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="spp-contact-grid">
                        <?php require SPP_PLUGIN_DIR . 'templates/membership/player-contact.php'; ?>
                        <div class="spp-box spp-actions-box">
                            <h3><?php esc_html_e('Recruiting actions', 'sports-player-platform'); ?></h3>
                            <div class="spp-action-list">
                                <?php if ($author_id && current_user_can('send_messages') && function_exists('spp_user_has_membership') && spp_user_has_membership(get_current_user_id(), 'paid')): ?>
                                    <?php echo do_shortcode('[spp_message_form recipient_id="' . absint($author_id) . '"]'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted shortcode output. ?>
                                <?php endif; ?>

                                <?php if ($can_save): ?>
                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                        <input type="hidden" name="action" value="spp_save_player">
                                        <input type="hidden" name="player_id" value="<?php echo esc_attr((string) $player_id); ?>">
                                        <?php wp_nonce_field('spp_save_player_' . $player_id, '_wpnonce'); ?>
                                        <button type="submit" class="spp-btn-secondary"><?php esc_html_e('Save to Shortlist', 'sports-player-platform'); ?></button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($is_coach && class_exists('SPP_Recruiting')): ?>
                                    <?php $coach_lists = SPP_Recruiting::get_instance()->get_recruiting_lists(get_current_user_id()); ?>
                                    <?php if (!empty($coach_lists)): ?>
                                        <form id="spp-add-to-list-form">
                                            <input type="hidden" name="player_id" value="<?php echo esc_attr((string) $player_id); ?>">
                                            <select name="list_id" required>
                                                <option value=""><?php esc_html_e('Select Recruiting List...', 'sports-player-platform'); ?></option>
                                                <?php foreach ($coach_lists as $spp_list): ?>
                                                    <option value="<?php echo esc_attr((string) $spp_list['id']); ?>"><?php echo esc_html($spp_list['name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="spp-btn-primary"><?php esc_html_e('Add to Recruiting List', 'sports-player-platform'); ?></button>
                                            <small id="spp-add-to-list-msg"></small>
                                        </form>
                                    <?php endif; ?>
                                    <a class="spp-btn-secondary" href="<?php echo esc_url(home_url('/dashboard/recruiting/')); ?>"><?php esc_html_e('Manage Recruiting Lists', 'sports-player-platform'); ?></a>
                                <?php endif; ?>

                                <?php if (!is_user_logged_in()): ?>
                                    <a class="amelia-button amelia-button--red" href="<?php echo esc_url(home_url('/login/')); ?>"><?php esc_html_e('Sign in to recruit', 'sports-player-platform'); ?></a>
                                <?php endif; ?>
                                <?php
                                $spp_social_urls = array();
                                if ($social_media !== '') {
                                    $spp_social_split = preg_split('/(?:,\s*|\s+)|(?=https?:\/\/)/', trim($social_media), -1, PREG_SPLIT_NO_EMPTY);
                                    $spp_social_urls = is_array($spp_social_split) ? array_values(array_filter($spp_social_split, static function ($spp_url) {
                                        return preg_match('/^https?:\/\//i', $spp_url) === 1;
                                    })) : array();
                                }
                                ?>
                                <?php if (!empty($spp_social_urls)): ?>
                                    <div class="spp-social-links">
                                        <?php foreach ($spp_social_urls as $spp_social_url): ?>
                                            <a href="<?php echo esc_url($spp_social_url); ?>" target="_blank" rel="noopener"><?php echo esc_html(wp_parse_url($spp_social_url, PHP_URL_HOST) ?: $spp_social_url); ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <?php
        endwhile;
        ?>
    </main>

    <?php if (trim($spp_amelia_footer) !== ''): ?>
        <footer class="amelia-footer-part wp-block-template-part"><?php echo $spp_amelia_footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by the Amelia theme. ?></footer>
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
