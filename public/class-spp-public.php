<?php
/**
 * Public class for Sports Player Platform
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SPP_Public')) {

    final class SPP_Public {

        /**
         * Public instance
         *
         * @var SPP_Public|null
         */
        private static $instance = null;

        /**
         * Post type definitions
         */
        const POST_TYPES = SPP_Content_Types::POST_TYPES;

        private const DIRECTORY_FILTERS = [
            'spp_search'     => 'search',
            'spp_sport'      => 'sport',
            'spp_position'   => 'position',
            'spp_grad_year'  => 'grad_year',
            'spp_ranking'    => 'ranking',
            'spp_location'   => 'location',
            'spp_height_min' => 'height_min',
            'spp_height_max' => 'height_max',
            'spp_sort'       => 'orderby',
        ];

        /**
         * Get public instance
         *
         * @return SPP_Public
         */
        public static function get_instance(): self {
            if (null === self::$instance) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        /**
         * Private constructor to prevent direct instantiation
         */
        private function __construct() {
            $this->init_hooks();
        }

        /**
         * Initialize WordPress hooks
         */
        private function init_hooks(): void {
            // Content types are registered by the plugin lifecycle.

            // Register approval/rejection actions
            add_action('admin_post_spp_approve_profile', [$this, 'handle_approve_profile']);
            add_action('admin_post_spp_reject_profile', [$this, 'handle_reject_profile']);
            add_action('wp_ajax_spp_filter_rankings', [$this, 'handle_filter_rankings']);
            add_action('wp_ajax_nopriv_spp_filter_rankings', [$this, 'handle_filter_rankings']);

            add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
            add_shortcode('spp_players', [$this, 'render_players_shortcode']);
            add_shortcode('spp_rankings', [$this, 'render_rankings_shortcode']);
            add_shortcode('spp_teams', [$this, 'render_teams_shortcode']);
            add_shortcode('spp_events', [$this, 'render_events_embed']);
            add_shortcode('spp_articles', function ($atts): string {
                $atts = (array) $atts;
                return $this->render_articles_list(max(1, min(100, (int) ($atts['limit'] ?? 10))));
            });
            add_filter('query_vars', [$this, 'add_query_vars']);
            add_action('pre_get_posts', [$this, 'filter_player_archive']);
            add_action('template_redirect', [$this, 'template_redirect']);
            add_filter('template_include', [$this, 'load_custom_templates']);
            add_action('wp_ajax_spp_filter_players', [$this, 'ajax_filter_players']);
            add_action('wp_ajax_nopriv_spp_filter_players', [$this, 'ajax_filter_players']);
            add_action('wp_ajax_spp_player_edit_link', [$this, 'ajax_player_edit_link']);
            add_action('wp_ajax_nopriv_spp_player_edit_link', [$this, 'ajax_player_edit_link']);

            // Add rewrite rules for custom pages
            add_action('init', [$this, 'add_rewrite_rules']);
        }

        /**
         * Add rewrite rules for custom public pages
         */
        public function add_rewrite_rules(): void {
            add_rewrite_rule(
                '^rankings/?$',
                'index.php?pagename=rankings',
                'top'
            );
        }

        /**
         * Register custom post status
         */
        public function register_post_status(): void {
            SPP_Content_Types::register_statuses();
        }


        /**
         * Enqueue public-facing scripts
         */
        public function enqueue_scripts(): void {
            wp_enqueue_style(
                'spp-public-css',
                SPP_PLUGIN_URL . 'assets/css/public.css',
                [],
                (string) filemtime(SPP_PLUGIN_DIR . 'assets/css/public.css')
            );

            wp_enqueue_script(
                'spp-public-js',
                SPP_PLUGIN_URL . 'assets/js/public.js',
                [],
                (string) filemtime(SPP_PLUGIN_DIR . 'assets/js/public.js'),
                true
            );

            wp_localize_script('spp-public-js', 'SPP_Public', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'rest_url' => rest_url('spp/v1/rankings'),
                'nonce'    => wp_create_nonce('spp_public_nonce'),
                'i18n'     => [
                    'showing_players' => __('Showing %d players', 'sports-player-platform'),
                    'loading_players' => __('Loading players…', 'sports-player-platform'),
                    'filter_error' => __('Could not load players. Please try Apply Filters again.', 'sports-player-platform'),
                ],
            ]);

            if (is_post_type_archive('player')) {
                $directory_dependencies = ['spp-public-css'];
                if (function_exists('amelia_render_home_block')) {
                    wp_enqueue_style('amelia-home', get_theme_file_uri('assets/css/main.css'), [], (string) filemtime(get_theme_file_path('assets/css/main.css')));
                    wp_enqueue_style('amelia-responsive', get_theme_file_uri('assets/css/responsive.css'), ['amelia-home'], wp_get_theme()->get('Version'));
                    wp_enqueue_script('amelia-home', get_theme_file_uri('assets/js/main.js'), [], (string) filemtime(get_theme_file_path('assets/js/main.js')), ['strategy' => 'defer', 'in_footer' => true]);
                    $directory_dependencies[] = 'amelia-responsive';
                }
                wp_enqueue_style('spp-player-directory', SPP_PLUGIN_URL . 'assets/css/player-directory.css', $directory_dependencies, (string) filemtime(SPP_PLUGIN_DIR . 'assets/css/player-directory.css'));
            }

            if (is_singular('player')) {
                $this->enqueue_player_amelia_assets();
            }

            if (is_post_type_archive('team') || is_singular('team')) {
                $this->enqueue_team_amelia_assets();
            }

			if (is_post_type_archive('spp_article') || is_singular(['spp_article', 'post']) || is_category()) {
				$this->enqueue_article_amelia_assets();
			}
        }

        /**
         * Give single player profiles the same design system as the Amelia homepage.
         */
        private function enqueue_player_amelia_assets(): void {
            $theme_version = function_exists('wp_get_theme') ? wp_get_theme()->get('Version') : SPP_VERSION;
            $main_css      = get_theme_file_path('assets/css/main.css');
            $dependencies  = ['spp-public-css'];

            if (is_readable($main_css)) {
                wp_enqueue_style('amelia-home', get_theme_file_uri('assets/css/main.css'), [], $theme_version);
                wp_enqueue_style('amelia-responsive', get_theme_file_uri('assets/css/responsive.css'), ['amelia-home'], $theme_version);

                // Load the profile overrides after the Amelia theme styles.
                $dependencies[] = 'amelia-home';
                $dependencies[] = 'amelia-responsive';

                $main_js = get_theme_file_path('assets/js/main.js');
                if (is_readable($main_js)) {
                    wp_enqueue_script('amelia-home', get_theme_file_uri('assets/js/main.js'), [], $theme_version, ['strategy' => 'defer', 'in_footer' => true]);
                }
            }

            $profile_css = SPP_PLUGIN_DIR . 'assets/css/player-profile.css';
            wp_enqueue_style(
                'spp-player-profile',
                SPP_PLUGIN_URL . 'assets/css/player-profile.css',
                $dependencies,
                is_readable($profile_css) ? (string) filemtime($profile_css) : SPP_VERSION
            );
            wp_enqueue_script('spp-player-profile', SPP_PLUGIN_URL . 'assets/js/player-profile.js', [], (string) filemtime(SPP_PLUGIN_DIR . 'assets/js/player-profile.js'), true);
        }

        /**
         * Give Team archive and detail screens the shared Faast presentation.
         */
        private function enqueue_team_amelia_assets(): void {
            $dependencies = ['spp-public-css'];
            if (function_exists('amelia_render_home_block')) {
                wp_enqueue_style('amelia-home', get_theme_file_uri('assets/css/main.css'), [], (string) filemtime(get_theme_file_path('assets/css/main.css')));
                wp_enqueue_style('amelia-responsive', get_theme_file_uri('assets/css/responsive.css'), ['amelia-home'], wp_get_theme()->get('Version'));
                wp_enqueue_script('amelia-home', get_theme_file_uri('assets/js/main.js'), [], (string) filemtime(get_theme_file_path('assets/js/main.js')), ['strategy' => 'defer', 'in_footer' => true]);
                $dependencies[] = 'amelia-responsive';
            }
            wp_enqueue_style('spp-teams', SPP_PLUGIN_URL . 'assets/css/teams.css', $dependencies, (string) filemtime(SPP_PLUGIN_DIR . 'assets/css/teams.css'));
        }

		/** Load the shared FAAST shell and Article layouts. */
		private function enqueue_article_amelia_assets(): void {
			$dependencies = ['spp-public-css'];
			if (function_exists('amelia_render_home_block')) {
				wp_enqueue_style('amelia-home', get_theme_file_uri('assets/css/main.css'), [], (string) filemtime(get_theme_file_path('assets/css/main.css')));
				wp_enqueue_style('amelia-responsive', get_theme_file_uri('assets/css/responsive.css'), ['amelia-home'], wp_get_theme()->get('Version'));
				wp_enqueue_script('amelia-home', get_theme_file_uri('assets/js/main.js'), [], (string) filemtime(get_theme_file_path('assets/js/main.js')), ['strategy' => 'defer', 'in_footer' => true]);
				$dependencies[] = 'amelia-responsive';
			}
			wp_enqueue_style('spp-articles', SPP_PLUGIN_URL . 'assets/css/articles.css', $dependencies, (string) filemtime(SPP_PLUGIN_DIR . 'assets/css/articles.css'));
		}

        /**
         * Add custom query vars
         *
         * @param array $vars
         * @return array
         */
        public function add_query_vars(array $vars): array {
            return array_merge($vars, ['spp_action', 'spp_id', 'spp_team_sport'], array_keys(self::DIRECTORY_FILTERS));
        }

        /**
         * Handle template redirects
         */
        public function template_redirect(): void {
            global $wp_query;

            // Custom template handling for player profiles
            if (isset($wp_query->query_vars['spp_action']) && $wp_query->query_vars['spp_action'] === 'player_profile') {
                $this->render_player_profile($wp_query->query_vars['spp_id']);
            }
            if (($wp_query->query_vars['spp_action'] ?? '') === 'spp_search_players') {
                $this->spp_search_players();
            }
        }

        /**
         * Handle profile approval
         */
        public function handle_approve_profile(): void {
            $this->handle_profile_review('publish');
        }

        /**
         * Handle profile rejection
         */
        public function handle_reject_profile(): void {
            $this->handle_profile_review('rejected');
        }

        private function handle_profile_review(string $status): void {
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
                header('Allow: POST');
                wp_die(esc_html__('Method not allowed.', 'sports-player-platform'), '', ['response' => 405]);
            }
            check_admin_referer('spp_ajax_nonce', 'nonce');
            $profile_id = (int) filter_var(SPP_Dashboard::request_value('profile_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $result = $this->review_player_profile($profile_id, $status);
            if (is_wp_error($result)) {
                wp_die(esc_html($result->get_error_message()), '', ['response' => $result->get_error_data()]);
            }

            wp_safe_redirect(add_query_arg([
                'spp_status' => $result,
                'profile_id' => $profile_id,
            ], admin_url('admin.php?page=spp-profile-management')), 303);
            exit;
        }

        public function review_player_profile(int $profile_id, string $status): string|WP_Error {
            $result = new WP_Error('spp_profile_busy', __('The profile is being updated. Try again shortly.', 'sports-player-platform'), 409);
            SPP_DB::with_lock(
                'player-profile-' . $profile_id,
                function () use ($profile_id, $status, &$result): bool {
                    clean_post_cache($profile_id);
                    $result = $this->update_review_status($profile_id, $status);
                    return !is_wp_error($result);
                }
            );
            return $result;
        }

        /**
         * Apply a moderation decision while holding the profile update lock.
         *
         * @param int    $profile_id Player post ID.
         * @param string $status     Requested moderation status.
         * @return string|WP_Error Review outcome or error.
         */
        private function update_review_status(int $profile_id, string $status): string|WP_Error {
            if (!in_array($status, ['publish', 'rejected'], true)) {
                return new WP_Error('spp_invalid_status', __('Invalid profile status.', 'sports-player-platform'), 400);
            }

            $post = $profile_id > 0 ? get_post($profile_id) : null;
            if (!$post || $post->post_type !== 'player') {
                return new WP_Error('spp_profile_not_found', __('Player profile not found.', 'sports-player-platform'), 404);
            }

            if (!current_user_can('publish_posts') || !current_user_can('edit_post', $profile_id)) {
                return new WP_Error('spp_review_forbidden', __('You cannot review this profile.', 'sports-player-platform'), 403);
            }

            $staged = get_post_meta($profile_id, '_spp_pending_profile_changes', true);
            $is_staged = $post->post_status === 'publish' && is_array($staged) && $staged;
            if ($post->post_status !== 'spp_pending' && !$is_staged) {
                return new WP_Error('spp_profile_not_pending', __('This profile is no longer pending review.', 'sports-player-platform'), 409);
            }

            if ($is_staged) {
                if ($status === 'publish') {
                    $update = [
                        'ID' => $profile_id,
                        'post_title' => sanitize_text_field((string) ($staged['title'] ?? $post->post_title)),
                        'post_content' => wp_kses_post((string) ($staged['content'] ?? $post->post_content)),
                    ];
                    $updated = wp_update_post(wp_slash($update), true);
                    if (!is_wp_error($updated) && $updated) {
                        $invalid = SPP_Player_Profile::save($profile_id, is_array($staged['fields'] ?? null) ? $staged['fields'] : []);
                        if ($invalid) {
                            $updated = new WP_Error('spp_staged_profile_invalid', __('The staged profile could not be applied.', 'sports-player-platform'), 422);
                        }
                    }
                    $photo_id = (int) ($staged['photo_id'] ?? 0);
                    $remove_photo = !empty($staged['remove_photo']);
                    if (!is_wp_error($updated) && ($photo_id || $remove_photo)) {
                        $thumb_ok = $photo_id ? set_post_thumbnail($profile_id, $photo_id) : delete_post_thumbnail($profile_id);
                        if (!$thumb_ok && (int) get_post_thumbnail_id($profile_id) !== $photo_id) {
                            $updated = new WP_Error('spp_staged_photo_failed', __('The staged profile photo could not be applied.', 'sports-player-platform'), 500);
                        }
                    }
                } else {
                    $updated = $profile_id;
                    foreach ((array) ($staged['uploads'] ?? []) as $attachment_id) {
                        wp_delete_attachment((int) $attachment_id, true);
                    }
                }
                if (!is_wp_error($updated) && $updated) {
                    delete_post_meta($profile_id, '_spp_pending_profile_changes');
                    delete_post_meta($profile_id, '_spp_review_requested');
                }
            } else {
                $updated = wp_update_post(['ID' => $profile_id, 'post_status' => $status], true);
            }
            if (is_wp_error($updated) || !$updated) {
                return is_wp_error($updated) ? $updated : new WP_Error('spp_review_failed', __('Could not update the profile.', 'sports-player-platform'), 500);
            }

            $outcome = $status === 'publish' ? 'approved' : 'rejected';
            do_action('spp_profile_' . $outcome, $profile_id);
            return $outcome;
        }

        /**
         * Render player profile
         *
         * @param int $player_id
         */
        private function render_player_profile(int $player_id): void {
            global $wpdb;

            $table_name = $wpdb->prefix . 'spp_players';
            $player = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $player_id));

            if (!$player) {
                wp_die(__('Player not found', 'sports-player-platform'));
            }

            locate_template(['spp/player-profile.php']);
        }

        /**
         * Create new player profile with pending status
         *
         * @param int $author_id
         * @return WP_Error|void
         */
        public function create_player_profile(int $author_id = null): void {
            $author_id = $author_id ?? get_current_user_id();

            if (!$author_id || !current_user_can('edit_posts')) {
                wp_die(__('Unauthorized', 'sports-player-platform'));
            }

            $post_id = wp_insert_post([
                'post_title' => '',
                'post_type' => 'player',
                'post_status' => 'spp_pending',
                'post_author' => $author_id,
            ]);

            if (!is_wp_error($post_id)) {
                do_action('spp_profile_created', $post_id);
            }
        }

        public function handle_filter_rankings(): void {
            check_ajax_referer('spp_public_nonce', 'nonce');

            $category = isset($_POST['category']) ? absint(wp_unslash($_POST['category'])) : 0;
            $q = isset($_POST['q']) && is_string($_POST['q']) ? sanitize_text_field(wp_unslash($_POST['q'])) : '';
            $sport = isset($_POST['sport']) && is_string($_POST['sport']) ? sanitize_text_field(wp_unslash($_POST['sport'])) : '';
            $sort = isset($_POST['sort']) && is_string($_POST['sort']) ? sanitize_key(wp_unslash($_POST['sort'])) : 'rank';
            $sort = in_array($sort, ['rank', 'name', 'position', 'graduation'], true) ? $sort : 'rank';
            $page = isset($_POST['page']) ? max(1, absint(wp_unslash($_POST['page']))) : 1;
            $per_page = isset($_POST['per_page']) ? SPP_Rankings::normalize_per_page(absint(wp_unslash($_POST['per_page']))) : 25;

            $data = SPP_Rankings::query([
                'category' => $category,
                'q' => $q,
                'sport' => $sport,
                'sort' => $sort,
                'page' => $page,
                'per_page' => $per_page,
            ]);

            wp_send_json_success([
                'html' => $this->render_rankings_results($data, $category),
                'total' => $data['total'],
                'page' => $data['page'],
                'pages' => $data['pages'],
                'per_page' => $data['per_page'],
                'from' => $data['from'],
                'to' => $data['to'],
            ]);
        }

        private function render_rankings_results(array $data, int $category_id): string {
            return SPP_Rankings::render_results_html($data, $category_id);
        }

        /**
         * Render rankings display shortcode
         *
         * @param array $atts Shortcode attributes
         * @return string
         */
        public function render_rankings_shortcode($atts = []): string {
            $atts = shortcode_atts([
                'category' => '',
                'limit' => 50,
                'show_player_link' => true,
            ], $atts, 'spp_rankings');
            $categories = SPP_Rankings::categories();
            $requested_category = $_GET['spp_category'] ?? '';
            $category_id = !empty($atts['category']) ? absint($atts['category']) : (
                is_string($requested_category) ? absint(wp_unslash($requested_category)) : 0
            );
            $category = array_column($categories, null, 'id')[$category_id] ?? null;
            $q = isset($_GET['spp_search']) && is_string($_GET['spp_search']) ? sanitize_text_field(wp_unslash($_GET['spp_search'])) : '';
            $sport = isset($_GET['spp_sport']) && is_string($_GET['spp_sport']) ? sanitize_text_field(wp_unslash($_GET['spp_sport'])) : '';
            $sort = isset($_GET['spp_sort']) && is_string($_GET['spp_sort']) ? sanitize_key(wp_unslash($_GET['spp_sort'])) : 'rank';
            $sort = in_array($sort, ['rank','name','position','graduation'], true) ? $sort : 'rank';
            $page = max(1, isset($_GET['spp_page']) ? absint($_GET['spp_page']) : 1);
            $allowed_per_page = SPP_Rankings::allowed_per_page_values();
            $default_per_page = SPP_Rankings::normalize_per_page(absint($atts['limit']));
            $requested_per_page = isset($_GET['spp_per_page']) ? absint($_GET['spp_per_page']) : $default_per_page;
            $per_page = SPP_Rankings::normalize_per_page($requested_per_page);

            $data = SPP_Rankings::query([
                'category' => $category_id,
                'q' => $q,
                'sport' => $sport,
                'sort' => $sort,
                'page' => $page,
                'per_page' => $per_page,
            ]);

            $output = '<div class="spp-rankings-display">';
            if (empty($categories)) {
                return $output . '<div class="spp-rankings-empty" role="status"><h2>' . esc_html__('No rankings available yet.', 'sports-player-platform') . '</h2><p>' . esc_html__('Ranking categories will appear here once an administrator publishes them.', 'sports-player-platform') . '</p></div></div>';
            }

            $output .= '<form id="spp-rankings-form" class="spp-rankings-toolbar" method="get" role="search" data-spp-rankings-form data-default-per-page="' . esc_attr((string) $default_per_page) . '">';
            $output .= '<div class="spp-rankings-toolbar-field spp-rankings-search-field"><label for="spp_rankings_search">' . esc_html__('Search player', 'sports-player-platform') . '</label><input id="spp_rankings_search" type="search" name="spp_search" value="' . esc_attr($q) . '" placeholder="' . esc_attr__('Player name or school', 'sports-player-platform') . '"></div>';
            $output .= '<div class="spp-rankings-toolbar-field"><label for="spp_ranking_category">' . esc_html__('Category', 'sports-player-platform') . '</label><select id="spp_ranking_category" name="spp_category"><option value="">' . esc_html__('All categories', 'sports-player-platform') . '</option>';
            foreach ($categories as $cat) {
                $output .= '<option value="' . esc_attr($cat['id']) . '"' . selected($category_id, (int) $cat['id'], false) . '>' . esc_html($cat['name']) . '</option>';
            }
            $output .= '</select></div>';
            $output .= '<div class="spp-rankings-toolbar-field"><label for="spp_ranking_sport">' . esc_html__('Sport', 'sports-player-platform') . '</label><select id="spp_ranking_sport" name="spp_sport"><option value="">' . esc_html__('All sports', 'sports-player-platform') . '</option>';
            foreach ($categories as $cat) {
                $output .= '<option value="' . esc_attr($cat['name']) . '"' . selected(strtolower($sport), strtolower((string) $cat['name']), false) . '>' . esc_html($cat['name']) . '</option>';
            }
            $output .= '</select></div>';
            $output .= '<div class="spp-rankings-toolbar-field"><label for="spp_ranking_sort">' . esc_html__('Sort by', 'sports-player-platform') . '</label><select id="spp_ranking_sort" name="spp_sort">';
            foreach ([
                'rank' => __('Ranking', 'sports-player-platform'),
                'name' => __('Player name', 'sports-player-platform'),
                'position' => __('Position', 'sports-player-platform'),
                'graduation' => __('Graduation year', 'sports-player-platform'),
            ] as $sort_key => $sort_label) {
                $output .= '<option value="' . esc_attr($sort_key) . '"' . selected($sort, $sort_key, false) . '>' . esc_html($sort_label) . '</option>';
            }
            $output .= '</select></div>';
            $output .= '<div class="spp-rankings-toolbar-field spp-rankings-page-size"><label for="spp_ranking_per_page">' . esc_html__('Records per page', 'sports-player-platform') . '</label><select id="spp_ranking_per_page" name="spp_per_page">';
            foreach ($allowed_per_page as $page_size) {
                $output .= '<option value="' . esc_attr((string) $page_size) . '"' . selected($per_page, (int) $page_size, false) . '>' . esc_html((string) $page_size) . '</option>';
            }
            $output .= '</select></div>';
            $output .= '<div class="spp-rankings-actions"><button type="submit" class="spp-rankings-apply">' . esc_html__('Apply', 'sports-player-platform') . '</button><button type="button" id="spp-rankings-clear" class="spp-rankings-clear">' . esc_html__('Clear filters', 'sports-player-platform') . '</button></div>';
            $output .= '</form>';
            $output .= '<div id="spp-rankings-loading" class="spp-rankings-loading" role="status" aria-live="polite" hidden>' . esc_html__('Loading rankings…', 'sports-player-platform') . '</div>';
            $output .= '<div id="spp-rankings-results" data-spp-rankings-results>';
            $output .= SPP_Rankings::render_results_html($data, $category_id);
            $output .= '</div></div>';
            return $output;
        }

        /**
         * Render players shortcode
         *
         * @param array $atts
         * @return string
         */
        public function render_players_shortcode($atts = []): string {
            $atts = shortcode_atts([
                'sport' => '',
                'limit' => 10,
                'columns' => 3,
            ], $atts, 'spp_players');

            global $wpdb;

            // Use WordPress posts for players (with rankings from database)
            $args = [
                'post_type' => 'player',
                'post_status' => 'publish',
                'has_password' => false,
                'posts_per_page' => $atts['limit'],
            ];

            if (!empty($atts['sport'])) {
                $args['meta_query'] = [
                    [
                        'key' => 'sport',
                        'value' => $atts['sport'],
                        'compare' => '=',
                    ],
                ];
            }

            $query = new WP_Query($args);
            $output = '';
            $can_save = current_user_can('view_saved_players') || current_user_can('manage_options');

            if ($query->have_posts()) {
                $output = '<div class="spp-players-grid spp-columns-' . intval($atts['columns']) . '">';

                while ($query->have_posts()) {
                    $query->the_post();
                    $player_id = get_the_ID();

                    $height = SPP_Player_Profile::get($player_id, 'height');
                    $position = SPP_Player_Profile::get($player_id, 'playing_position');
                    $sport = get_post_meta($player_id, 'sport', true);

                    $output .= '<div class="spp-player-card">';
                    if (has_post_thumbnail()) {
                        $output .= get_the_post_thumbnail($player_id, 'medium', ['class' => 'spp-player-thumb']);
                    } else {
                        $photo = esc_url(SPP_Player_Profile::get($player_id, 'avatar_url'), ['http', 'https']);
                        if ($photo !== '') {
                            $output .= '<img class="spp-player-thumb" src="' . $photo . '" alt="" loading="lazy" referrerpolicy="no-referrer">';
                        }
                    }
                    $output .= '<h3><a href="' . esc_url(get_permalink($player_id)) . '">' . esc_html(get_the_title()) . '</a></h3>';
                    if (!empty($sport)) {
                        $output .= '<p class="spp-sport">' . esc_html($sport) . '</p>';
                    }
                    if (!empty($position)) {
                        $output .= '<p class="spp-position">' . esc_html($position) . '</p>';
                    }
                    if (!empty($height)) {
                        $output .= '<p class="spp-height">' . esc_html($height) . 'cm</p>';
                    }
                    if ($can_save) {
                        $output .= '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">'
                            . '<input type="hidden" name="action" value="spp_save_player">'
                            . '<input type="hidden" name="player_id" value="' . esc_attr($player_id) . '">'
                            . wp_nonce_field('spp_save_player_' . $player_id, '_wpnonce', false, false)
                            . '<button type="submit" class="button">' . esc_html__('Save to Shortlist', 'sports-player-platform') . '</button></form>';
                    }
                    $output .= '</div>';
                }

                $output .= '</div>';
                wp_reset_postdata();
            } else {
                $output = '<p>' . esc_html__('No players found.', 'sports-player-platform') . '</p>';
            }

            return $output;
        }

        /**
         * Render teams shortcode
         *
         * @param array $atts
         * @return string
         */
        public function render_teams_shortcode($atts = []): string {
            $atts = shortcode_atts([
                'sport' => '',
                'limit' => 10,
            ], $atts, 'spp_teams');

            global $wpdb;

            $table_name = $wpdb->prefix . 'spp_teams';
            $sport_filter = sanitize_text_field($atts['sport']);
            $limit = max(1, min(200, (int) $atts['limit']));

            if ($sport_filter !== '') {
                $teams = $wpdb->get_results($wpdb->prepare(
                    "SELECT * FROM {$table_name} WHERE sport = %s ORDER BY team_name ASC LIMIT %d",
                    $sport_filter,
                    $limit
                ));
            } else {
                $teams = $wpdb->get_results($wpdb->prepare(
                    "SELECT * FROM {$table_name} ORDER BY team_name ASC LIMIT %d",
                    $limit
                ));
            }

            if (empty($teams)) {
                return '<p>' . esc_html__('No teams found.', 'sports-player-platform') . '</p>';
            }

            $output = '<div class="spp-teams-list">';

            foreach ($teams as $team) {
                $capacity = get_post_meta($team->id, 'team_capacity', true);
                $founded = get_post_meta($team->id, 'team_founded', true);
                $league = get_post_meta($team->id, 'team_league', true);

                $output .= '<div class="spp-team-card">';
                if (!empty($team->logo_url)) {
                    $output .= '<img src="' . esc_url($team->logo_url) . '" alt="' . esc_attr($team->team_name) . '">';
                }
                $output .= '<h3>' . esc_html($team->team_name) . '</h3>';
                if (!empty($team->location)) {
                    $output .= '<p class="spp-location">' . esc_html($team->location) . '</p>';
                }
                $output .= '<p class="spp-meta">';
                if (!empty($league)) {
                    $output .= '<span>League: ' . esc_html($league) . '</span>';
                }
                if (!empty($founded)) {
                    $output .= '<span> Founded: ' . esc_html($founded) . '</span>';
                }
                $output .= '</p>';
                $output .= '</div>';
            }

            $output .= '</div>';

            return $output;
        }

        /**
         * Render events embed shortcode
         *
         * @return string
         */
        public function render_events_embed(): string {
            $settings = get_option('spp_settings', []);
            $provider_url = $settings['spp_events_provider_url'] ?? get_option('spp_events_provider_url', '');

            if (empty($provider_url)) {
                return '<p>' . __('Events integration not configured. Please contact administrator.', 'sports-player-platform') . '</p>';
            }

            $embed_code = sprintf(
                '<iframe src="%s" width="100%%" height="600" frameborder="0" scrolling="auto"></iframe>',
                esc_url($provider_url)
            );

            return $embed_code;
        }

        /**
         * Render articles list shortcode
         *
         * @param int $limit
         * @return string
         */
        public function render_articles_list(int $limit = 10): string {
            $query = new WP_Query([
                'post_type'      => 'spp_article',
                'posts_per_page' => $limit,
                'post_status'    => 'publish',
                'has_password'   => false,
                'no_found_rows'  => true,
            ]);

            if (!$query->have_posts()) {
                return '<p>' . esc_html__('No articles found.', 'sports-player-platform') . '</p>';
            }

            ob_start();
            ?>
            <div class="spp-articles-list">
                <h2><?php esc_html_e('Latest Articles', 'sports-player-platform'); ?></h2>
                <?php while ($query->have_posts()): $query->the_post(); ?>
                    <article class="spp-article">
                        <h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
                        <div class="spp-article-content">
                            <?php the_excerpt(); ?>
                        </div>
                        <div class="spp-article-meta">
                            <span><?php echo esc_html(get_the_date(get_option('date_format'))); ?></span>
                        </div>
                    </article>
                <?php endwhile; ?>
                <?php wp_reset_postdata(); ?>
            </div>
            <?php
            return ob_get_clean();
        }

        /**
         * AJAX search and filter players
         *
         * @return void
         */
        public function spp_search_players(): void {
            check_ajax_referer('spp_public_nonce', 'nonce');

            if (!current_user_can('read')) {
                wp_send_json_error(['error' => esc_html__('Unauthorized', 'sports-player-platform')], 403);
            }

            // Build WP_Query arguments
            $args = [
                'post_type'              => 'player',
                'post_status'            => 'publish',
                'has_password'           => false,
                'posts_per_page'         => 100,
                'no_found_rows'          => true,
                'update_post_term_cache' => false,
            ];

            $meta_query = [];

            // Playing position filter
            if (!empty($_POST['playing_position'])) {
                $meta_query[] = [
                    'key'     => 'playing_position',
                    'value'   => sanitize_text_field(wp_unslash($_POST['playing_position'])),
                    'compare' => '=',
                ];
            }

            // Graduation year filter
            if (!empty($_POST['graduation_year'])) {
                $year = absint($_POST['graduation_year']);
                if ($year > 0) {
                    $meta_query[] = [
                        'key'     => 'graduation_year',
                        'value'   => $year,
                        'compare' => '=',
                        'type'    => 'NUMERIC',
                    ];
                }
            }

            // Ranking filter
            if (!empty($_POST['ranking'])) {
                $ranking = absint($_POST['ranking']);
                if ($ranking > 0) {
                    $meta_query[] = [
                        'key'     => 'spp_ranking',
                        'value'   => $ranking,
                        'compare' => '=',
                        'type'    => 'NUMERIC',
                    ];
                }
            }

            if (!empty($meta_query)) {
                $args['meta_query'] = array_merge(['relation' => 'AND'], $meta_query);
            }

            $query = new WP_Query($args);
            $output = '';

            if ($query->have_posts()) {
                $output = '<div class="spp-players-grid spp-columns-3">';

                while ($query->have_posts()) {
                    $query->the_post();
                    $player_id = get_the_ID();

                    $height = SPP_Player_Profile::get($player_id, 'height');
                    $position = SPP_Player_Profile::get($player_id, 'playing_position');
                    $grad_year = get_post_meta($player_id, 'graduation_year', true);
                    $sport = get_post_meta($player_id, 'sport', true);

                    $output .= '<div class="spp-player-card">';
                    if (has_post_thumbnail()) {
                        $output .= get_the_post_thumbnail(null, 'medium', [], ['class' => 'spp-player-thumb']);
                    }
                    $output .= '<h3>' . esc_html(get_the_title()) . '</h3>';
                    if (!empty($sport)) {
                        $output .= '<p><strong>' . esc_html__('Sport:', 'sports-player-platform') . '</strong> ' . esc_html($sport) . '</p>';
                    }
                    if (!empty($position)) {
                        $output .= '<p><strong>' . esc_html__('Position:', 'sports-player-platform') . '</strong> ' . esc_html($position) . '</p>';
                    }
                    if (!empty($grad_year)) {
                        $output .= '<p><strong>' . esc_html__('Graduation Year:', 'sports-player-platform') . '</strong> ' . esc_html($grad_year) . '</p>';
                    }
                    if (!empty($height)) {
                        $output .= '<p><strong>' . esc_html__('Height:', 'sports-player-platform') . '</strong> ' . esc_html($height) . 'cm</p>';
                    }
                    $output .= '</div>';
                }

                $output .= '</div>';
            } else {
                $output = '<p>' . esc_html__('No players match your criteria.', 'sports-player-platform') . '</p>';
            }

            wp_reset_postdata();
            wp_send_json_success(['html' => $output]);
        }

        /**
         * Save player profile metadata
         *
         * @param int $player_id
         * @param array $meta
         * @return bool|WP_Error
         */
        public function save_player_meta(int $player_id, array $meta): bool|WP_Error {
            check_ajax_referer('spp_ajax_nonce', 'nonce');

            if (get_post_type($player_id) !== 'player' || !current_user_can('edit_post', $player_id)) {
                return new WP_Error('unauthorized', __('Unauthorized', 'sports-player-platform'));
            }

            $invalid = SPP_Player_Profile::save($player_id, $meta);
            if ($invalid) {
                return new WP_Error('spp_invalid_player_fields', __('Some player details were invalid.', 'sports-player-platform'), $invalid);
            }

            return true;
        }

        /**
         * Load plugin templates for player/team singles and archives when theme doesn't override.
         */
        public function load_custom_templates(string $template): string {
            if (is_singular(['player', 'team']) && post_password_required(get_queried_object_id())) {
                return SPP_PLUGIN_DIR . 'templates/profile-password.php';
            }
            if (is_singular('player')) {
                $custom = SPP_PLUGIN_DIR . 'templates/player/single-player.php';
                return file_exists($custom) ? $custom : $template;
            }
            if (is_post_type_archive('player')) {
                $custom = SPP_PLUGIN_DIR . 'templates/player/archive-player.php';
                return file_exists($custom) ? $custom : $template;
            }
            if (is_singular('team')) {
                $custom = SPP_PLUGIN_DIR . 'templates/team/single-team.php';
                return file_exists($custom) ? $custom : $template;
            }
            if (is_post_type_archive('team')) {
                $custom = SPP_PLUGIN_DIR . 'templates/team/archive-team.php';
                return file_exists($custom) ? $custom : $template;
            }
			if (is_singular(['spp_article', 'post'])) {
				$custom = SPP_PLUGIN_DIR . 'templates/article/single-article.php';
				return file_exists($custom) ? $custom : $template;
			}
			if (is_category()) {
				$custom = SPP_PLUGIN_DIR . 'templates/article/archive-category.php';
				return file_exists($custom) ? $custom : $template;
			}
			if (is_post_type_archive('spp_article')) {
				$custom = SPP_PLUGIN_DIR . 'templates/article/archive-article.php';
				return file_exists($custom) ? $custom : $template;
			}

            // Handle custom page template for rankings
            if (is_page('rankings') || (is_page() && strpos($_SERVER['REQUEST_URI'] ?? '', '/rankings/') !== false)) {
                $custom = SPP_PLUGIN_DIR . 'spp/rankings.php';
                return file_exists($custom) ? $custom : $template;
            }

            // Also check for rankings CPT archive
            if (is_post_type_archive('spp_ranking') || (is_page() && basename(get_permalink()) === 'rankings')) {
                $custom = SPP_PLUGIN_DIR . 'spp/rankings.php';
                return file_exists($custom) ? $custom : $template;
            }

            return $template;
        }

        /**
         * Track a player profile view in spp_player_views.
         */
        public function track_player_view(int $player_id): void {
            global $wpdb;

            if (!SPP_Recruiting::can_add_player($player_id)) {
                return;
            }
            $viewer_id = get_current_user_id();
            if ($viewer_id && $viewer_id === SPP_Player_Profile::owner_id(get_post($player_id))) {
                return;
            }

            $ip = sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'] ?? ''));
            $transient_key = 'spp_view_' . $player_id . '_' . md5($viewer_id . '|' . $ip . '|' . wp_date('Ym'));
            if (get_transient($transient_key)) {
                return;
            }

            if ($viewer_id && 'spp_coach' === spp_get_current_user_role()) {
                SPP_Recruiting::get_instance()->track_profile_view($viewer_id, $player_id);
            }

            $saved = $wpdb->insert($wpdb->prefix . 'spp_player_views', [
                'player_id'   => $player_id,
                'viewer_id'   => $viewer_id ?: null,
                'viewer_role' => spp_get_current_user_role() ?? 'guest',
                'ip_address'  => $ip,
            ]);
            if ($saved) {
                set_transient($transient_key, 1, HOUR_IN_SECONDS);
            }
        }

        /**
         * Normalize archive and AJAX filters, including the previous field names.
         *
         * @param array $input Request parameters.
         * @return array<string, string> Directory filter values.
         */
        private function get_filter_params(array $input): array {
            $filters = [];
            foreach (self::DIRECTORY_FILTERS as $key => $legacy_key) {
                $value = $input[$key] ?? $input[$legacy_key] ?? '';
                $filters[$key] = is_string($value) ? sanitize_text_field(wp_unslash($value)) : '';
                if ($key === 'spp_ranking' && $value !== '' && !ctype_digit($filters[$key])) {
                    $filters[$key] = '0';
                }
            }

            if (!in_array($filters['spp_sort'], ['name', 'grad_year'], true)) {
                $filters['spp_sort'] = 'recently_added';
            }
            if (!preg_match('/^\d{4}$/D', $filters['spp_grad_year'])) {
                $filters['spp_grad_year'] = '';
            }
            foreach (['spp_height_min', 'spp_height_max'] as $key) {
                $height = str_replace(',', '.', $filters[$key]);
                $filters[$key] = is_numeric($height) && (float) $height >= 1 && (float) $height <= 300
                    ? (string) (float) $height
                    : '';
            }

            return $filters;
        }

        /**
         * Apply the directory filters to the main WordPress archive query.
         */
        public function filter_player_archive(WP_Query $query): void {
            if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive('player') || $query->is_feed()) {
                return;
            }

            $filters = $this->get_filter_params($_GET);
            $query->set('spp_directory_filters', $filters);
            foreach ($this->get_players_query_args($filters, (int) $query->get('paged')) as $key => $value) {
                $query->set($key, $value);
            }
        }

        /**
         * Query the current player field or its legacy equivalent if it has not been migrated.
         */
        private function directory_profile_meta(string $key, string $legacy_key, array $comparison): array {
            return [
                'relation' => 'OR',
                ['key' => $key] + $comparison,
                [
                    'relation' => 'AND',
                    ['key' => $key, 'compare' => 'NOT EXISTS'],
                    ['key' => $legacy_key] + $comparison,
                ],
            ];
        }

        /**
         * Build the public player query for the archive and AJAX.
         */
        private function get_players_query_args(array $filters, int $page): array {
            $args = [
                'post_type'              => 'player',
                'post_status'            => 'publish',
                'has_password'           => false,
                'ignore_sticky_posts'     => true,
                'posts_per_page'         => 12,
                'paged'                  => max(1, $page),
                'update_post_term_cache' => false,
            ];

            if ($filters['spp_search'] !== '') {
                $args['s'] = $filters['spp_search'];
            }

            $meta_query = [];
            if ($filters['spp_sport'] !== '') {
                $meta_query[] = ['key' => 'sport', 'value' => $filters['spp_sport']];
            }
            if ($filters['spp_position'] !== '') {
                $meta_query[] = $this->directory_profile_meta(
                    'playing_position',
                    'player_position',
                    ['value' => $filters['spp_position']]
                );
            }
            if ($filters['spp_location'] !== '') {
                $meta_query[] = ['key' => 'location', 'value' => $filters['spp_location'], 'compare' => 'LIKE'];
            }
            if ($filters['spp_grad_year'] !== '') {
                $meta_query[] = ['key' => 'graduation_year', 'value' => $filters['spp_grad_year']];
            }

            $min = $filters['spp_height_min'];
            $max = $filters['spp_height_max'];
            if ($min !== '' || $max !== '') {
                if ($min !== '' && $max !== '') {
                    $height = ['value' => [$min, $max], 'compare' => 'BETWEEN'];
                } elseif ($min !== '') {
                    $height = ['value' => $min, 'compare' => '>='];
                } else {
                    $height = ['value' => $max, 'compare' => '<='];
                }
                $meta_query[] = $this->directory_profile_meta('height', 'player_height', $height + ['type' => 'DECIMAL(10,4)']);
            }

            if ($filters['spp_ranking'] !== '') {
                global $wpdb;
                $ranked_ids = $wpdb->get_col($wpdb->prepare(
                    "SELECT DISTINCT r.player_id
                     FROM {$wpdb->prefix}spp_rankings r
                     INNER JOIN {$wpdb->prefix}spp_ranking_categories c ON c.id = r.ranking_category_id
                     WHERE c.id = %d AND c.is_active = 1",
                    (int) $filters['spp_ranking']
                ));
                $args['post__in'] = $ranked_ids ?: [0];
            }

            switch ($filters['spp_sort']) {
                case 'name':
                    $args['orderby'] = ['title' => 'ASC', 'ID' => 'ASC'];
                    break;
                case 'grad_year':
                    $meta_query[] = [
                        'relation' => 'OR',
                        'directory_grad_year' => ['key' => 'graduation_year', 'compare' => 'EXISTS', 'type' => 'UNSIGNED'],
                        ['key' => 'graduation_year', 'compare' => 'NOT EXISTS'],
                    ];
                    $args['orderby'] = ['directory_grad_year' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC'];
                    break;
                default:
                    $args['orderby'] = ['date' => 'DESC', 'ID' => 'DESC'];
                    break;
            }

            if ($meta_query) {
                $args['meta_query'] = $meta_query;
            }

            return $args;
        }

        /**
         * Render the same player cards for initial and paginated requests.
         */
        public function directory_cards(WP_Query $query): string {
            if (!$query->posts) {
                return '<tr><td colspan="6" class="spp-directory-empty">' . esc_html__('No players match your filters. Try another name or reset the filters.', 'sports-player-platform') . '</td></tr>';
            }

            ob_start();
            foreach ($query->posts as $index => $player) {
                $player_id = $player->ID;
                $row_number = (($query->get('paged') ?: 1) - 1) * (int) $query->get('posts_per_page') + $index + 1;
                include SPP_PLUGIN_DIR . 'templates/player/player-directory-row.php';
            }
            return (string) ob_get_clean();
        }

        /**
         * Render directory links with the selected filters and archive route.
         */
        public function directory_pagination(WP_Query $query, array $filters): string {
            $archive_url = get_post_type_archive_link('player');
            if ($filters['spp_sort'] === 'recently_added') {
                unset($filters['spp_sort']);
            }
            $url_filters = array_filter($filters, static fn ($value) => $value !== '');

            return (string) paginate_links([
                'base'     => $archive_url . '%_%',
                'format'   => (str_contains($archive_url, '?') ? '&' : '?') . 'paged=%#%',
                'total'    => (int) $query->max_num_pages,
                'current'  => max(1, (int) $query->get('paged')),
                'add_args' => urlencode_deep($url_filters),
            ]);
        }

        /**
         * Return filtered directory results to guests and signed-in visitors.
         */
        public function ajax_filter_players(): void {
            check_ajax_referer('spp_public_nonce', 'nonce');

            $filters = $this->get_filter_params($_POST);
            $query = new WP_Query($this->get_players_query_args($filters, absint($_POST['paged'] ?? 1)));

            wp_send_json_success([
                'html'       => $this->directory_cards($query),
                'pagination' => $this->directory_pagination($query, $filters),
                'found'      => (int) $query->found_posts,
                'pages'      => (int) $query->max_num_pages,
                'paged'      => (int) $query->get('paged'),
            ]);
        }

        /**
         * Return an authenticated player's edit link (cache-safe frontend helper).
         */
        public function ajax_player_edit_link(): void {
            $player_id = absint($_REQUEST['player_id'] ?? 0);
            if ($player_id < 1 || get_post_type($player_id) !== 'player') {
                wp_send_json_error(['message' => __('Player not found.', 'sports-player-platform')], 404);
            }

            $edit_url = get_edit_post_link($player_id, 'raw');
            if (!$edit_url && is_user_logged_in()) {
                $edit_url = admin_url('post.php?post=' . $player_id . '&action=edit');
            }

            $can_edit = is_user_logged_in() && (bool) $edit_url;

            wp_send_json_success([
                'can_edit' => (bool) $can_edit,
                'edit_url' => $can_edit ? esc_url_raw($edit_url) : '',
                'label' => __('Edit Player', 'sports-player-platform'),
                'tools_label' => __('Administrator tools', 'sports-player-platform'),
            ]);
        }
    }
}
