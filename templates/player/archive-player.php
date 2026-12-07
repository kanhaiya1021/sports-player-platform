<?php
/**
 * Player Archive / Directory Template (/players/)
 */

if (!defined('ABSPATH')) {
    exit;
}

$amelia_shell = function_exists('amelia_render_home_block') && wp_is_block_theme();
if (!$amelia_shell) {
    get_header();
}

global $wpdb;

$directory_hero_defaults = [
    'eyebrow' => __('Recognize the work', 'sports-player-platform'),
    'heading' => __('Player Directory', 'sports-player-platform'),
    'intro'   => __('Discover verified athletes by sport, position, graduation year, and location.', 'sports-player-platform'),
    'image'   => 0,
];
$directory_hero_fields = function_exists('amelia_player_directory_fields')
    ? (array) amelia_player_directory_fields()
    : [];
$directory_hero = [
    'eyebrow' => trim((string) ($directory_hero_fields['eyebrow'] ?? '')) ?: $directory_hero_defaults['eyebrow'],
    'heading' => trim((string) ($directory_hero_fields['heading'] ?? '')) ?: $directory_hero_defaults['heading'],
    'intro'   => trim((string) ($directory_hero_fields['intro'] ?? '')) ?: $directory_hero_defaults['intro'],
    'image'   => absint($directory_hero_fields['image'] ?? 0),
];

// --- Dynamic sports list from published player ---
$sports_raw = get_transient('spp_dir_sports');
if (false === $sports_raw) {
    $sports_raw = $wpdb->get_col(
        "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = 'sport' AND meta_value != ''
           AND p.post_type = 'player' AND p.post_status = 'publish' AND p.post_password = ''
         ORDER BY meta_value ASC"
    ) ?: [];
    set_transient('spp_dir_sports', $sports_raw, 30 * MINUTE_IN_SECONDS);
}
$sports = array_map('sanitize_text_field', $sports_raw);

// --- Dynamic positions list from published player meta ---
$positions_raw = get_transient('spp_dir_positions');
if (false === $positions_raw) {
    $positions_raw = $wpdb->get_col(
        "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE (pm.meta_key = 'playing_position' OR (pm.meta_key = 'player_position' AND NOT EXISTS (
             SELECT 1 FROM {$wpdb->postmeta} current_position
             WHERE current_position.post_id = p.ID AND current_position.meta_key = 'playing_position'
         ))) AND meta_value != ''
           AND p.post_type = 'player' AND p.post_status = 'publish' AND p.post_password = ''
         ORDER BY meta_value ASC"
    ) ?: [];
    set_transient('spp_dir_positions', $positions_raw, 30 * MINUTE_IN_SECONDS);
}
$positions = array_map('sanitize_text_field', $positions_raw);

// --- Dynamic graduation year range ---
$grad_year_range = get_transient('spp_dir_grad_years');
if (false === $grad_year_range) {
    $row = $wpdb->get_row(
        "SELECT MIN(CAST(meta_value AS UNSIGNED)) AS min_year,
                MAX(CAST(meta_value AS UNSIGNED)) AS max_year
         FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = 'graduation_year'
           AND meta_value REGEXP '^[0-9]{4}$'
           AND p.post_type = 'player' AND p.post_status = 'publish' AND p.post_password = ''"
    );
    $grad_year_range = [
        'min' => max(1900, (int) ($row->min_year ?? wp_date('Y'))),
        'max' => min(2100, (int) ($row->max_year ?? (int) wp_date('Y') + 6)),
    ];
    set_transient('spp_dir_grad_years', $grad_year_range, 30 * MINUTE_IN_SECONDS);
}

$ranking_categories = $wpdb->get_results(
    "SELECT id, name FROM {$wpdb->prefix}spp_ranking_categories WHERE is_active = 1 ORDER BY name ASC"
);

global $wp_query;

$directory = SPP_Public::get_instance();
$filters = $wp_query->get('spp_directory_filters');
$archive_url = get_post_type_archive_link('player');
wp_parse_str((string) wp_parse_url($archive_url, PHP_URL_QUERY), $route_args);
$page = max(1, (int) $wp_query->get('paged'));
$extra_filters_active = $filters['spp_grad_year'] !== '' || $filters['spp_location'] !== '' || $filters['spp_height_min'] !== '' || $filters['spp_height_max'] !== '' || $filters['spp_sort'] !== 'recently_added';
?>
<?php if ($amelia_shell): ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks"><div class="amelia-site spp-directory-site">
    <header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block('header'); ?></header>
<?php endif; ?>
<main class="spp-public-wrap spp-archive-wrap">
    <?php if ($directory_hero['image'] && function_exists('amelia_image')): ?>
        <?php amelia_image($directory_hero['image'], 'spp-directory-backdrop', '100vw', true, 'high'); ?>
    <?php elseif (is_readable(get_theme_file_path('assets/images/hero-basketball.webp'))): ?>
        <img class="spp-directory-backdrop" src="<?php echo esc_url(get_theme_file_uri('assets/images/hero-basketball.webp')); ?>" alt="" fetchpriority="high">
    <?php endif; ?>
    <header class="spp-archive-header">
        <p class="spp-directory-eyebrow"><?php echo esc_html($directory_hero['eyebrow']); ?></p>
        <h1><?php echo esc_html($directory_hero['heading']); ?></h1>
        <p><?php echo esc_html($directory_hero['intro']); ?></p>
    </header>

    <div class="spp-directory-layout">
        <!-- Filter Sidebar -->
        <aside class="spp-filter-sidebar">
            <h2><?php esc_html_e('Filter', 'sports-player-platform'); ?></h2>
            <p class="spp-filter-help"><?php esc_html_e('Find players by name, position, sport, and ranking category.', 'sports-player-platform'); ?></p>
            <form id="spp-directory-filters" class="spp-filter-form" action="<?php echo esc_url($archive_url); ?>" method="get">
                <?php foreach ($route_args as $name => $value): ?>
                    <?php if (is_string($value)): ?>
                        <input type="hidden" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>">
                    <?php endif; ?>
                <?php endforeach; ?>
                <div class="spp-filter-group">
                    <label for="spp_dir_search"><?php esc_html_e('Search Name', 'sports-player-platform'); ?></label>
                    <input type="text" id="spp_dir_search" name="spp_search"
                           value="<?php echo esc_attr($filters['spp_search']); ?>"
                           placeholder="<?php esc_attr_e('Player name...', 'sports-player-platform'); ?>">
                </div>

                <div class="spp-filter-group">
                    <label for="spp_dir_sport"><?php esc_html_e('Sport', 'sports-player-platform'); ?></label>
                    <select id="spp_dir_sport" name="spp_sport" class="spp-filter-sport">
                        <option value=""><?php esc_html_e('All Sports', 'sports-player-platform'); ?></option>
                        <?php foreach ($sports as $sport): ?>
                            <option value="<?php echo esc_attr($sport); ?>"
                                <?php selected($sport, $filters['spp_sport']); ?>>
                                <?php echo esc_html($sport); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="spp-filter-group">
                    <label for="spp_dir_position"><?php esc_html_e('Position', 'sports-player-platform'); ?></label>
                    <select id="spp_dir_position" name="spp_position" class="spp-filter-position">
                        <option value=""><?php esc_html_e('All Positions', 'sports-player-platform'); ?></option>
                        <?php foreach ($positions as $pos): ?>
                            <option value="<?php echo esc_attr($pos); ?>"
                                <?php selected($pos, $filters['spp_position']); ?>>
                                <?php echo esc_html($pos); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="spp-filter-group">
                    <label for="spp_dir_ranking"><?php esc_html_e('Ranking', 'sports-player-platform'); ?></label>
                    <select id="spp_dir_ranking" name="spp_ranking" class="spp-filter-ranking">
                        <option value=""><?php esc_html_e('All Rankings', 'sports-player-platform'); ?></option>
                        <?php foreach ($ranking_categories as $cat): ?>
                            <option value="<?php echo esc_attr((string) $cat->id); ?>"
                                <?php selected($filters['spp_ranking'], (string) $cat->id); ?>>
                                <?php echo esc_html($cat->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="spp-btn-primary"><?php esc_html_e('Apply Filters', 'sports-player-platform'); ?></button>
                <details class="spp-directory-extra" <?php echo $extra_filters_active ? 'open' : ''; ?>>
                    <summary><?php esc_html_e('More filters', 'sports-player-platform'); ?></summary>
                    <div class="spp-directory-extra-fields">
                <div class="spp-filter-group">
                    <label for="spp_dir_grad_year"><?php esc_html_e('Graduation Year', 'sports-player-platform'); ?></label>
                    <select id="spp_dir_grad_year" name="spp_grad_year" class="spp-filter-grad-year">
                        <option value=""><?php esc_html_e('All Years', 'sports-player-platform'); ?></option>
                        <?php for ($year = (int) $grad_year_range['min']; $year <= (int) $grad_year_range['max']; $year++): ?>
                            <option value="<?php echo esc_attr($year); ?>" <?php selected($filters['spp_grad_year'], $year); ?>><?php echo esc_html($year); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="spp-filter-group">
                    <label for="spp_dir_location"><?php esc_html_e('Location', 'sports-player-platform'); ?></label>
                    <input type="text" id="spp_dir_location" name="spp_location" value="<?php echo esc_attr($filters['spp_location']); ?>">
                </div>

                <div class="spp-filter-group">
                    <label for="spp_dir_height_min"><?php esc_html_e('Minimum height (cm)', 'sports-player-platform'); ?></label>
                    <input type="number" id="spp_dir_height_min" name="spp_height_min" min="1" max="300" step="any"
                           value="<?php echo esc_attr($filters['spp_height_min']); ?>">
                </div>

                <div class="spp-filter-group">
                    <label for="spp_dir_height_max"><?php esc_html_e('Maximum height (cm)', 'sports-player-platform'); ?></label>
                    <input type="number" id="spp_dir_height_max" name="spp_height_max" min="1" max="300" step="any"
                           value="<?php echo esc_attr($filters['spp_height_max']); ?>">
                </div>

                <div class="spp-filter-group">
                    <label for="spp_dir_sort"><?php esc_html_e('Sort by', 'sports-player-platform'); ?></label>
                    <select id="spp_dir_sort" name="spp_sort" class="spp-filter-sort">
                        <option value="recently_added"
                            <?php selected($filters['spp_sort'], 'recently_added'); ?>>
                            <?php esc_html_e('Recently Added', 'sports-player-platform'); ?>
                        </option>
                        <option value="name"
                            <?php selected($filters['spp_sort'], 'name'); ?>>
                            <?php esc_html_e('Name', 'sports-player-platform'); ?>
                        </option>
                        <option value="grad_year"
                            <?php selected($filters['spp_sort'], 'grad_year'); ?>>
                            <?php esc_html_e('Graduation Year', 'sports-player-platform'); ?>
                        </option>
                    </select>
                </div>

                    </div>
                </details>
                <a href="<?php echo esc_url($archive_url); ?>" id="spp-dir-reset" class="spp-btn-secondary spp-reset-filters">
                    <?php esc_html_e('Reset Filters', 'sports-player-platform'); ?>
                </a>
            </form>
        </aside>

        <!-- Results Area -->
        <section class="spp-directory-results">
            <div class="spp-results-meta">
                <span id="spp-results-count" aria-live="polite">
                    <?php printf(esc_html__('Showing %d players', 'sports-player-platform'), (int) $wp_query->found_posts); ?>
                </span>
            </div>

            <div class="spp-directory-table-scroll" role="region" aria-label="<?php esc_attr_e('Player directory results, scroll horizontally for all columns', 'sports-player-platform'); ?>" tabindex="0">
                <table class="spp-directory-table">
                    <caption class="screen-reader-text"><?php esc_html_e('Player Directory', 'sports-player-platform'); ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?php esc_html_e('No.', 'sports-player-platform'); ?></th>
                            <th scope="col"><?php esc_html_e('Athlete', 'sports-player-platform'); ?></th>
                            <th scope="col"><?php esc_html_e('Position', 'sports-player-platform'); ?></th>
                            <th scope="col"><?php esc_html_e('Class', 'sports-player-platform'); ?></th>
                            <th scope="col"><?php esc_html_e('School', 'sports-player-platform'); ?></th>
                            <th scope="col"><?php esc_html_e('Sport / Location', 'sports-player-platform'); ?></th>
                        </tr>
                    </thead>
                    <tbody id="spp-directory-grid" class="spp-directory-rows">
                        <?php echo $directory->directory_cards($wp_query); ?>
                    </tbody>
                </table>
            </div>
            <p id="spp-directory-feedback" role="status" aria-live="polite"></p>

            <nav id="spp-directory-pagination" class="spp-pagination" data-page="<?php echo esc_attr($page); ?>"
                 aria-label="<?php esc_attr_e('Player directory pages', 'sports-player-platform'); ?>">
                <?php echo wp_kses_post($directory->directory_pagination($wp_query, $filters)); ?>
            </nav>
        </section>
    </div>
</main>
<?php if (function_exists('amelia_render_home_block')): ?>
    <?php echo amelia_render_home_block('game-cta'); ?>
    <?php echo amelia_render_home_block('journey'); ?>
    <?php echo amelia_render_home_block('faq'); ?>
<?php endif; ?>
<?php
if ($amelia_shell) {
    block_footer_area();
    echo '</div></div>';
    wp_footer();
    echo '</body></html>';
} else {
    get_footer();
}
