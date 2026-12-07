<?php
/**
 * Frontend Display and SEO Class
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SPP_Frontend')) {

    final class SPP_Frontend {

        private static $instance = null;

        public static function get_instance(): self {
            if (null === self::$instance) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        private function __construct() {
            $this->init_hooks();
        }

        private function init_hooks(): void {
            add_filter('query_vars', [$this, 'register_query_vars'], 1);
            add_action('wp_head', [$this, 'add_seo_metadata'], 5);
            add_filter('document_title_parts', [$this, 'filter_document_title']);
            add_filter('wp_robots', [$this, 'filter_profile_robots']);
            add_filter('wp_sitemaps_post_types', [$this, 'filter_sitemap_post_types']);
            add_filter('wp_sitemaps_posts_query_args', [$this, 'filter_sitemap_query_args'], 10, 2);
            add_action('template_redirect', [$this, 'handle_events_embed']);
            add_action('parse_request', [$this, 'parse_player_request'], 1);
            add_action('pre_get_posts', [$this, 'maybe_handle_player_query'], 10, 1);
            add_shortcode('spp_contact_form', [$this, 'render_contact_form']);
            add_filter('template_include', [$this, 'contact_page_template'], 25);
            add_action('wp_enqueue_scripts', [$this, 'enqueue_contact_assets'], 12);
            $this->create_articles_post_type();
        }

        public function register_query_vars(array $vars): array {
            $vars[] = 'player';
            $vars[] = 'team';
            return $vars;
        }

        public function parse_player_request($wp): void {
            if (!isset($wp->query_vars['player'])) {
                return;
            }

            $player_slug = $wp->query_vars['player'];
            $player_post = get_page_by_path($player_slug, OBJECT, 'player');

            if ($player_post && $player_post instanceof WP_Post) {
                $wp->query_vars['name'] = $player_slug;
                $wp->query_vars['post_type'] = 'player';
                unset($wp->query_vars['player']);
                $wp->query_vars['p'] = $player_post->ID;
                $wp->is_single = true;
                $wp->is_page = false;
                $wp->is_archive = false;
                $wp->is_404 = false;
                $wp->requested_query_id = $player_post->ID;
            }
        }

        /**
         * Restrict platform archives to published, unprotected posts.
         */
        public function maybe_handle_player_query(WP_Query $query): void {
            if (is_admin() || !$query->is_main_query()) {
                return;
            }

            if ($query->is_post_type_archive(['player', 'team', 'spp_article'])) {
                $query->set('post_status', 'publish');
                $query->set('has_password', false);
            }

            if ($query->is_post_type_archive('spp_article') && !$query->is_feed()) {
                $query->set('posts_per_page', 9);
                $query->set('orderby', ['date' => 'DESC', 'ID' => 'DESC']);
            }

            if ($query->is_category() && !$query->is_feed()) {
                $query->set('posts_per_page', 8);
                $query->set('post_status', 'publish');
                $query->set('has_password', false);
                $query->set('orderby', ['date' => 'DESC', 'ID' => 'DESC']);
            }

            if ($query->is_post_type_archive('team')) {
                $query->set('posts_per_page', 12);
                $query->set('orderby', ['title' => 'ASC', 'ID' => 'ASC']);
                $raw_sport = $_GET['spp_team_sport'] ?? $_GET['sport'] ?? '';
                $sport = is_string($raw_sport) ? sanitize_text_field(wp_unslash($raw_sport)) : '';
                $query->set('spp_team_sport', $sport);
                if ($sport !== '') {
                    $meta_query = [ ['key' => 'sport', 'value' => $sport, 'compare' => '='] ];
                    $existing = $query->get('meta_query');
                    if (is_array($existing) && $existing) {
                        $meta_query[] = $existing;
                    }
                    $query->set('meta_query', $meta_query);
                }
            }
        }

        /**
         * Customize document <title> parts for player and team pages.
         *
         * @param array<string, string> $title Title parts.
         * @return array<string, string>
         */
        public function filter_document_title(array $title): array {
            $post = get_queried_object();
            if ($post instanceof WP_Post && $post->post_password !== '' && is_singular(['player', 'team'])) {
                return $title;
            }
            if (is_singular('player')) {
                $post_id  = get_queried_object_id();
                $sport    = (string) spp_get_player_meta($post_id, 'sport', '');
                $position = (string) spp_get_player_meta($post_id, 'playing_position', '');
                $suffix   = trim($sport . ' ' . $position);
                if ($suffix !== '') {
                    $title['title'] = get_the_title($post_id) . ' - ' . $suffix;
                }
            } elseif (is_singular('team')) {
                $post_id = get_queried_object_id();
                $sport   = (string) get_post_meta($post_id, 'sport', true);
                if ($sport !== '') {
                    $title['title'] = get_the_title($post_id) . ' - ' . $sport . ' ' . __('Team', 'sports-player-platform');
                }
            } elseif (is_post_type_archive('player')) {
                $title['title'] = __('Player Directory', 'sports-player-platform');
            } elseif (is_post_type_archive('team')) {
                $title['title'] = __('Teams Directory', 'sports-player-platform');
            }

            return $title;
        }

        /** Keep password-protected player and team profiles out of search indexes. */
        public function filter_profile_robots(array $robots): array {
            $post = get_queried_object();
            if ($post instanceof WP_Post && $post->post_password !== '' && is_singular(['player', 'team'])) {
                $robots['noindex'] = true;
            }
            return $robots;
        }

        /**
         * Output meta description, OpenGraph, Twitter Card, canonicals, and JSON-LD schema.
         */
        public function add_seo_metadata(): void {
            $site_name = get_bloginfo('name') ?: __('Sports Player Platform', 'sports-player-platform');

            if (is_post_type_archive(['player', 'team'])) {
                global $wp_query;
                $is_player   = is_post_type_archive('player');
                $paged       = max(1, (int) get_query_var('paged'));
                $max_pages   = $wp_query instanceof WP_Query ? max(1, (int) $wp_query->max_num_pages) : 1;
                $canonical   = get_pagenum_link($paged);
                $og_title    = ($is_player ? __('Player Directory', 'sports-player-platform') : __('Teams Directory', 'sports-player-platform')) . ' - ' . $site_name;
                $description = $is_player
                    ? __('Browse verified athlete profiles, stats, highlights, and recruiting information.', 'sports-player-platform')
                    : __('Explore sports teams, rosters, and club profiles.', 'sports-player-platform');

                echo '<link rel="canonical" href="' . esc_url($canonical) . '">' . "\n";
                if ($paged > 1) {
                    echo '<link rel="prev" href="' . esc_url(get_pagenum_link($paged - 1)) . '">' . "\n";
                }
                if ($paged < $max_pages) {
                    echo '<link rel="next" href="' . esc_url(get_pagenum_link($paged + 1)) . '">' . "\n";
                }
                $this->output_social_meta('website', $og_title, $description, $canonical, '');
                return;
            }

            if (!is_singular(['player', 'team'])) {
                return;
            }

            $post = get_queried_object();
            if (!$post instanceof WP_Post || $post->post_status !== 'publish' || $post->post_password !== '') {
                return;
            }

            $url   = (string) get_permalink($post->ID);
            $image = (string) get_the_post_thumbnail_url($post->ID, 'large');

            if ($post->post_type === 'player') {
                $position  = (string) spp_get_player_meta($post->ID, 'playing_position', '');
                $sport     = (string) spp_get_player_meta($post->ID, 'sport', '');
                $grad_year = (string) spp_get_player_meta($post->ID, 'graduation_year', '');
                $school    = (string) spp_get_player_meta($post->ID, 'school', '');
                $club      = (string) spp_get_player_meta($post->ID, 'club', '');

                $title = trim($post->post_title . ($sport !== '' ? ' - ' . $sport . ' Player' : '')) . ' - ' . $site_name;
                $description = $position !== ''
                    ? sprintf(__('Profile of %s, %s in %s%s.', 'sports-player-platform'), $post->post_title, $position, $sport ?: __('sports', 'sports-player-platform'), $grad_year !== '' ? ' (Class of ' . $grad_year . ')' : '')
                    : sprintf(__('Official athlete profile of %s.', 'sports-player-platform'), $post->post_title);

                $this->output_social_meta('profile', $title, $description, $url, $image);

                $schema = array_filter([
                    '@context'    => 'https://schema.org',
                    '@type'       => 'Person',
                    'name'        => $post->post_title,
                    'url'         => $url,
                    'description' => $description,
                    'image'       => $image ?: null,
                    'jobTitle'    => $position ?: null,
                    'knowsAbout'  => $sport ?: null,
                    'alumniOf'    => $school ? ['@type' => 'EducationalOrganization', 'name' => $school] : null,
                    'memberOf'    => $club ? ['@type' => 'SportsTeam', 'name' => $club] : null,
                ]);

                echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
                return;
            }

            // Team singular SEO + SportsTeam JSON-LD.
            $sport       = (string) get_post_meta($post->ID, 'sport', true);
            $location    = (string) get_post_meta($post->ID, 'location', true);
            $title       = $post->post_title . ($sport !== '' ? ' - ' . $sport . ' Team' : '') . ' - ' . $site_name;
            $description = sprintf(
                __('Official team profile and roster for %s%s.', 'sports-player-platform'),
                $post->post_title,
                $sport !== '' ? ' (' . $sport . ')' : ''
            );

            $this->output_social_meta('website', $title, $description, $url, $image);

            $schema = array_filter([
                '@context'    => 'https://schema.org',
                '@type'       => 'SportsTeam',
                'name'        => $post->post_title,
                'url'         => $url,
                'description' => $description,
                'sport'       => $sport ?: null,
                'logo'        => $image ?: null,
                'location'    => $location ? ['@type' => 'Place', 'name' => $location] : null,
            ]);

            echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
        }

        /**
         * Output standard meta description, OpenGraph, and Twitter Card tags.
         */
        private function output_social_meta(string $og_type, string $title, string $description, string $url, string $image): void {
            $site_name = get_bloginfo('name') ?: __('Sports Player Platform', 'sports-player-platform');

            echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
            echo '<meta property="og:type" content="' . esc_attr($og_type) . '">' . "\n";
            echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
            echo '<meta property="og:description" content="' . esc_attr($description) . '">' . "\n";
            echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
            echo '<meta property="og:site_name" content="' . esc_attr($site_name) . '">' . "\n";
            if ($image !== '') {
                echo '<meta property="og:image" content="' . esc_url($image) . '">' . "\n";
                echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
                echo '<meta name="twitter:image" content="' . esc_url($image) . '">' . "\n";
            } else {
                echo '<meta name="twitter:card" content="summary">' . "\n";
            }
            echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
            echo '<meta name="twitter:description" content="' . esc_attr($description) . '">' . "\n";
        }

        /**
         * Ensure player, team, and article post types are included in WordPress core XML sitemaps.
         *
         * @param array<string, WP_Post_Type> $post_types Registered public post types.
         * @return array<string, WP_Post_Type>
         */
        public function filter_sitemap_post_types(array $post_types): array {
            foreach (['player', 'team', 'spp_article'] as $cpt) {
                $obj = get_post_type_object($cpt);
                if ($obj && $obj->public) {
                    $post_types[$cpt] = $obj;
                }
            }
            return $post_types;
        }

        /**
         * Restrict player sitemap entries strictly to published profiles.
         *
         * @param array<string, mixed> $args      WP_Query arguments.
         * @param string               $post_type Post type slug.
         * @return array<string, mixed>
         */
        public function filter_sitemap_query_args(array $args, string $post_type): array {
            if (in_array($post_type, ['player', 'team'], true)) {
                $args['post_status'] = ['publish'];
                $args['has_password'] = false;
            }
            return $args;
        }

        public function handle_events_embed(): void {
            if (is_home() || is_front_page()) {
                // The events page will use shortcode
            }
        }

        public function create_articles_post_type(): void {
            register_post_type('spp_article', [
                'labels' => [
                    'name' => __('Blog Posts', 'sports-player-platform'),
                    'singular_name' => __('Article', 'sports-player-platform'),
                    'menu_name' => __('Blog Posts', 'sports-player-platform'),
                    'all_items' => __('All Blog Posts', 'sports-player-platform'),
                    'add_new' => __('Add New', 'sports-player-platform'),
                    'add_new_item' => __('Add New Blog Post', 'sports-player-platform'),
                    'edit_item' => __('Edit Blog Post', 'sports-player-platform'),
                    'view_item' => __('View Blog Post', 'sports-player-platform'),
                    'search_items' => __('Search Blog Posts', 'sports-player-platform'),
                ],
                'public' => true,
                'show_ui' => false,
                'show_in_menu' => false,
                'supports' => ['title', 'editor', 'excerpt', 'thumbnail'],
                'has_archive' => true,
                'rewrite' => ['slug' => 'articles'],
				'show_in_rest' => true,
				'menu_icon' => 'dashicons-welcome-write-blog',
            ]);
        }

        private function has_contact_shortcode(): bool {
            $post = get_queried_object();
            return $post instanceof WP_Post && has_shortcode((string) $post->post_content, 'spp_contact_form');
        }

        private function is_contact_page(): bool {
            $page = get_page_by_path('contact');
            return is_page() && $page instanceof WP_Post && $page->ID === get_queried_object_id() && $this->has_contact_shortcode() && !post_password_required($page);
        }

        private function is_about_page(): bool {
            $page = get_page_by_path('about');
            return is_page() && $page instanceof WP_Post && $page->ID === get_queried_object_id() && !post_password_required($page);
        }

        private function is_dashboard_page(): bool {
            $post = get_queried_object();
            if (!is_page() || !$post instanceof WP_Post) {
                return false;
            }
            $path = (string) get_page_uri($post);
            return $path === 'dashboard' || str_starts_with($path, 'dashboard/');
        }

        private function is_info_page(): bool {
            $post = get_queried_object();
            return is_page() && $post instanceof WP_Post
                && in_array($post->post_name, ['blog', 'disclaimer', 'privacy-policy', 'terms-conditions'], true)
                && !post_password_required($post);
        }

        public function contact_page_template(string $template): string {
            if ($this->is_dashboard_page()) {
                return SPP_PLUGIN_DIR . 'templates/dashboard/page-dashboard.php';
            }
            if ($this->is_info_page()) {
                return SPP_PLUGIN_DIR . 'templates/pages/page-info.php';
            }
            if ($this->is_about_page()) {
                return SPP_PLUGIN_DIR . 'templates/about/page-about.php';
            }

            return $this->is_contact_page() ? SPP_PLUGIN_DIR . 'templates/contact/page-contact.php' : $template;
        }

        public function enqueue_contact_assets(): void {
            $is_about = $this->is_about_page();
            $is_info = $this->is_info_page();
            if (!$is_about && !$is_info && !$this->is_contact_page()) {
                return;
            }

            $dependencies = [];
            if (function_exists('amelia_render_home_block')) {
                wp_enqueue_style('amelia-home', get_theme_file_uri('assets/css/main.css'), [], (string) filemtime(get_theme_file_path('assets/css/main.css')));
                wp_enqueue_style('amelia-responsive', get_theme_file_uri('assets/css/responsive.css'), ['amelia-home'], wp_get_theme()->get('Version'));
                wp_enqueue_script('amelia-home', get_theme_file_uri('assets/js/main.js'), [], (string) filemtime(get_theme_file_path('assets/js/main.js')), ['strategy' => 'defer', 'in_footer' => true]);
                $dependencies[] = 'amelia-responsive';
            }

            if ($is_info) {
                wp_enqueue_style('spp-info-page', SPP_PLUGIN_URL . 'assets/css/info-page.css', $dependencies, (string) filemtime(SPP_PLUGIN_DIR . 'assets/css/info-page.css'));
            } elseif ($is_about) {
                wp_enqueue_style('spp-about-page', SPP_PLUGIN_URL . 'assets/css/about-page.css', $dependencies, (string) filemtime(SPP_PLUGIN_DIR . 'assets/css/about-page.css'));
            } else {
                wp_enqueue_style('spp-contact-page', SPP_PLUGIN_URL . 'assets/css/contact-page.css', $dependencies, (string) filemtime(SPP_PLUGIN_DIR . 'assets/css/contact-page.css'));
            }
        }

        public function render_contact_form($atts = []): string {
            $atts = shortcode_atts([
                'form_id' => '',
            ], (array) $atts, 'spp_contact_form');

            $form_id = is_scalar($atts['form_id']) ? absint((string) $atts['form_id']) : 0;
            $content = '';
            if ($form_id > 0) {
                $content = do_shortcode('[contact-form-7 id="' . $form_id . '"]');
            }
            if ($content === '') {
                $content = do_shortcode('[contact-form-7 title="Contact form 1"]');
            }

            $has_cf7_markup = $content !== '' && strpos($content, '[contact-form-7') === false;
            if ($has_cf7_markup) {
                return '<div class="spp-contact-form-wrap">' . $content . '</div>';
            }

            if (function_exists('amelia_home_fields') && function_exists('amelia_contact_configured')) {
                $footer = (array) amelia_home_fields('footer');
                $form = isset($footer['form']) && is_array($footer['form']) ? $footer['form'] : [];
                if (!amelia_contact_configured($form)) {
                    $form = [
                        'enabled' => 1,
                        'heading' => __('Contact support', 'sports-player-platform'),
                        'name' => __('Your name', 'sports-player-platform'),
                        'phone' => __('Phone (optional)', 'sports-player-platform'),
                        'email' => __('Email address', 'sports-player-platform'),
                        'message' => __('How can we help?', 'sports-player-platform'),
                        'submit' => __('Send message', 'sports-player-platform'),
                        'challenge' => '',
                        'recipient' => sanitize_email((string) get_option('admin_email')),
                    ];
                }
                ob_start();
                get_template_part('template-parts/homepage/contact-form', null, [
                    'form' => $form,
                    'form_id' => 'spp-contact-form',
                    'source' => 'spp-contact',
                ]);
                return '<div class="spp-contact-form-wrap">' . ob_get_clean() . '</div>';
            }

            return '<div class="spp-contact-fallback"><p>' . esc_html__('Contact form is not configured yet. Please create a Contact Form 7 form or configure the Amelia footer contact form.', 'sports-player-platform') . '</p></div>';
        }

        public function render_events_embed(): string {
            $provider_url = get_option('spp_events_provider_url', '');
            $api_key = get_option('spp_events_api_key', '');

            if (empty($provider_url)) {
                return '<p>' . __('Events integration not configured. Please contact administrator.', 'sports-player-platform') . '</p>';
            }

            $embed_code = sprintf(
                '<iframe src="%s" width="100%%" height="600" frameborder="0" scrolling="auto"></iframe>',
                esc_url($provider_url)
            );

            return $embed_code;
        }

        public function render_articles_list(int $limit = 10): string {
            $query = new WP_Query([
                'post_type'      => 'spp_article',
                'posts_per_page' => $limit,
                'post_status'    => 'publish',
                'no_found_rows'  => true,
                'has_password'   => false,
            ]);

            if (!$query->have_posts()) {
                return '<p>' . __('No articles found.', 'sports-player-platform') . '</p>';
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
    }}
