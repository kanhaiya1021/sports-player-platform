<?php
/**
 * Admin class for Sports Player Platform
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SPP_Admin')) {

    final class SPP_Admin {

        /**
         * Admin instance
         *
         * @var SPP_Admin|null
         */
        private static $instance = null;

        /**
         * Plugin pages
         *
         * @var array
         */
        private $pages = [];

        /**
         * Get admin instance
         *
         * @return SPP_Admin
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
            add_action('admin_menu', [$this, 'init_admin_menu']);
            add_action('admin_menu', [$this, 'order_players_submenu'], 100);
            add_action('admin_init', [$this, 'maybe_redirect_legacy_admin_pages']);
            add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
            add_action('wp_dashboard_setup', [$this, 'register_dashboard_widgets']);
            add_action('rest_api_init', [$this, 'register_rest_routes']);
            add_action('wp_ajax_spp_approve_profile', [$this, 'handle_approve_profile']);
            add_action('wp_ajax_spp_reject_profile', [$this, 'handle_reject_profile']);
            add_action('wp_ajax_spp_search_players', [$this, 'spp_search_players']);
            add_action('admin_post_spp_admin_update_membership', [$this, 'handle_admin_update_membership']);
            add_action('admin_post_spp_admin_moderate_conversation', [$this, 'handle_admin_moderate_conversation']);
            add_filter('manage_player_posts_columns', [$this, 'manage_player_posts_columns']);
            add_action('manage_player_posts_custom_column', [$this, 'manage_player_posts_custom_column'], 10, 2);
            add_filter('manage_edit-player_sortable_columns', [$this, 'manage_edit_player_sortable_columns']);
            add_filter('manage_spp_event_posts_columns', [$this, 'manage_spp_event_posts_columns']);
            add_action('manage_spp_event_posts_custom_column', [$this, 'manage_spp_event_posts_custom_column'], 10, 2);
            add_filter('manage_spp_coach_profile_posts_columns', [$this, 'manage_spp_coach_profile_posts_columns']);
            add_action('manage_spp_coach_profile_posts_custom_column', [$this, 'manage_spp_coach_profile_posts_custom_column'], 10, 2);
            add_action('pre_get_posts', [$this, 'handle_native_list_sorting']);
            add_filter('posts_orderby', [$this, 'handle_native_status_ordering'], 10, 2);
            add_filter('post_row_actions', [$this, 'filter_native_row_actions'], 10, 2);
        }

        /**
         * Initialize admin menu
         */
        public function init_admin_menu(): void {
            // Main menu page
            $this->pages['players'] = add_menu_page(
                __('Players', 'sports-player-platform'),
                __('Players', 'sports-player-platform'),
                'manage_options',
                'spp-players',
                [$this, 'render_players_page'],
                'dashicons-admin-users',
                6
            );

            add_submenu_page(
                'spp-players',
                __('All Players', 'sports-player-platform'),
                __('All Players', 'sports-player-platform'),
                'manage_options',
                'edit.php?post_type=player'
            );

            $this->pages['accounts'] = add_submenu_page(
                'spp-players',
                __('Platform Accounts', 'sports-player-platform'),
                __('Player Accounts', 'sports-player-platform'),
                'manage_options',
                'spp-player-accounts',
                [$this, 'render_platform_accounts_page']
            );

            $directory_page = add_submenu_page(
                'spp-players',
                __('View Player Directory', 'sports-player-platform'),
                __('View Player Directory', 'sports-player-platform'),
                'manage_options',
                'spp-view-player-directory',
                [$this, 'open_player_directory']
            );
            if ($directory_page) {
                add_action('load-' . $directory_page, [$this, 'open_player_directory']);
            }

            // Profile management submenu
            $this->pages['profile-management'] = add_submenu_page(
                'spp-players',
                __('Profile Review', 'sports-player-platform'),
                __('Profile Review', 'sports-player-platform'),
                'manage_options',
                'spp-profile-management',
                [$this, 'render_profile_management_page']
            );

            add_submenu_page(
                'spp-players',
                __('Teams', 'sports-player-platform'),
                __('Teams', 'sports-player-platform'),
                'manage_options',
                'edit.php?post_type=team'
            );

            // Preserve old bookmarked URLs without adding another visible menu item.
            add_submenu_page(
                null,
                __('Teams', 'sports-player-platform'),
                __('Teams', 'sports-player-platform'),
                'manage_options',
                'spp-teams',
                [$this, 'render_teams_page']
            );

            add_submenu_page(
                'spp-players',
                __('Coach Profiles', 'sports-player-platform'),
                __('Coaches', 'sports-player-platform'),
                'manage_options',
                'edit.php?post_type=spp_coach_profile'
            );

            // Rankings submenu
            $this->pages['rankings'] = add_submenu_page(
                'spp-players',
                __('Rankings', 'sports-player-platform'),
                __('Rankings', 'sports-player-platform'),
                'manage_options',
                'spp-rankings',
                [$this, 'render_rankings_page']
            );

            add_submenu_page(
                'spp-players',
                __('Tournaments', 'sports-player-platform'),
                __('Tournaments', 'sports-player-platform'),
                'manage_options',
                'edit.php?post_type=spp_event'
            );

            // Memberships submenu
            $this->pages['memberships'] = add_submenu_page(
                'spp-players',
                __('Plans & Memberships', 'sports-player-platform'),
                __('Plans & Memberships', 'sports-player-platform'),
                'manage_options',
                'spp-memberships',
                [$this, 'render_memberships_page']
            );

            // Messages moderation submenu
            $this->pages['messages'] = add_submenu_page(
                'spp-players',
                __('Message Center', 'sports-player-platform'),
                __('Message Center', 'sports-player-platform'),
                'manage_options',
                'spp-messages',
                [$this, 'render_messages_page']
            );

            // Reports submenu
            $this->pages['reports'] = add_submenu_page(
                'spp-players',
                __('Analytics', 'sports-player-platform'),
                __('Analytics', 'sports-player-platform'),
                'manage_options',
                'spp-reports',
                [$this, 'render_reports_page']
            );

            $this->pages['email-logs'] = add_submenu_page(
                'spp-players',
                __('Email Activity', 'sports-player-platform'),
                __('Email Activity', 'sports-player-platform'),
                'manage_options',
                'spp-email-logs',
                [$this, 'render_email_logs_page']
            );

            do_action('spp_admin_menu_created', $this->pages);
        }

        /**
         * List every public platform account, including role-only Parent accounts.
         */
        public function render_platform_accounts_page(): void {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('You do not have permission to view these accounts.', 'sports-player-platform'));
            }

            $role_labels = SPP_Auth_Roles::registration_roles();
            $role = isset($_GET['spp_account_role']) && is_string($_GET['spp_account_role'])
                ? sanitize_key(wp_unslash($_GET['spp_account_role']))
                : '';

            $per_page = 50;
            $requested_page = isset($_GET['paged']) && is_string($_GET['paged']) ? (int) $_GET['paged'] : 1;
            $normalized_page = max(1, min($requested_page, (int) intdiv(PHP_INT_MAX, $per_page)));

            $query_args = [
                'number' => $per_page,
                'offset' => ($normalized_page - 1) * $per_page,
                'orderby' => ['registered', 'ID'],
                'order' => 'DESC',
                'role__in' => array_keys($role_labels),
            ];
            if ($role && isset($role_labels[$role])) {
                $query_args['role__in'] = [$role];
            }

            $user_query = new WP_User_Query($query_args);
            $total = $user_query->get_total();
            $total_pages = max(1, (int) ceil($total / $per_page));
            $paged = max(1, min($normalized_page, $total_pages));

            if ($paged !== $normalized_page) {
                $query_args['offset'] = ($paged - 1) * $per_page;
                $query_args['count_total'] = false;
                $user_query = new WP_User_Query($query_args);
            }
            $accounts = $user_query->get_results();
            $base_url = admin_url('admin.php?page=spp-player-accounts');
            ?>
            <div class="wrap">
                <h1><?php esc_html_e('Player, Coach & Parent Accounts', 'sports-player-platform'); ?></h1>
                <p><?php esc_html_e('Registered website accounts are listed here even when their Player or Coach profile is still a draft.', 'sports-player-platform'); ?></p>
                <ul class="subsubsub">
                    <li><a href="<?php echo esc_url($base_url); ?>" class="<?php echo $role === '' ? 'current' : ''; ?>"><?php esc_html_e('All accounts', 'sports-player-platform'); ?></a></li>
                    <?php foreach ($role_labels as $role_key => $role_label): ?>
                        <li> | <a href="<?php echo esc_url(add_query_arg('spp_account_role', $role_key, $base_url)); ?>" class="<?php echo $role === $role_key ? 'current' : ''; ?>"><?php echo esc_html($role_label); ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <table class="wp-list-table widefat fixed striped users">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Account', 'sports-player-platform'); ?></th>
                            <th><?php esc_html_e('Role', 'sports-player-platform'); ?></th>
                            <th><?php esc_html_e('Verification', 'sports-player-platform'); ?></th>
                            <th><?php esc_html_e('Profile', 'sports-player-platform'); ?></th>
                            <th><?php esc_html_e('Registered', 'sports-player-platform'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$accounts): ?>
                            <tr><td colspan="5"><?php esc_html_e('No platform accounts found.', 'sports-player-platform'); ?></td></tr>
                        <?php endif; ?>
                        <?php foreach ($accounts as $account): ?>
                            <?php
                            $account_role = array_values(array_intersect($account->roles, array_keys($role_labels)))[0] ?? '';
                            $profile = 'spp_player' === $account_role
                                ? SPP_Player_Profile::account_profile($account->ID)
                                : ('spp_coach' === $account_role && class_exists('SPP_Coach_Directory')
                                    ? SPP_Coach_Directory::account_profile($account->ID)
                                    : null);
                            ?>
                            <tr>
                                <td>
                                    <strong><a href="<?php echo esc_url(get_edit_user_link($account->ID)); ?>"><?php echo esc_html($account->display_name); ?></a></strong>
                                    <br><span><?php echo esc_html($account->user_email); ?></span>
                                </td>
                                <td><?php echo esc_html($role_labels[$account_role] ?? $account_role); ?></td>
                                <td><?php echo SPP_Auth_Verification::is_pending($account->ID) ? esc_html__('Pending verification', 'sports-player-platform') : esc_html__('Verified', 'sports-player-platform'); ?></td>
                                <td>
                                    <?php if ($profile): ?>
                                        <a href="<?php echo esc_url(get_edit_post_link($profile->ID)); ?>"><?php echo esc_html($profile->post_title); ?></a>
                                        <span class="description">(<?php echo esc_html(get_post_status_object($profile->post_status)->label ?? $profile->post_status); ?>)</span>
                                    <?php else: ?>
                                        <span aria-hidden="true">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $account->user_registered)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ($total_pages > 1): ?>
                    <div class="tablenav">
                        <?php
                        $pagination = paginate_links([
                            'base'     => admin_url('admin.php?page=spp-player-accounts&paged=%#%'),
                            'format'   => '',
                            'current'  => $paged,
                            'total'    => $total_pages,
                            'add_args' => urlencode_deep(array_filter(['spp_account_role' => $role], static fn ($value) => $value !== '')),
                            'before_page_number' => '<span class="screen-reader-text">' . esc_html__('Page ', 'sports-player-platform') . '</span>',
                        ]);
                        echo wp_kses_post($pagination);
                        ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php
        }

        /**
         * Order the Players menu after WordPress and the modules register their links.
         */
        public function order_players_submenu(): void {
            global $submenu;

            if (empty($submenu['spp-players'])) {
                return;
            }

            $deduped = [];
            $seen = [];
            foreach ($submenu['spp-players'] as $entry) {
                $slug = $entry[2] ?? '';
                if (!is_string($slug) || $slug === '' || $slug === 'spp-players' || isset($seen[$slug])) {
                    continue;
                }
                $seen[$slug] = true;
                $deduped[] = $entry;
            }

            $positions = array_flip([
                'edit.php?post_type=player',
                'spp-profile-management',
                'spp-view-player-directory',
                'edit.php?post_type=team',
                'edit.php?post_type=spp_coach_profile',
                'spp-rankings',
                'edit.php?post_type=spp_event',
                'spp-memberships',
                'spp-messages',
                'spp-reports',
                'spp-email-logs',
                'spp-pricing',
                'spp-settings',
            ]);

            usort($deduped, static fn (array $first, array $second): int =>
                ($positions[$first[2]] ?? PHP_INT_MAX) <=> ($positions[$second[2]] ?? PHP_INT_MAX)
            );
            $submenu['spp-players'] = $deduped;
        }

        /**
         * Keep legacy Players/Teams page slugs working by redirecting to native list tables.
         */
        public function maybe_redirect_legacy_admin_pages(): void {
            if (wp_doing_ajax() || !is_admin()) {
                return;
            }

            $page = $_GET['page'] ?? '';
            if (!is_string($page)) {
                return;
            }

            $targets = [
                'spp-players' => admin_url('edit.php?post_type=player'),
                'spp-teams' => admin_url('edit.php?post_type=team'),
                'spp-view-player-directory' => get_post_type_archive_link('player') ?: admin_url('edit.php?post_type=player'),
            ];
            if (!isset($targets[$page])) {
                return;
            }

            $this->redirect_to_native_admin_url($targets[$page]);
        }

        private function redirect_to_native_admin_url(string $url): void {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('Unauthorized', 'sports-player-platform'), '', ['response' => 403]);
            }

            wp_safe_redirect($url);
            exit;
        }

        public function manage_player_posts_columns(array $columns): array {
            return [
                'cb' => $columns['cb'] ?? '<input type="checkbox" />',
                'title' => $columns['title'] ?? __('Title', 'sports-player-platform'),
                'spp_sport' => __('Sport', 'sports-player-platform'),
                'spp_playing_position' => __('Playing Position', 'sports-player-platform'),
                'spp_graduation_year' => __('Graduation Year', 'sports-player-platform'),
                'spp_status' => __('Status', 'sports-player-platform'),
                'author' => $columns['author'] ?? __('Author', 'sports-player-platform'),
                'date' => $columns['date'] ?? __('Date', 'sports-player-platform'),
            ];
        }

        public function manage_player_posts_custom_column(string $column, int $post_id): void {
            if ($column === 'spp_sport') {
                $sport = (string) SPP_Player_Profile::get($post_id, 'sport');
                echo esc_html($sport !== '' ? $sport : '—');
                return;
            }
            if ($column === 'spp_playing_position') {
                $position = (string) SPP_Player_Profile::get($post_id, 'playing_position');
                echo esc_html($position !== '' ? $position : '—');
                return;
            }
            if ($column === 'spp_graduation_year') {
                $year = (string) SPP_Player_Profile::get($post_id, 'graduation_year');
                echo esc_html($year !== '' ? $year : '—');
                return;
            }
            if ($column === 'spp_status') {
                $status = get_post_status_object((string) get_post_status($post_id));
                $label = $status ? $status->label : '—';
                if ('publish' === get_post_status($post_id) && get_post_meta($post_id, '_spp_review_requested', true)) {
                    $label .= ' · ' . __('Review requested', 'sports-player-platform');
                }
                echo esc_html($label);
            }
        }

        public function manage_edit_player_sortable_columns(array $sortable_columns): array {
            $sortable_columns['spp_sport'] = 'spp_sport';
            $sortable_columns['spp_playing_position'] = 'spp_playing_position';
            $sortable_columns['spp_graduation_year'] = 'spp_graduation_year';
            $sortable_columns['spp_status'] = 'spp_status';
            return $sortable_columns;
        }

        public function manage_spp_event_posts_columns(array $columns): array {
            return [
                'cb' => $columns['cb'] ?? '<input type="checkbox" />',
                'title' => $columns['title'] ?? __('Title', 'sports-player-platform'),
                'spp_event_start' => __('Start Date', 'sports-player-platform'),
                'spp_event_deadline' => __('Registration Deadline', 'sports-player-platform'),
                'spp_event_location' => __('Location', 'sports-player-platform'),
                'taxonomy-spp_event_category' => __('Tournament Category', 'sports-player-platform'),
                'spp_status' => __('Status', 'sports-player-platform'),
                'date' => $columns['date'] ?? __('Date', 'sports-player-platform'),
            ];
        }

        public function manage_spp_event_posts_custom_column(string $column, int $post_id): void {
            if ($column === 'spp_event_start' || $column === 'spp_event_deadline') {
                $meta_key = $column === 'spp_event_start' ? '_spp_event_start' : '_spp_event_registration_deadline';
                $time = (int) get_post_meta($post_id, $meta_key, true);
                $format = get_option('date_format') . ' ' . get_option('time_format');
                echo esc_html($time > 0 ? wp_date($format, $time) : '—');
                return;
            }
            if ($column === 'spp_event_location') {
                $location = (string) get_post_meta($post_id, '_spp_event_location', true);
                echo esc_html($location !== '' ? $location : '—');
                return;
            }
            if ($column === 'spp_status') {
                $status = get_post_status_object((string) get_post_status($post_id));
                echo esc_html($status ? $status->label : '—');
            }
        }

        public function manage_spp_coach_profile_posts_columns(array $columns): array {
            return [
                'cb' => $columns['cb'] ?? '<input type="checkbox" />',
                'title' => $columns['title'] ?? __('Title', 'sports-player-platform'),
                'spp_coach_sport' => __('Sport', 'sports-player-platform'),
                'spp_coach_experience' => __('Experience', 'sports-player-platform'),
                'spp_status' => __('Status', 'sports-player-platform'),
                'date' => $columns['date'] ?? __('Date', 'sports-player-platform'),
            ];
        }

        public function manage_spp_coach_profile_posts_custom_column(string $column, int $post_id): void {
            if ($column === 'spp_coach_sport') {
                $sport = (string) get_post_meta($post_id, '_spp_coach_sport', true);
                if ($sport === '') {
                    $sport = (string) get_post_meta($post_id, 'sport', true);
                }
                echo esc_html($sport !== '' ? $sport : '—');
                return;
            }
            if ($column === 'spp_coach_experience') {
                $experience = get_post_meta($post_id, '_spp_coach_experience', true);
                echo esc_html($experience !== '' ? sprintf(__('%s years', 'sports-player-platform'), $experience) : '—');
                return;
            }
            if ($column === 'spp_status') {
                $status = get_post_status_object((string) get_post_status($post_id));
                echo esc_html($status ? $status->label : '—');
            }
        }

        public function handle_native_list_sorting(WP_Query $query): void {
            if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'player') {
                return;
            }

            if ($query->get('orderby') === 'spp_sport') {
                $query->set('meta_key', 'sport');
                $query->set('orderby', 'meta_value');
            } elseif ($query->get('orderby') === 'spp_playing_position') {
                $query->set('meta_key', 'playing_position');
                $query->set('orderby', 'meta_value');
            } elseif ($query->get('orderby') === 'spp_graduation_year') {
                $query->set('meta_key', 'graduation_year');
                $query->set('orderby', 'meta_value_num');
            }
        }

        /**
         * WordPress does not accept post_status as a native WP_Query orderby key.
         */
        public function handle_native_status_ordering(string $orderby, WP_Query $query): string {
            if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'player' || $query->get('orderby') !== 'spp_status') {
                return $orderby;
            }

            global $wpdb;
            $order = strtoupper((string) $query->get('order')) === 'ASC' ? 'ASC' : 'DESC';
            return "{$wpdb->posts}.post_status {$order}, {$wpdb->posts}.post_title ASC";
        }

        public function filter_native_row_actions(array $actions, WP_Post $post): array {
            if (!in_array($post->post_type, ['player', 'team', 'spp_event', 'spp_coach_profile'], true)) {
                return $actions;
            }

            if (isset($actions['view']) && ($post->post_status !== 'publish' || $post->post_password !== '')) {
                unset($actions['view']);
            }

            return $actions;
        }

        /**
         * Enqueue admin scripts
         */
        public function enqueue_scripts(string $hook): void {
            // Also allow standard post edit screens (edit.php and post.php appear as page file names)
            // For custom post types, the hook is like edit.php?post_type=XXX or post.php?post=XXX
            $allow_post_screens = (
                $hook === 'edit.php' ||
                $hook === 'post-new.php' ||
                $hook === 'post.php' ||
                strpos($hook, 'edit-player.php') !== false
            );

            if (!in_array($hook, $this->pages, true) && !$allow_post_screens) {
                return;
            }

            wp_enqueue_style(
                'spp-admin-css',
                SPP_PLUGIN_URL . 'assets/css/admin.css',
                [],
                SPP_VERSION
            );

            wp_enqueue_script(
                'spp-admin-js',
                SPP_PLUGIN_URL . 'assets/js/admin.js',
                ['jquery'],
                SPP_VERSION,
                true
            );
        }

        /**
         * Register REST API routes
         */
        public function register_rest_routes(): void {
            // Public read access - only player basic info (no private data)
            register_rest_route('spp/v1', '/players', [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [$this, 'get_players'],
                'permission_callback' => '__return_true',
            ]);

            // Authenticated read/write for teams and advanced player data
            register_rest_route('spp/v1', '/teams', [
                [
                    'methods' => WP_REST_Server::READABLE,
                    'callback' => [$this, 'get_teams'],
                    'permission_callback' => static function (): bool {
                        return current_user_can('read');
                    },
                ],
                [
                    'methods' => ['POST', 'PUT', 'DELETE'],
                    'callback' => [$this, 'manage_teams'],
                    'permission_callback' => static function (): bool {
                        return current_user_can('manage_options');
                    },
                ],
            ]);
        }

        /**
         * Render players page
         */
        public function render_players_page(): void {
            $this->redirect_to_native_admin_url(admin_url('edit.php?post_type=player'));
        }

        public function open_player_directory(): void {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('Unauthorized', 'sports-player-platform'), '', ['response' => 403]);
            }

            $directory_url = get_post_type_archive_link('player');
            if (!$directory_url) {
                wp_die(esc_html__('The Player Directory is unavailable.', 'sports-player-platform'), '', ['response' => 404]);
            }

            wp_safe_redirect($directory_url);
            exit;
        }

        /**
         * Render profile management page
         */
        public function render_profile_management_page(): void {
            if (!current_user_can('manage_options') || !current_user_can('edit_posts')) {
                wp_die(esc_html__('You do not have permission to access profile management.', 'sports-player-platform'), '', ['response' => 403]);
            }

            $status = isset($_GET['spp_status']) && is_string($_GET['spp_status']) ? sanitize_key(wp_unslash($_GET['spp_status'])) : '';
            $profile_id = isset($_GET['profile_id']) && is_string($_GET['profile_id']) ? absint($_GET['profile_id']) : 0;
            $reviewed = $profile_id && $status === 'approved' ? get_post($profile_id) : null;
            $published = $reviewed && $reviewed->post_type === 'player' && $reviewed->post_status === 'publish';
            $edit_link = $published ? get_edit_post_link($profile_id, 'raw') : '';
            $notices = [
                'approved' => __('Profile approved successfully.', 'sports-player-platform'),
                'rejected' => __('Profile rejected.', 'sports-player-platform'),
            ];
            $pending = get_posts([
                'post_type' => 'player',
                'post_status' => 'spp_pending',
                'posts_per_page' => -1,
                'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
            ]);
            $staged = get_posts([
                'post_type' => 'player',
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
                'meta_query' => [['key' => '_spp_pending_profile_changes', 'compare' => 'EXISTS']],
            ]);
            $players = array_merge($staged, $pending);
            usort($players, static fn(WP_Post $a, WP_Post $b): int => $b->ID <=> $a->ID);
            $roles = wp_roles()->get_names();
            $can_publish = current_user_can('publish_posts');
            ?>
            <div class="wrap">
                <h1><?php esc_html_e('Profile Review', 'sports-player-platform'); ?></h1>
                <a href="<?php echo esc_url(admin_url('edit.php?post_type=player')); ?>" class="page-title-action"><?php esc_html_e('All Players', 'sports-player-platform'); ?></a>
                <hr class="wp-header-end">

                <?php if (isset($notices[$status])): ?>
                    <div class="notice notice-success is-dismissible">
                        <p><?php echo esc_html($notices[$status]); ?></p>
                        <?php if ($published): ?>
                            <p>
                                <?php if ($edit_link): ?>
                                    <a class="button button-small" href="<?php echo esc_url($edit_link); ?>"><?php esc_html_e('Edit player', 'sports-player-platform'); ?></a>
                                <?php endif; ?>
                                <a class="button button-small" href="<?php echo esc_url(get_permalink($profile_id)); ?>"><?php esc_html_e('View profile', 'sports-player-platform'); ?></a>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div class="spp-profile-list">
                    <h2><?php esc_html_e('Pending Profiles', 'sports-player-platform'); ?></h2>
                    <table class="widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Name', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Email', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Role', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Status', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Actions', 'sports-player-platform'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($players as $player): ?>
                                <?php
                                $owner = get_userdata(SPP_Player_Profile::owner_id($player));
                                $name = get_the_title($player) ?: __('Untitled player profile', 'sports-player-platform');
                                $edit_url = get_edit_post_link($player->ID, 'raw');
                                $role = $owner->roles[0] ?? '';
                                $role_label = $owner ? ($roles[$role] ?? $role) : __('No account linked', 'sports-player-platform');
                                ?>
                                <tr>
                                    <td>
                                        <?php if ($edit_url): ?>
                                            <a href="<?php echo esc_url($edit_url); ?>"><?php echo esc_html($name); ?></a>
                                        <?php else: ?>
                                            <?php echo esc_html($name); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html($owner->user_email ?? '—'); ?></td>
                                    <td><?php echo esc_html($role_label !== '' ? translate_user_role($role_label) : '—'); ?></td>
                                    <td><span class="spp-status spp-status-pending"><?php echo 'publish' === $player->post_status ? esc_html__('Pending update', 'sports-player-platform') : esc_html__('Pending', 'sports-player-platform'); ?></span></td>
                                    <td>
                                        <?php if ($can_publish && current_user_can('edit_post', $player->ID)): ?>
                                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                                <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('spp_ajax_nonce')); ?>">
                                                <input type="hidden" name="profile_id" value="<?php echo esc_attr((string) $player->ID); ?>">
                                                <button type="submit" name="action" value="spp_approve_profile" class="button button-small button-primary"><?php esc_html_e('Approve', 'sports-player-platform'); ?></button>
                                                <button type="submit" name="action" value="spp_reject_profile" class="button button-small"><?php esc_html_e('Reject', 'sports-player-platform'); ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$players): ?>
                                <tr><td colspan="5"><?php esc_html_e('No pending profiles.', 'sports-player-platform'); ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php
        }

        /**
         * Render teams page
         */
        public function render_teams_page(): void {
            $this->redirect_to_native_admin_url(admin_url('edit.php?post_type=team'));
        }

        /**
         * Render rankings page with admin management
         */
        public function render_rankings_page(): void {
            global $wpdb;

            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('You do not have permission to manage rankings.', 'sports-player-platform'), '', ['response' => 403]);
            }

            // Handle form submissions
            $ranking_nonce = isset($_POST['spp_nonce']) && is_string($_POST['spp_nonce']) ? wp_unslash($_POST['spp_nonce']) : '';
            $ranking_action = isset($_POST['spp_action']) && is_string($_POST['spp_action']) ? sanitize_key(wp_unslash($_POST['spp_action'])) : '';
            if ($ranking_nonce && wp_verify_nonce($ranking_nonce, 'spp_ranking_category_nonce')) {
                if ($ranking_action === 'add_ranking_category') {
                    $raw_name = $_POST['name'] ?? '';
                    $raw_description = $_POST['description'] ?? '';
                    $name = is_string($raw_name) ? sanitize_text_field(wp_unslash($raw_name)) : '';
                    $description = is_string($raw_description) ? sanitize_textarea_field(wp_unslash($raw_description)) : '';

                    if (!empty($name)) {
                        $wpdb->insert(
                            $wpdb->prefix . 'spp_ranking_categories',
                            [
                                'name' => $name,
                                'description' => $description,
                                'is_active' => 1,
                            ],
                            ['%s', '%s', '%d']
                        );
                    }
                } elseif ($ranking_action === 'edit_ranking_category') {
                    $category_id = absint($_POST['category_id'] ?? 0);
                    $raw_name = $_POST['name'] ?? '';
                    $raw_description = $_POST['description'] ?? '';
                    $name = is_string($raw_name) ? sanitize_text_field(wp_unslash($raw_name)) : '';
                    $description = is_string($raw_description) ? sanitize_textarea_field(wp_unslash($raw_description)) : '';

                    if ($category_id > 0 && !empty($name)) {
                        // Check for duplicate name (excluding current category)
                        $existing = $wpdb->get_var($wpdb->prepare(
                            "SELECT id FROM {$wpdb->prefix}spp_ranking_categories WHERE name = %s AND id != %d",
                            $name,
                            $category_id
                        ));

                        if (!$existing) {
                            $wpdb->update(
                                $wpdb->prefix . 'spp_ranking_categories',
                                [
                                    'name' => $name,
                                    'description' => $description,
                                    'updated_at' => current_time('mysql'),
                                ],
                                ['id' => $category_id]
                            );
                        }
                    }
                } elseif ($ranking_action === 'deactivate_ranking_category') {
                    $category_id = absint($_POST['category_id'] ?? 0);

                    if ($category_id > 0) {
                        $wpdb->update(
                            $wpdb->prefix . 'spp_ranking_categories',
                            ['is_active' => 0],
                            ['id' => $category_id]
                        );
                    }
                } elseif ($ranking_action === 'activate_ranking_category') {
                    $category_id = absint($_POST['category_id'] ?? 0);

                    if ($category_id > 0) {
                        $wpdb->update(
                            $wpdb->prefix . 'spp_ranking_categories',
                            ['is_active' => 1],
                            ['id' => $category_id]
                        );
                    }
                } elseif ($ranking_action === 'import_csv') {
                    $upload = $_FILES['rankings_csv'] ?? null;
                    $upload_name = is_array($upload) && isset($upload['name']) && is_string($upload['name']) ? wp_unslash($upload['name']) : '';
                    $upload_path = is_array($upload) && isset($upload['tmp_name']) && is_string($upload['tmp_name']) ? $upload['tmp_name'] : '';
                    $upload_size = is_array($upload) ? absint($upload['size'] ?? 0) : 0;
                    if (!is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                        $import_error = $_FILES['rankings_csv']['error'] ?? 'upload_error';
                    } elseif ($upload_size < 1 || $upload_size > 2 * MB_IN_BYTES || !is_uploaded_file($upload_path) || strtolower(pathinfo($upload_name, PATHINFO_EXTENSION)) !== 'csv') {
                        $import_error = 'invalid_file';
                    } else {
                        $handle = fopen($upload_path, 'r');

                        if (!$handle) {
                            $import_error = 'open_error';
                        } else {
                            $header = fgetcsv($handle);

                            $imported = 0;

                            $processed = 0;
                            while ($processed < 5000 && ($row = fgetcsv($handle, 10000)) !== false) {
                                $processed++;
                                if (count($row) < 3) {
                                    continue;
                                }

                                $player_name = sanitize_text_field($row[0]);
                                $ranking_position = absint($row[1]);
                                $ranking_category = sanitize_text_field($row[2]);
                                $notes = isset($row[3]) ? sanitize_textarea_field($row[3]) : '';
                                $effective_date = isset($row[4]) ? sanitize_text_field($row[4]) : current_time('Y-m-d');

                                if (empty($player_name) || $ranking_position < 1) {
                                    continue;
                                }

                                $player = $wpdb->get_row($wpdb->prepare(
                                    "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'player' LIMIT 1",
                                    $player_name
                                ));

                                if (!$player) {
                                    continue;
                                }

                                $category = $wpdb->get_row($wpdb->prepare(
                                    "SELECT id FROM {$wpdb->prefix}spp_ranking_categories WHERE name = %s LIMIT 1",
                                    $ranking_category
                                ));

                                if (!$category) {
                                    $wpdb->insert(
                                        $wpdb->prefix . 'spp_ranking_categories',
                                        [
                                            'name' => $ranking_category,
                                            'description' => '',
                                            'is_active' => 1,
                                        ]
                                    );
                                    $category_id = $wpdb->insert_id;
                                } else {
                                    $category_id = $category->id;
                                }

                                $existing = $wpdb->get_row($wpdb->prepare(
                                    "SELECT id, ranking_position FROM {$wpdb->prefix}spp_rankings WHERE player_id = %d AND ranking_category_id = %d",
                                    $player->ID,
                                    $category_id
                                ));

                                if ($existing && $existing->ranking_position != $ranking_position) {
                                    $wpdb->insert(
                                        $wpdb->prefix . 'spp_rankings_history',
                                        [
                                            'ranking_id' => $existing->id,
                                            'player_id' => $player->ID,
                                            'ranking_category' => $ranking_category,
                                            'previous_position' => $existing->ranking_position,
                                            'new_position' => $ranking_position,
                                            'effective_date' => $effective_date,
                                            'updated_by' => get_current_user_id(),
                                        ]
                                    );

                                    $wpdb->update(
                                        $wpdb->prefix . 'spp_rankings',
                                        ['ranking_position' => $ranking_position, 'notes' => $notes, 'effective_date' => $effective_date, 'updated_at' => current_time('mysql')],
                                        ['id' => $existing->id]
                                    );
                                } elseif (!$existing) {
                                    $wpdb->insert(
                                        $wpdb->prefix . 'spp_rankings',
                                        [
                                            'player_id' => $player->ID,
                                            'ranking_category_id' => $category_id,
                                            'ranking_position' => $ranking_position,
                                            'notes' => $notes,
                                            'effective_date' => $effective_date,
                                        ]
                                    );

                                    $new_id = $wpdb->insert_id;
                                    $wpdb->insert(
                                        $wpdb->prefix . 'spp_rankings_history',
                                        [
                                            'ranking_id' => $new_id,
                                            'player_id' => $player->ID,
                                            'ranking_category' => $ranking_category,
                                            'previous_position' => NULL,
                                            'new_position' => $ranking_position,
                                            'effective_date' => $effective_date,
                                            'updated_by' => get_current_user_id(),
                                        ]
                                    );
                                }

                                $imported++;
                            }

                            fclose($handle);
                            wp_redirect(admin_url('admin.php?page=spp-rankings&import_success=' . $imported));
                            wp_die();
                        }
                    }

                    $error_message = match($import_error) {
                        'upload_error' => __('No CSV file uploaded.', 'sports-player-platform'),
                        'open_error' => __('Failed to open CSV file.', 'sports-player-platform'),
                        'invalid_file' => __('Upload a CSV file no larger than 2 MB.', 'sports-player-platform'),
                        default => __('CSV import failed.', 'sports-player-platform'),
                    };
                    wp_redirect(admin_url('admin.php?page=spp-rankings&import_error=' . urlencode($error_message)));
                    wp_die();
                }
            }

            if ($ranking_nonce && wp_verify_nonce($ranking_nonce, 'spp_assign_ranking_nonce')) {
                if ($ranking_action === 'assign_ranking') {
                    $category_id = absint($_POST['ranking_category_id'] ?? 0);
                    $category = $wpdb->get_row($wpdb->prepare("SELECT name FROM {$wpdb->prefix}spp_ranking_categories WHERE id = %d", $category_id));

                    if ($category) {
                        $updated_by = get_current_user_id();

                        $submitted_rankings = isset($_POST['rankings']) && is_array($_POST['rankings']) ? $_POST['rankings'] : [];
                        foreach ($submitted_rankings as $player_id => $ranking) {
                            $player_id = absint($player_id);
                            $ranking = absint($ranking);

                            if ($ranking > 0) {
                                $existing = $wpdb->get_row($wpdb->prepare(
                                    "SELECT * FROM {$wpdb->prefix}spp_rankings WHERE player_id = %d AND ranking_category_id = %d",
                                    $player_id,
                                    $category_id
                                ));

                                if ($existing && $existing->ranking_position != $ranking) {
                                    $wpdb->insert(
                                        $wpdb->prefix . 'spp_rankings_history',
                                        [
                                            'ranking_id' => $existing->id,
                                            'player_id' => $player_id,
                                            'ranking_category' => $category->name,
                                            'previous_position' => $existing->ranking_position,
                                            'new_position' => $ranking,
                                            'effective_date' => current_time('Y-m-d'),
                                            'updated_by' => $updated_by,
                                        ]
                                    );

                                    $wpdb->update(
                                        $wpdb->prefix . 'spp_rankings',
                                        ['ranking_position' => $ranking, 'updated_at' => current_time('mysql')],
                                        ['id' => $existing->id]
                                    );
                                } elseif (!$existing) {
                                    $wpdb->insert(
                                        $wpdb->prefix . 'spp_rankings',
                                        [
                                            'player_id' => $player_id,
                                            'ranking_category_id' => $category_id,
                                            'ranking_position' => $ranking,
                                            'effective_date' => current_time('Y-m-d'),
                                        ]
                                    );

                                    $new_id = $wpdb->insert_id;
                                    $wpdb->insert(
                                        $wpdb->prefix . 'spp_rankings_history',
                                        [
                                            'ranking_id' => $new_id,
                                            'player_id' => $player_id,
                                            'ranking_category' => $category->name,
                                            'previous_position' => NULL,
                                            'new_position' => $ranking,
                                            'effective_date' => current_time('Y-m-d'),
                                            'updated_by' => $updated_by,
                                        ]
                                    );
                                }
                            }
                        }

                        delete_transient('spp_ranking_categories_active');
                        wp_redirect(admin_url('admin.php?page=spp-rankings&message=' . urlencode(__('Rankings updated successfully.', 'sports-player-platform'))));
                        wp_die();
                    }
                }
            }

            if (isset($_GET['message'])) {
                $message = sanitize_text_field($_GET['message']);
            }

            if (isset($_GET['import_success'])) {
                $imported = absint($_GET['import_success']);
                $message = sprintf(__('Successfully imported %d rankings from CSV.', 'sports-player-platform'), $imported);
            } elseif (isset($_GET['import_error'])) {
                $error = sanitize_text_field($_GET['import_error']);
                $message = sprintf(__('CSV Import Error: %s', 'sports-player-platform'), $error);
            }

            $categories = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}spp_ranking_categories ORDER BY name ASC");

            ?>
            <div class="wrap spp-admin-screen spp-rankings-admin">
                <h1><?php esc_html_e('Rankings', 'sports-player-platform'); ?></h1>

                <?php if (isset($message)): ?>
                    <div class="notice notice-<?php echo isset($_GET['import_error']) ? 'error' : 'success'; ?>">
                        <p><?php echo esc_html($message); ?></p>
                    </div>
                <?php endif; ?>

                <section class="spp-admin-card">
                    <h2><?php esc_html_e('Ranking Categories', 'sports-player-platform'); ?></h2>
                    <p><?php esc_html_e('Manage ranking categories for organizing player rankings.', 'sports-player-platform'); ?></p>
                    <table class="widefat spp-admin-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Name', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Description', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Status', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Actions', 'sports-player-platform'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($categories as $cat):
                            ?>
                                <tr>
                                    <td><?php echo esc_html($cat->name); ?></td>
                                    <td><?php echo esc_html($cat->description); ?></td>
                                    <td>
                                        <span class="spp-admin-badge <?php echo $cat->is_active ? 'spp-admin-badge-success' : 'spp-admin-badge-danger'; ?>">
                                            <?php echo esc_html($cat->is_active ? __('Active', 'sports-player-platform') : __('Inactive', 'sports-player-platform')); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="spp-admin-inline-actions">
                                            <a href="<?php echo esc_url(add_query_arg('ranking_category_id', $cat->id, admin_url('admin.php?page=spp-rankings'))); ?>" class="button button-small">
                                                <?php esc_html_e('View Rankings', 'sports-player-platform'); ?>
                                            </a>
                                            <button type="button" class="button button-small spp-edit-category" data-id="<?php echo esc_attr($cat->id); ?>" data-name="<?php echo esc_attr($cat->name); ?>" data-description="<?php echo esc_attr($cat->description); ?>">
                                                <?php esc_html_e('Edit', 'sports-player-platform'); ?>
                                            </button>
                                            <?php if ($cat->is_active): ?>
                                                <form method="post" onsubmit="return confirm('<?php esc_attr_e('Are you sure you want to deactivate this category?', 'sports-player-platform'); ?>');">
                                                    <input type="hidden" name="spp_nonce" value="<?php echo esc_attr(wp_create_nonce('spp_ranking_category_nonce')); ?>">
                                                    <input type="hidden" name="spp_action" value="deactivate_ranking_category">
                                                    <input type="hidden" name="category_id" value="<?php echo esc_attr($cat->id); ?>">
                                                    <button type="submit" class="button button-secondary button-small"><?php esc_html_e('Deactivate', 'sports-player-platform'); ?></button>
                                                </form>
                                            <?php else: ?>
                                                <form method="post" onsubmit="return confirm('<?php esc_attr_e('Are you sure you want to activate this category?', 'sports-player-platform'); ?>');">
                                                    <input type="hidden" name="spp_nonce" value="<?php echo esc_attr(wp_create_nonce('spp_ranking_category_nonce')); ?>">
                                                    <input type="hidden" name="spp_action" value="activate_ranking_category">
                                                    <input type="hidden" name="category_id" value="<?php echo esc_attr($cat->id); ?>">
                                                    <button type="submit" class="button button-secondary button-small"><?php esc_html_e('Activate', 'sports-player-platform'); ?></button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="4"><?php esc_html_e('No ranking categories found.', 'sports-player-platform'); ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </section>

                <div class="spp-admin-card-grid">
                    <section class="spp-admin-card">
                        <h3><?php esc_html_e('Add New Category', 'sports-player-platform'); ?></h3>
                        <form method="post" action="">
                            <input type="hidden" name="spp_nonce" value="<?php echo esc_attr(wp_create_nonce('spp_ranking_category_nonce')); ?>">
                            <input type="hidden" name="spp_action" value="add_ranking_category">
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php esc_html_e('Name', 'sports-player-platform'); ?></th>
                                    <td><input type="text" name="name" class="regular-text" required></td>
                                </tr>
                                <tr>
                                    <th scope="row"><?php esc_html_e('Description', 'sports-player-platform'); ?></th>
                                    <td><textarea name="description" class="large-text"></textarea></td>
                                </tr>
                            </table>
                            <p><button type="submit" class="button button-primary"><?php esc_html_e('Add Category', 'sports-player-platform'); ?></button></p>
                        </form>
                    </section>

                    <section class="spp-admin-card">
                        <h3><?php esc_html_e('CSV Import', 'sports-player-platform'); ?></h3>
                        <p><?php esc_html_e('Import rankings from a CSV file. The CSV should have columns: Player Name, Position, Ranking, Notes (optional), Date (optional).', 'sports-player-platform'); ?></p>
                        <form method="post" action="" enctype="multipart/form-data">
                            <input type="hidden" name="spp_nonce" value="<?php echo esc_attr(wp_create_nonce('spp_ranking_category_nonce')); ?>">
                            <input type="hidden" name="spp_action" value="import_csv">
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php esc_html_e('CSV File', 'sports-player-platform'); ?></th>
                                    <td><input type="file" name="rankings_csv" accept=".csv" required></td>
                                </tr>
                            </table>
                            <p><button type="submit" class="button button-primary"><?php esc_html_e('Import Rankings', 'sports-player-platform'); ?></button></p>
                        </form>
                    </section>
                </div>

                <!-- Edit Category Modal -->
                <div id="spp-edit-category-modal" class="spp-admin-modal" hidden>
                    <div class="spp-admin-modal-content">
                        <button type="button" class="spp-admin-modal-close" id="spp-close-modal" aria-label="<?php esc_attr_e('Close dialog', 'sports-player-platform'); ?>">&times;</button>
                        <h3><?php esc_html_e('Edit Ranking Category', 'sports-player-platform'); ?></h3>
                        <form method="post" action="">
                            <input type="hidden" name="spp_nonce" value="<?php echo esc_attr(wp_create_nonce('spp_ranking_category_nonce')); ?>">
                            <input type="hidden" name="spp_action" value="edit_ranking_category">
                            <input type="hidden" name="category_id" id="edit-category-id">
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php esc_html_e('Name', 'sports-player-platform'); ?></th>
                                    <td><input type="text" name="name" id="edit-category-name" class="regular-text" required></td>
                                </tr>
                                <tr>
                                    <th scope="row"><?php esc_html_e('Description', 'sports-player-platform'); ?></th>
                                    <td><textarea name="description" id="edit-category-description" class="large-text"></textarea></td>
                                </tr>
                            </table>
                            <p class="spp-admin-inline-actions">
                                <button type="submit" class="button button-primary"><?php esc_html_e('Save Changes', 'sports-player-platform'); ?></button>
                                <button type="button" class="button button-secondary" id="spp-close-edit-modal"><?php esc_html_e('Cancel', 'sports-player-platform'); ?></button>
                            </p>
                        </form>
                    </div>
                </div>

                <?php if (isset($_GET['ranking_category_id']) && $_GET['ranking_category_id'] > 0): ?>
                    <?php
                    $category_id = absint($_GET['ranking_category_id']);
                    $category = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}spp_ranking_categories WHERE id = %d", $category_id));
                    ?>

                    <section class="spp-admin-card">
                        <h3><?php esc_html_e('Rankings for', 'sports-player-platform'); ?>: <?php echo esc_html($category->name); ?></h3>

                        <form method="post" action="">
                            <input type="hidden" name="spp_nonce" value="<?php echo esc_attr(wp_create_nonce('spp_assign_ranking_nonce')); ?>">
                            <input type="hidden" name="spp_action" value="assign_ranking">
                            <input type="hidden" name="ranking_category_id" value="<?php echo esc_attr($category_id); ?>">

                            <table class="widefat spp-admin-table">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Player', 'sports-player-platform'); ?></th>
                                    <th><?php esc_html_e('Position', 'sports-player-platform'); ?></th>
                                    <th><?php esc_html_e('Ranking', 'sports-player-platform'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $ranked_players = $wpdb->get_results($wpdb->prepare(
                                    "SELECT p.ID, p.post_title as player_name, r.ranking_position
                                     FROM {$wpdb->posts} p
                                     LEFT JOIN {$wpdb->prefix}spp_rankings r ON p.ID = r.player_id AND r.ranking_category_id = %d
                                     WHERE p.post_type = 'player' AND (p.post_status = 'publish' OR p.post_status = 'spp_pending')
                                     ORDER BY COALESCE(r.ranking_position, 999), p.post_title ASC",
                                    $category_id
                                ));

                                update_meta_cache('post', array_column($ranked_players, 'ID'));
                                foreach ($ranked_players as $player):
                                ?>
                                    <tr>
                                        <td><?php echo esc_html($player->player_name); ?></td>
                                        <td><?php echo esc_html(SPP_Player_Profile::get($player->ID, 'playing_position') ?: __('N/A', 'sports-player-platform')); ?></td>
                                        <td>
                                            <input type="number" name="rankings[<?php echo esc_attr($player->ID); ?>]"
                                                   value="<?php echo esc_attr($player->ranking_position ?: ''); ?>"
                                                   min="1" class="small-text"
                                                   placeholder="<?php esc_attr_e('Enter rank', 'sports-player-platform'); ?>">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            </table>
                            <p><button type="submit" class="button button-primary"><?php esc_html_e('Save Rankings', 'sports-player-platform'); ?></button></p>
                        </form>
                    </section>

                    <section class="spp-admin-card">
                    <h3><?php esc_html_e('Ranking History', 'sports-player-platform'); ?></h3>
                    <table class="widefat spp-admin-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Date', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Player', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Old Rank', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('New Rank', 'sports-player-platform'); ?></th>
                                <th><?php esc_html_e('Updated By', 'sports-player-platform'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $history = $wpdb->get_results($wpdb->prepare(
                                "SELECT h.*, p.post_title as player_name, u.display_name as updated_by_name
                                 FROM {$wpdb->prefix}spp_rankings_history h
                                 JOIN {$wpdb->posts} p ON h.player_id = p.ID
                                 JOIN {$wpdb->users} u ON h.updated_by = u.ID
                                 WHERE h.ranking_category = %s
                                 ORDER BY h.updated_at DESC
                                 LIMIT 50",
                                $category->name
                            ));

                            foreach ($history as $hist):
                            ?>
                                <tr>
                                    <td><?php echo esc_html($hist->updated_at); ?></td>
                                    <td><?php echo esc_html($hist->player_name); ?></td>
                                    <td><?php echo esc_html($hist->previous_position ?: '-'); ?></td>
                                    <td><?php echo esc_html($hist->new_position); ?></td>
                                    <td><?php echo esc_html($hist->updated_by_name); ?></td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($history)): ?>
                                <tr>
                                    <td colspan="5"><?php esc_html_e('No ranking history for this category.', 'sports-player-platform'); ?></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <p><a href="<?php echo esc_url(add_query_arg('ranking_category_id', false, admin_url('admin.php?page=spp-rankings'))); ?>" class="button"><?php esc_html_e('Back to Categories', 'sports-player-platform'); ?></a></p>
                    </section>
                <?php endif; ?>
            </div>
            <?php
        }

        /**
         * Handle profile approval
         */
        public function handle_approve_profile(): void {
            $this->ajax_review_player_profile('publish');
        }

        /**
         * Handle profile rejection
         */
        public function handle_reject_profile(): void {
            $this->ajax_review_player_profile('rejected');
        }

        private function ajax_review_player_profile(string $status): void {
            check_ajax_referer('spp_ajax_nonce', 'nonce');

            $profile_id = (int) filter_var(SPP_Dashboard::request_value('profile_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $result = SPP_Public::get_instance()->review_player_profile($profile_id, $status);
            if (is_wp_error($result)) {
                wp_send_json_error(['message' => $result->get_error_message()], $result->get_error_data());
            }

            wp_send_json_success(['redirect_url' => add_query_arg([
                'spp_status' => $result,
                'profile_id' => $profile_id,
            ], admin_url('admin.php?page=spp-profile-management'))]);
        }

        /**
         * AJAX search players for public directory
         */
        public function spp_search_players(): void {
            check_ajax_referer('spp_public_nonce', 'nonce');

            if (!current_user_can('read')) {
                wp_send_json_error(['error' => 'Unauthorized'], 403);
            }

            global $wpdb;

            // Build query arguments
            $search     = sanitize_text_field(wp_unslash($_POST['search'] ?? ''));
            $sport      = sanitize_text_field(wp_unslash($_POST['sport'] ?? ''));
            $position   = sanitize_text_field(wp_unslash($_POST['playing_position'] ?? ''));
            $grad_year  = absint($_POST['graduation_year'] ?? 0);
            $ranking    = absint($_POST['ranking'] ?? 0);

            $args = [
                'post_type' => 'player',
                'post_status' => 'publish',
                'posts_per_page' => 100,
                'no_found_rows' => true,
                'cache_results' => false,
            ];

            if ($search !== '') {
                $args['s'] = $search;
            }

            $meta_query = [];

            if ($sport !== '') {
                $meta_query[] = ['key' => 'sport', 'value' => $sport, 'compare' => '='];
            }

            if (!empty($position)) {
                $args['meta_key'] = 'playing_position';
                $args['meta_value'] = $position;
                $args['meta_compare'] = '=';
            }

            if ($grad_year > 0) {
                $args['meta_key'] = 'graduation_year';
                $args['meta_value'] = $grad_year;
                $args['meta_compare'] = '=';
            }

            if ($ranking > 0) {
                $args['meta_key'] = 'spp_ranking';
                $args['meta_value'] = $ranking;
                $args['meta_compare'] = '=';
            }

            if (!empty($meta_query)) {
                $meta_query['relation'] = 'AND';
                $args['meta_query'] = $meta_query;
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
         * Get players from database
         *
         * @param WP_REST_Request $request
         * @return WP_REST_Response
         */
        public function get_players(WP_REST_Request $request): WP_REST_Response {
            $query = new WP_Query([
                'post_type' => 'player',
                'post_status' => 'publish',
                'has_password' => false,
                'orderby' => ['title' => 'ASC', 'ID' => 'ASC'],
                'paged' => max(1, (int) $request->get_param('page')),
                'posts_per_page' => max(1, min(100, (int) ($request->get_param('per_page') ?? 20))),
                'update_post_term_cache' => false,
            ]);

            $players = [];
            foreach ($query->posts as $player) {
                $players[] = [
                    'id' => $player->ID,
                    'player_name' => get_the_title($player),
                    'sport' => spp_get_player_meta($player->ID, 'sport', ''),
                    'position' => spp_get_player_meta($player->ID, 'playing_position', ''),
                    'url' => get_permalink($player),
                ];
            }

            $response = new WP_REST_Response($players, 200);
            $response->header('X-WP-Total', (int) $query->found_posts);
            $response->header('X-WP-TotalPages', (int) $query->max_num_pages);
            return $response;
        }

        /**
         * Get teams from database
         *
         * @param WP_REST_Request $request
         * @return WP_REST_Response
         */
        public function get_teams(WP_REST_Request $request): WP_REST_Response {
            global $wpdb;

            if (!current_user_can('read')) {
                return new WP_REST_Response(['error' => 'Unauthorized'], 401);
            }

            $table_name = $wpdb->prefix . 'spp_teams';
            $teams = $wpdb->get_results("SELECT id, team_name, sport, logo_url, location, founded FROM $table_name ORDER BY team_name ASC");

            return new WP_REST_Response($teams, 200);
        }

        /**
         * Manage teams - authenticated operations
         *
         * @param WP_REST_Request $request
         * @return WP_REST_Response
         */
        public function manage_teams(WP_REST_Request $request): WP_REST_Response {
            if (!current_user_can('manage_options')) {
                return new WP_REST_Response(['error' => 'Unauthorized'], 403);
            }

            global $wpdb;
            $table = $wpdb->prefix . 'spp_teams';
            $action = $request->get_param('action');
            $team_id = absint($request->get_param('id'));
            $team_name = sanitize_text_field($request->get_param('team_name'));
            $sport = sanitize_text_field($request->get_param('sport'));
            $location = sanitize_text_field($request->get_param('location'));
            $founded = absint($request->get_param('founded')) ?: null;

            if (in_array($action, ['update', 'delete'], true)) {
                if (!$team_id) {
                    return new WP_REST_Response(['error' => 'Team ID is required'], 400);
                }
                if (!$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE id = %d", $team_id))) {
                    return new WP_REST_Response(['error' => 'Team not found'], 404);
                }
            }

            switch ($action) {
                case 'create':
                    if (empty($team_name) || empty($sport)) {
                        return new WP_REST_Response(['error' => 'team_name and sport are required'], 400);
                    }

                    if (!$wpdb->insert($table, [
                        'team_name' => $team_name,
                        'sport' => $sport,
                        'location' => $location ?? '',
                        'founded' => $founded,
                    ])) {
                        return new WP_REST_Response(['error' => 'Could not create team'], 500);
                    }

                    $team_id = $wpdb->insert_id;

                    return new WP_REST_Response([
                        'id' => $team_id,
                        'team_name' => $team_name,
                        'sport' => $sport,
                        'message' => 'Team created successfully'
                    ], 201);

                case 'update':
                    if ($team_name === '') {
                        return new WP_REST_Response(['error' => 'Team name is required'], 400);
                    }

                    $fields = ['team_name' => $team_name];
                    if ($request->has_param('sport') && $sport !== '') {
                        $fields['sport'] = $sport;
                    }
                    if ($wpdb->update($table, $fields, ['id' => $team_id]) === false) {
                        return new WP_REST_Response(['error' => 'Could not update team'], 500);
                    }

                    return new WP_REST_Response([
                        'id' => $team_id,
                        'team_name' => $team_name,
                        'message' => 'Team updated successfully'
                    ], 200);

                case 'delete':
                    if (!$wpdb->delete($table, ['id' => $team_id])) {
                        return new WP_REST_Response(['error' => 'Could not delete team'], 500);
                    }

                    return new WP_REST_Response([
                        'id' => $team_id,
                        'message' => 'Team deleted successfully'
                    ], 200);

                default:
                    return new WP_REST_Response(['error' => 'Invalid action'], 400);
            }
        }

        /**
         * Register WordPress dashboard widgets for SPP stats.
         */
        public function register_dashboard_widgets(): void {
            if (!current_user_can('manage_options')) {
                return;
            }

            wp_add_dashboard_widget(
                'spp_pending_profiles_widget',
                __('SPP: Pending Profile Approvals', 'sports-player-platform'),
                [$this, 'render_pending_profiles_widget']
            );

            wp_add_dashboard_widget(
                'spp_new_members_widget',
                __('SPP: New Members (Last 7 Calendar Days)', 'sports-player-platform'),
                [$this, 'render_new_members_widget']
            );
        }

        /**
         * Render dashboard widget: Pending Profile Approvals.
         */
        public function render_pending_profiles_widget(): void {
            $counts = wp_count_posts('player');
            $pending_count = isset($counts->spp_pending) ? (int) $counts->spp_pending : 0;
            $published_count = isset($counts->publish) ? (int) $counts->publish : 0;

            echo '<p><strong>' . esc_html__('Pending Approvals:', 'sports-player-platform') . '</strong> ' . absint($pending_count) . '</p>';
            echo '<p><strong>' . esc_html__('Published Players:', 'sports-player-platform') . '</strong> ' . absint($published_count) . '</p>';
            echo '<p><a href="' . esc_url(admin_url('admin.php?page=spp-profile-management')) . '" class="button button-primary">' . esc_html__('Review Profiles', 'sports-player-platform') . '</a></p>';
        }

        /**
         * Render the Dashboard signups and active memberships widget.
         */
        public function render_new_members_widget(): void {
            $signups = $this->signup_calendar_report();

            $memberships = $this->active_membership_report();

            echo '<p><strong>' . esc_html__('New Signups (Last 7 Calendar Days):', 'sports-player-platform') . '</strong> ' . absint($signups['signups_7d']) . '</p>';
            echo '<p><strong>' . esc_html__('Active Paid Memberships:', 'sports-player-platform') . '</strong> ' . absint($memberships['active_paid']) . '</p>';
            $this->render_report_series($signups['daily_signups']);
            echo '<p>';
            echo '<a href="' . esc_url(admin_url('admin.php?page=spp-memberships')) . '" class="button">' . esc_html__('Manage Memberships', 'sports-player-platform') . '</a> ';
            echo '<a href="' . esc_url(admin_url('admin.php?page=spp-reports')) . '" class="button">' . esc_html__('View Reports', 'sports-player-platform') . '</a>';
            echo '</p>';
        }

        /**
         * Render Memberships admin page.
         */
        public function render_memberships_page(): void {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('Unauthorized', 'sports-player-platform'));
            }

            global $wpdb;
            $table = $wpdb->prefix . 'spp_memberships';

            $query_value = static fn (string $key): string => isset($_GET[$key]) && is_string($_GET[$key])
                ? wp_unslash($_GET[$key])
                : '';
            $search = sanitize_text_field($query_value('s'));
            $plan_filter = sanitize_key($query_value('plan'));
            $status_filter = sanitize_key($query_value('status'));
            $plan_filter = isset(SPP_Payment::get_plans()[$plan_filter]) ? $plan_filter : '';
            $status_filter = in_array($status_filter, ['active', 'expired', 'paused', 'cancelled'], true) ? $status_filter : '';
            $per_page = 20;

            $notice = '';
            $notice_type = 'success';
            if ('' !== $query_value('spp_notice')) {
                $notice_key = sanitize_key($query_value('spp_notice'));
                $messages = [
                    'updated' => __('Membership updated successfully.', 'sports-player-platform'),
                    'extended' => __('Membership expiry extended by 30 days.', 'sports-player-platform'),
                    'cancelled' => __('Membership cancelled.', 'sports-player-platform'),
                    'error' => __('Could not update membership.', 'sports-player-platform'),
                ];
                if (isset($messages[$notice_key])) {
                    $notice = $messages[$notice_key];
                    $notice_type = $notice_key === 'error' ? 'error' : 'success';
                }
            }

            $where = ['1=1'];
            $args = [$table, $wpdb->users];
            $now = gmdate('Y-m-d H:i:s');
            $effective_status = "CASE WHEN m.status = 'active' AND m.expires_at IS NOT NULL AND m.expires_at <= %s
                THEN 'expired' ELSE m.status END";

            if ($search !== '') {
                $like = '%' . $wpdb->esc_like($search) . '%';
                $where[] = '(u.user_login LIKE %s OR u.user_email LIKE %s OR u.display_name LIKE %s)';
                array_push($args, $like, $like, $like);
            }
            if ($plan_filter !== '') {
                $where[] = 'm.type = %s';
                $args[] = $plan_filter;
            }
            if ($status_filter !== '') {
                $where[] = "($effective_status) = %s";
                array_push($args, $now, $status_filter);
            }

            $from = 'FROM %i m INNER JOIN %i u ON u.ID = m.user_id WHERE ' . implode(' AND ', $where);
            $total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) $from", $args));
            $total_pages = max(1, (int) ceil($total / $per_page));
            $paged = max(1, min($total_pages, (int) $query_value('paged')));
            $offset = ($paged - 1) * $per_page;
            $memberships = $wpdb->get_results($wpdb->prepare(
                "SELECT m.*, u.user_login, u.user_email, u.display_name,
                    ($effective_status) AS effective_status,
                    (SELECT MAX(history.id) FROM %i history WHERE history.user_id = m.user_id) AS current_id
                 $from ORDER BY m.id DESC LIMIT %d OFFSET %d",
                [$now, $table, ...$args, $per_page, $offset]
            ), ARRAY_A);

            $pagination = paginate_links([
                'base'     => admin_url('admin.php?page=spp-memberships&paged=%#%'),
                'format'   => '',
                'current'  => $paged,
                'total'    => $total_pages,
                'add_args' => urlencode_deep(array_filter(['s' => $search, 'plan' => $plan_filter, 'status' => $status_filter], static fn ($value) => $value !== '')),
                'before_page_number' => '<span class="screen-reader-text">' . esc_html__('Page ', 'sports-player-platform') . '</span>',
            ]);

            include SPP_PLUGIN_DIR . 'admin/views/memberships.php';
        }

        /**
         * Show transactional email attempts for administrators.
         */
        public function render_email_logs_page(): void {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('Unauthorized', 'sports-player-platform'), '', ['response' => 403]);
            }

            global $wpdb;
            $filters = [
                's' => isset($_GET['s']) && is_string($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '',
                'status' => isset($_GET['status']) && is_string($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : '',
            ];
            $statuses = [
                'sent' => __('Sent', 'sports-player-platform'),
                'failed' => __('Failed', 'sports-player-platform'),
            ];
            if (!isset($statuses[$filters['status']])) {
                $filters['status'] = '';
            }

            $from = 'FROM %i WHERE 1=1';
            $args = [$wpdb->prefix . 'spp_email_logs'];
            if ($filters['s'] !== '') {
                $like = '%' . $wpdb->esc_like($filters['s']) . '%';
                $from .= ' AND (recipient LIKE %s OR subject LIKE %s OR template LIKE %s)';
                array_push($args, $like, $like, $like);
            }
            if ($filters['status'] !== '') {
                $from .= ' AND status = %s';
                $args[] = $filters['status'];
            }

            $per_page = 20;
            $total = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) $from", $args));
            $query_failed = $total === null;
            $total_pages = max(1, (int) ceil((int) $total / $per_page));
            $requested_page = isset($_GET['paged']) && is_string($_GET['paged']) ? (int) $_GET['paged'] : 1;
            $paged = max(1, min($total_pages, $requested_page));
            $logs = [];

            if (!$query_failed && (int) $total > 0) {
                $logs = $wpdb->get_results($wpdb->prepare(
                    "SELECT recipient, subject, template, status, error_message, UNIX_TIMESTAMP(sent_at) AS sent_timestamp
                     $from ORDER BY id DESC LIMIT %d OFFSET %d",
                    [...$args, $per_page, ($paged - 1) * $per_page]
                ), ARRAY_A);
                $query_failed = $wpdb->last_error !== '';
            }

            $page_url = admin_url('admin.php?page=spp-email-logs');
            $filtered_url = add_query_arg(urlencode_deep(array_filter($filters, static fn ($value) => $value !== '')), $page_url);

            include SPP_PLUGIN_DIR . 'admin/views/email-logs.php';
        }

        /**
         * Handle admin membership update/extend/cancel actions.
         */
        public function handle_admin_update_membership(): void {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('Unauthorized', 'sports-player-platform'), '', ['response' => 403]);
            }
            check_admin_referer('spp_admin_membership_action');

            $membership_id = isset($_POST['membership_id']) && is_string($_POST['membership_id']) ? absint($_POST['membership_id']) : 0;
            $user_id = isset($_POST['user_id']) && is_string($_POST['user_id']) ? absint($_POST['user_id']) : 0;
            $action = isset($_POST['sub_action']) && is_string($_POST['sub_action']) ? sanitize_key(wp_unslash($_POST['sub_action'])) : '';
            $plan = isset($_POST['new_plan']) && is_string($_POST['new_plan']) ? sanitize_key(wp_unslash($_POST['new_plan'])) : '';
            $notice = SPP_Membership::get_instance()->admin_update($user_id, $membership_id, $action, $plan);
            wp_safe_redirect(add_query_arg('spp_notice', $notice, admin_url('admin.php?page=spp-memberships')));
            exit;
        }


        /**
         * Render Messages Moderation admin page.
         */
        public function render_messages_page(): void {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('Unauthorized', 'sports-player-platform'));
            }

            global $wpdb;
            $conv_table = $wpdb->prefix . 'spp_conversations';
            $msg_table = $wpdb->prefix . 'spp_messages';

            $search = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';
            $archived_filter = isset($_GET['archived']) ? sanitize_text_field(wp_unslash($_GET['archived'])) : '';

            $notice = '';
            $notice_type = 'success';
            if (isset($_GET['spp_notice'])) {
                $notice_key = sanitize_key(wp_unslash($_GET['spp_notice']));
                $messages = [
                    'flagged' => __('Conversation flagged and archived.', 'sports-player-platform'),
                    'unflagged' => __('Conversation restored to active.', 'sports-player-platform'),
                    'deleted' => __('Conversation and messages deleted.', 'sports-player-platform'),
                    'error' => __('Moderation action failed.', 'sports-player-platform'),
                ];
                if (isset($messages[$notice_key])) {
                    $notice = $messages[$notice_key];
                    $notice_type = $notice_key === 'error' ? 'error' : 'success';
                }
            }

            $where = ['1=1'];
            $params = [];

            if ($search !== '') {
                $like = '%' . $wpdb->esc_like($search) . '%';
                $where[] = '(c.subject LIKE %s OR EXISTS (SELECT 1 FROM ' . $msg_table . ' m2 WHERE m2.conversation_id = c.id AND m2.message LIKE %s))';
                $params[] = $like;
                $params[] = $like;
            }
            if ($archived_filter === '0' || $archived_filter === '1') {
                $where[] = 'c.is_archived = %d';
                $params[] = (int) $archived_filter;
            }

            $where_sql = implode(' AND ', $where);
            $sql = "SELECT c.*,
                        (SELECT COUNT(*) FROM {$msg_table} m WHERE m.conversation_id = c.id AND m.is_deleted = 0) AS message_count,
                        (SELECT m3.message FROM {$msg_table} m3 WHERE m3.conversation_id = c.id AND m3.is_deleted = 0 ORDER BY m3.id DESC LIMIT 1) AS last_message
                    FROM {$conv_table} c
                    WHERE {$where_sql}
                    ORDER BY c.updated_at DESC
                    LIMIT 100";

            $conversations = $params
                ? $wpdb->get_results($wpdb->prepare($sql, ...$params), ARRAY_A)
                : $wpdb->get_results($sql, ARRAY_A);

            foreach ($conversations as &$conv) {
                $ids = array_filter(array_map('absint', explode(',', (string) $conv['participant_ids'])));
                $names = [];
                foreach ($ids as $uid) {
                    $u = get_userdata($uid);
                    $names[] = $u ? $u->display_name : ('#' . $uid);
                }
                $conv['participants_label'] = implode(', ', $names);
            }
            unset($conv);

            include SPP_PLUGIN_DIR . 'admin/views/messages.php';
        }

        /**
         * Handle admin conversation moderation actions.
         */
        public function handle_admin_moderate_conversation(): void {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('Unauthorized', 'sports-player-platform'));
            }
            check_admin_referer('spp_admin_message_action');

            global $wpdb;
            $conv_table = $wpdb->prefix . 'spp_conversations';
            $conv_id = isset($_POST['conversation_id']) && is_string($_POST['conversation_id']) ? absint($_POST['conversation_id']) : 0;
            $sub_action = isset($_POST['sub_action']) && is_string($_POST['sub_action']) ? sanitize_key(wp_unslash($_POST['sub_action'])) : '';
            $redirect_base = admin_url('admin.php?page=spp-messages');

            if (!$conv_id) {
                wp_safe_redirect(add_query_arg('spp_notice', 'error', $redirect_base));
                exit;
            }

            if ($sub_action === 'flag') {
                $wpdb->update($conv_table, ['is_archived' => 1], ['id' => $conv_id], ['%d'], ['%d']);
                $notice = 'flagged';
            } elseif ($sub_action === 'unflag') {
                $wpdb->update($conv_table, ['is_archived' => 0], ['id' => $conv_id], ['%d'], ['%d']);
                $notice = 'unflagged';
            } elseif ($sub_action === 'delete') {
                $notice = SPP_Message_Store::delete_moderated($conv_id) ? 'deleted' : 'error';
            } else {
                $notice = 'error';
            }

            wp_safe_redirect(add_query_arg('spp_notice', $notice, $redirect_base));
            exit;
        }

        /**
         * Produce consecutive site-calendar periods, including the current period.
         */
        private function report_periods(DateTimeImmutable $current, int $count, string $unit, string $format): array {
            $periods = [];
            $start = $current->modify(sprintf('-%d %s', $count - 1, $unit));
            for ($i = 0; $i < $count; ++$i) {
                $end = $start->modify('+1 ' . $unit);
                $periods[] = [
                    'label' => wp_date($format, $start->getTimestamp()),
                    'start' => $start->getTimestamp(),
                    'end'   => $end->getTimestamp(),
                ];
                $start = $end;
            }
            return $periods;
        }

        /**
         * Sum completed USD payments across the reporting periods in one query.
         */
        private function revenue_report(): array {
            global $wpdb;

            $month = current_datetime()->modify('first day of this month')->setTime(0, 0);
            $year = $month->setDate((int) $month->format('Y'), 1, 1);
            $series = [
                'monthly_revenue' => $this->report_periods($month, 12, 'month', 'M Y'),
                'annual_revenue'  => $this->report_periods($year, 3, 'year', 'Y'),
            ];
            $sums = ['COALESCE(SUM(amount), 0)'];
            $args = [];
            foreach ($series as $periods) {
                foreach ($periods as $period) {
                    $sums[] = 'SUM(CASE WHEN created_at >= FROM_UNIXTIME(%d) AND created_at < FROM_UNIXTIME(%d) THEN amount ELSE 0 END)';
                    $args[] = $period['start'];
                    $args[] = $period['end'];
                }
            }
            $args[] = $wpdb->prefix . 'spp_payment_logs';
            $values = $wpdb->get_row(
                $wpdb->prepare("SELECT " . implode(', ', $sums) . " FROM %i WHERE status = 'completed' AND currency = 'USD'", $args),
                ARRAY_N
            ) ?: [];

            $reports = ['total_revenue' => (float) ($values[0] ?? 0)];
            $index = 1;
            foreach ($series as $key => $periods) {
                foreach ($periods as $period) {
                    $reports[$key][] = [
                        'label' => $period['label'],
                        'value' => (float) ($values[$index++] ?? 0),
                    ];
                }
            }
            $reports['month_revenue'] = $reports['monthly_revenue'][11]['value'];
            return $reports;
        }

        /**
         * Count signups for today and the previous six site-calendar days.
         * WordPress registration values are UTC.
         */
        private function signup_calendar_report(): array {
            global $wpdb;

            $periods = $this->report_periods(current_datetime()->setTime(0, 0), 7, 'day', 'D, M j');
            $sums = [];
            $args = [];
            foreach ($periods as $period) {
                $sums[] = 'SUM(CASE WHEN user_registered >= %s AND user_registered < %s THEN 1 ELSE 0 END)';
                $args[] = gmdate('Y-m-d H:i:s', $period['start']);
                $args[] = gmdate('Y-m-d H:i:s', $period['end']);
            }
            $args[] = $wpdb->users;
            $values = $wpdb->get_row($wpdb->prepare('SELECT ' . implode(', ', $sums) . ' FROM %i', $args), ARRAY_N) ?: [];

            $daily_signups = [];
            foreach ($periods as $index => $period) {
                $daily_signups[] = ['label' => $period['label'], 'value' => (int) ($values[$index] ?? 0)];
            }

            return [
                'daily_signups' => $daily_signups,
                'signups_7d' => array_sum(array_column($daily_signups, 'value')),
            ];
        }

        /**
         * Rank currently public player profiles by views during the report window.
         */
        private function top_viewed_players_report(string $window_start): array {
            global $wpdb;

            return $wpdb->get_results($wpdb->prepare(
                "SELECT v.player_id, p.post_title, COUNT(*) AS view_count
                 FROM %i v
                 INNER JOIN %i p ON p.ID = v.player_id
                 WHERE v.viewed_at >= %s
                   AND p.post_type = 'player' AND p.post_status = 'publish' AND p.post_password = ''
                 GROUP BY v.player_id, p.post_title
                 ORDER BY view_count DESC, v.player_id ASC
                 LIMIT 10",
                $wpdb->prefix . 'spp_player_views',
                $wpdb->posts,
                $window_start
            ), ARRAY_A) ?: [];
        }

        /**
         * Render readable labels and values with a decorative bar for each period.
         */
        private function render_report_series(array $series, int $decimals = 0): void {
            $max = max(1, ...array_column($series, 'value'));

            echo '<ul class="spp-report-series">';
            foreach ($series as $period) {
                echo '<li style="display:grid;grid-template-columns:minmax(76px,1fr) minmax(0,2fr) auto;gap:8px;align-items:center">';
                echo '<span class="spp-report-period">' . esc_html($period['label']) . '</span>';
                echo '<meter min="0" max="' . esc_attr((string) $max) . '" value="' . esc_attr((string) max(0, $period['value'])) . '" aria-hidden="true" style="width:100%"></meter>';
                echo '<strong class="spp-report-value">' . esc_html(number_format_i18n($period['value'], $decimals)) . '</strong>';
                echo '</li>';
            }
            echo '</ul>';
        }

        /**
         * Count current, unexpired memberships once per account.
         */
        private function active_membership_report(): array {
            global $wpdb;

            $table = $wpdb->prefix . 'spp_memberships';
            $counts = $wpdb->get_row($wpdb->prepare(
                "SELECT SUM(m.type IN ('monthly', 'annual')) AS active_paid, SUM(m.type = 'free') AS active_free
                 FROM %i m INNER JOIN (SELECT MAX(id) AS id FROM %i GROUP BY user_id) current_membership
                    ON m.id = current_membership.id
                 WHERE m.status = 'active' AND (m.expires_at IS NULL OR m.expires_at > %s)",
                $table,
                $table,
                gmdate('Y-m-d H:i:s')
            ), ARRAY_A);

            return [
                'active_paid' => (int) ($counts['active_paid'] ?? 0),
                'active_free' => (int) ($counts['active_free'] ?? 0),
            ];
        }

        /**
         * Render Reports admin page.
         */
        public function render_reports_page(): void {
            if (!current_user_can('manage_options')) {
                wp_die(esc_html__('Unauthorized', 'sports-player-platform'));
            }

            global $wpdb;
            $payments_table      = $wpdb->prefix . 'spp_payment_logs';
            $messages_table      = $wpdb->prefix . 'spp_messages';
            $conversations_table = $wpdb->prefix . 'spp_conversations';

            $days_14_ago  = gmdate('Y-m-d H:i:s', strtotime('-14 days'));
            $days_30_ago  = gmdate('Y-m-d H:i:s', strtotime('-30 days'));

            $cache_key = 'spp_admin_reports_v4_' . md5(wp_timezone_string() . '|' . wp_date('Y-m-d'));
            $reports   = get_transient($cache_key);

            if ($reports === false) {
                $reports = $this->revenue_report() + $this->active_membership_report() + [
                    'signups_30d' => (int) $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM {$wpdb->users} WHERE user_registered >= %s",
                        $days_30_ago
                    )),
                    'messages_30d' => (int) $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM {$messages_table} WHERE is_deleted = 0 AND sent_at >= %s",
                        $days_30_ago
                    )),
                    'total_conversations' => (int) $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM {$conversations_table} WHERE 1 = %d",
                        1
                    )),
                    'messages_per_day' => $wpdb->get_results($wpdb->prepare(
                        "SELECT DATE(sent_at) AS msg_date, COUNT(*) AS msg_count
                         FROM {$messages_table}
                         WHERE is_deleted = 0 AND sent_at >= %s
                         GROUP BY DATE(sent_at)
                         ORDER BY msg_date DESC",
                        $days_14_ago
                    ), ARRAY_A),
                    'recent_payments' => $wpdb->get_results($wpdb->prepare(
                        "SELECT l.*, u.user_email
                         FROM {$payments_table} l
                         LEFT JOIN {$wpdb->users} u ON u.ID = l.user_id
                         ORDER BY l.id DESC
                         LIMIT %d",
                        20
                    ), ARRAY_A),
                ];
                set_transient($cache_key, $reports, 5 * MINUTE_IN_SECONDS);
            }

            // Match the uncached Dashboard signups and reflect current profile visibility.
            $reports += $this->signup_calendar_report();
            $reports['top_viewed_players'] = $this->top_viewed_players_report($days_30_ago);

            include SPP_PLUGIN_DIR . 'admin/views/reports.php';
        }
    }
}
