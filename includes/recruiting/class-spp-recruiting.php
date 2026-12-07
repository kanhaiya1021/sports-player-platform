<?php
/**
 * Recruiting Management Class
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/trait-spp-recruiting-sharing.php';

if (!class_exists('SPP_Recruiting')) {

    final class SPP_Recruiting {

        use SPP_Recruiting_Sharing;

        private static $instance = null;

        const STATUS_INTERESTED = 'interested';
        const STATUS_CONTACTED = 'contacted';
        const STATUS_UNDER_CONSIDERATION = 'under_consideration';
        const STATUS_SCOUTED = 'scouted';
        const STATUS_COMMITTED = 'committed';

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
            add_shortcode('spp_recruiting', [$this, 'render_recruiting_dashboard']);
            add_shortcode('spp_recruiting_lists', [$this, 'render_recruiting_lists']);
            add_action('admin_post_spp_save_player', [$this, 'handle_save_player']);

            add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);
            add_action('rest_api_init', [$this, 'register_rest_routes']);
            add_action('admin_post_spp_export_recruiting_list', [$this, 'handle_export_csv']);
            add_action('admin_post_spp_recruiting_share', [$this, 'handle_share_action']);
            add_action('template_redirect', [$this, 'render_shared_list'], 0);

            add_action('wp_ajax_spp_create_recruiting_list', [$this, 'ajax_create_list']);
            add_action('wp_ajax_spp_add_player_to_list', [$this, 'ajax_add_player_to_list']);
            add_action('wp_ajax_spp_remove_player_from_list', [$this, 'ajax_remove_player_from_list']);
            add_action('wp_ajax_spp_update_list_player_notes', [$this, 'ajax_update_list_player_notes']);
        }

        public function enqueue_assets(): void {
            if (!is_user_logged_in()) {
                return;
            }

            $page = get_queried_object();
            $profile = is_singular('player') || get_query_var('spp_action') === 'player_profile';
            $dashboard = $page instanceof WP_Post && (has_shortcode($page->post_content, 'spp_recruiting')
                || has_shortcode($page->post_content, 'spp_recruiting_lists'));
            if (!$profile && !$dashboard) {
                return;
            }

            wp_enqueue_style('spp-dashboard', SPP_PLUGIN_URL . 'assets/css/dashboard.css', [], (string) filemtime(SPP_PLUGIN_DIR . 'assets/css/dashboard.css'));
            if (!$this->rest_coach_permission()) {
                return;
            }
            wp_enqueue_script('spp-recruiting', SPP_PLUGIN_URL . 'assets/js/recruiting.js', [], (string) filemtime(SPP_PLUGIN_DIR . 'assets/js/recruiting.js'), true);
            wp_localize_script('spp-recruiting', 'sppRecruiting', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('spp_recruiting_nonce'),
                'i18n'    => [
                    'added' => __('Added to list!', 'sports-player-platform'),
                    'saved' => __('Notes saved!', 'sports-player-platform'),
                    'removed' => __('Player removed from the list.', 'sports-player-platform'),
                    'copied' => __('Link copied.', 'sports-player-platform'),
                    'copyManually' => __('Link selected. Use your browser’s copy command.', 'sports-player-platform'),
                    'error' => __('Action failed. Please try again.', 'sports-player-platform'),
                ],
            ]);
        }

        public function register_rest_routes(): void {
            register_rest_route('spp/v1', '/recruiting-lists', [
                [
                    'methods'             => 'GET',
                    'callback'            => [$this, 'rest_get_lists'],
                    'permission_callback' => [$this, 'rest_coach_permission'],
                ],
                [
                    'methods'             => 'POST',
                    'callback'            => [$this, 'rest_create_list'],
                    'permission_callback' => [$this, 'rest_coach_permission'],
                ],
            ]);

            register_rest_route('spp/v1', '/recruiting-lists/(?P<id>\d+)/players', [
                'methods'             => 'POST',
                'callback'            => [$this, 'rest_add_player'],
                'permission_callback' => [$this, 'rest_coach_permission'],
            ]);
        }

        public function rest_coach_permission(): bool {
            return self::can_use_lists(get_current_user_id());
        }

        public static function can_use_lists(int $user_id): bool {
            return $user_id > 0 && !SPP_Auth_Verification::is_pending($user_id)
                && (user_can($user_id, 'manage_options')
                    || user_can($user_id, 'create_recruiting_list') && spp_is_member($user_id, 'paid'));
        }

        public static function can_add_player(int $player_id): bool {
            if ($player_id < 1) {
                return false;
            }
            $player = get_post($player_id);
            return $player && $player->post_type === 'player' && $player->post_status === 'publish' && $player->post_password === '';
        }

        public function handle_save_player(): void {
            $player_id = absint($_POST['player_id'] ?? 0);
            check_admin_referer('spp_save_player_' . $player_id);

            if (!current_user_can('view_saved_players') && !current_user_can('manage_options')) {
                wp_die(esc_html__('You cannot save players.', 'sports-player-platform'), '', ['response' => 403]);
            }
            if (!current_user_can('manage_options') && !spp_user_has_membership(get_current_user_id(), 'paid')) {
                wp_die(esc_html__('An active paid Coach or Parent/Guardian plan is required to save players.', 'sports-player-platform'), '', ['response' => 403]);
            }

            if (get_post_status($player_id) !== 'publish' || !spp_can_view_player($player_id)) {
                wp_die(esc_html__('Player profile is unavailable.', 'sports-player-platform'), '', ['response' => 404]);
            }

            if (!$this->save_player(get_current_user_id(), $player_id)) {
                wp_die(esc_html__('Could not save this player.', 'sports-player-platform'), '', ['response' => 500]);
            }

            wp_safe_redirect(spp_page_url('dashboard/shortlist'));
            exit;
        }

        public function create_recruiting_tables(): void {
            if (class_exists('SPP_DB')) {
                SPP_DB::get_instance()->create_tables();
            }
        }

        public function save_player(int $user_id, int $player_id, string $notes = ''): bool {
            global $wpdb;

            $table_name = $wpdb->prefix . 'spp_saved_players';

            return $wpdb->query($wpdb->prepare(
                "INSERT INTO $table_name (user_id, player_id, notes) VALUES (%d, %d, %s)
                 ON DUPLICATE KEY UPDATE id = id",
                $user_id,
                $player_id,
                $notes
            )) !== false;
        }

        public function get_saved_players(int $user_id): array {
            global $wpdb;

            $table_name = $wpdb->prefix . 'spp_saved_players';

            return $wpdb->get_results($wpdb->prepare(
                "SELECT sp.*, p.post_title as player_name
                FROM $table_name sp
                JOIN {$wpdb->posts} p ON sp.player_id = p.ID
                WHERE sp.user_id = %d
                    AND p.post_type = 'player' AND p.post_status = 'publish' AND p.post_password = ''
                ORDER BY sp.saved_at DESC",
                $user_id
            ), ARRAY_A);
        }

        public function remove_saved_player(int $user_id, int $player_id): bool {
            global $wpdb;

            $table_name = $wpdb->prefix . 'spp_saved_players';

            return (bool) $wpdb->delete(
                $table_name,
                [
                    'user_id' => $user_id,
                    'player_id' => $player_id,
                ]
            );
        }

        public function track_profile_view(int $coach_id, int $player_id): void {
            global $wpdb;

            $table_name = $wpdb->prefix . 'spp_player_interest';

            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $table_name WHERE coach_id = %d AND player_id = %d",
                $coach_id,
                $player_id
            ));

            if ($existing) {
                $wpdb->update(
                    $table_name,
                    ['last_viewed' => current_time('mysql')],
                    ['id' => $existing]
                );
            } else {
                $wpdb->insert(
                    $table_name,
                    [
                        'coach_id' => $coach_id,
                        'player_id' => $player_id,
                    ]
                );
            }
        }

        public function update_player_status(int $coach_id, int $player_id, string $status, string $notes = ''): bool {
            global $wpdb;

            if (!in_array($status, ['interested', 'contacted', 'under_consideration', 'scouted', 'committed'])) {
                return false;
            }

            $table_name = $wpdb->prefix . 'spp_player_interest';

            return (bool) $wpdb->update(
                $table_name,
                [
                    'status' => $status,
                    'notes' => $notes,
                    'last_viewed' => current_time('mysql'),
                ],
                [
                    'coach_id' => $coach_id,
                    'player_id' => $player_id,
                ]
            );
        }

        public function create_recruiting_list(int $coach_id, string $name, string $description = '', string $sport = '', int $is_private = 1): int {
            $name = sanitize_text_field($name);
            $sport = sanitize_text_field($sport);
            if ($name === '' || mb_strlen($name) > 255 || mb_strlen($sport) > 100) {
                return 0;
            }

            $list_id = 0;
            SPP_DB::with_lock(
                'recruiting-user-' . $coach_id,
                function () use ($coach_id, $name, $description, $sport, $is_private, &$list_id): bool {
                    global $wpdb;
                    if (!self::can_use_lists($coach_id)) {
                        return false;
                    }
                    if (!user_can($coach_id, 'manage_options')) {
                        $plan = spp_get_user_membership($coach_id);
                        if (($plan['status'] ?? '') !== 'active'
                            || !in_array($plan['type'], ['monthly', 'annual'], true)) {
                            return false;
                        }
                        if ($plan['type'] === 'monthly') {
                            $active_count = $wpdb->get_var($wpdb->prepare(
                                'SELECT COUNT(*) FROM %i WHERE is_active = 1 AND (coach_user_id = %d OR (coach_user_id IS NULL AND coach_id = %d))',
                                $wpdb->prefix . 'spp_recruiting_lists',
                                $coach_id,
                                $coach_id
                            ));
                            if ($active_count === null || (int) $active_count >= 5) {
                                return false;
                            }
                        }
                    }
                    $saved = $wpdb->insert(
                        $wpdb->prefix . 'spp_recruiting_lists',
                        [
                            'coach_id'    => $coach_id,
                            'coach_user_id' => $coach_id,
                            'name'        => $name,
                            'list_name'   => $name,
                            'description' => sanitize_textarea_field($description),
                            'sport'       => $sport,
                            'is_private'  => $is_private ? 1 : 0,
                        ],
                        ['%d', '%d', '%s', '%s', '%s', '%s', '%d']
                    );
                    $list_id = $saved ? (int) $wpdb->insert_id : 0;
                    return $list_id > 0;
                }
            );
            return $list_id;
        }

        public function get_recruiting_lists(int $coach_id): array {
            global $wpdb;

            if (!self::can_use_lists($coach_id)) {
                return [];
            }
            $table = $wpdb->prefix . 'spp_recruiting_lists';
            $players = $wpdb->prefix . 'spp_recruiting_players';
            $lists = $wpdb->get_results($wpdb->prepare(
                "SELECT l.id, l.coach_id, l.coach_user_id, l.name, l.list_name, l.description, l.sport, l.is_private,
                    l.created_at, l.updated_at, l.is_active, COALESCE(NULLIF(l.list_name, ''), l.name) AS display_name,
                    (SELECT COUNT(*) FROM {$players} rp INNER JOIN {$wpdb->posts} p ON p.ID = rp.player_id
                     WHERE rp.list_id = l.id AND p.post_type = 'player' AND p.post_status = 'publish'
                       AND p.post_password = '') AS player_count
                 FROM {$table} l
                 WHERE (l.coach_user_id = %d OR (l.coach_user_id IS NULL AND l.coach_id = %d))
                    AND l.is_active = 1
                 ORDER BY l.created_at DESC, l.id DESC",
                $coach_id,
                $coach_id
            ), ARRAY_A) ?: [];

            foreach ($lists as $index => $list) {
                $lists[$index]['name'] = $list['display_name'];
                unset($lists[$index]['display_name']);
            }
            return $lists;
        }

        public function add_player_to_list(int $list_id, int $player_id, int $coach_id, string $notes = ''): bool {
            global $wpdb;

            if (!$this->coach_owns_list($coach_id, $list_id) || !self::can_add_player($player_id)) {
                return false;
            }

            $table = $wpdb->prefix . 'spp_recruiting_players';
            return false !== $wpdb->query($wpdb->prepare(
                "INSERT INTO {$table} (list_id, player_id, added_by, notes)
                 VALUES (%d, %d, %d, %s) ON DUPLICATE KEY UPDATE id = id",
                $list_id,
                $player_id,
                $coach_id,
                sanitize_textarea_field($notes)
            ));
        }

        public function remove_player_from_list(int $list_id, int $player_id, int $coach_id): bool {
            global $wpdb;

            if (!$this->coach_owns_list($coach_id, $list_id)) {
                return false;
            }

            return (bool) $wpdb->delete($wpdb->prefix . 'spp_recruiting_players', [
                'list_id'   => $list_id,
                'player_id' => $player_id,
            ]);
        }

        public function update_list_player_notes(int $list_id, int $player_id, int $coach_id, string $notes): bool {
            global $wpdb;

            if (!$this->coach_owns_list($coach_id, $list_id) || !self::can_add_player($player_id)) {
                return false;
            }

            $table = $wpdb->prefix . 'spp_recruiting_players';
            $entry_id = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$table} WHERE list_id = %d AND player_id = %d",
                $list_id,
                $player_id
            ));
            if (!$entry_id) {
                return false;
            }
            return false !== $wpdb->update(
                $table,
                ['notes' => sanitize_textarea_field($notes)],
                ['id' => $entry_id],
                ['%s'],
                ['%d']
            );
        }

        public function get_list_players(int $list_id, int $coach_id): array {
            if (!$this->coach_owns_list($coach_id, $list_id)) {
                return [];
            }
            return $this->list_players($list_id, true);
        }

        private function list_players(int $list_id, bool $include_notes): array {
            global $wpdb;

            $table = $wpdb->prefix . 'spp_recruiting_players';
            $fields = $include_notes ? 'rp.*' : 'rp.player_id';
            return $wpdb->get_results($wpdb->prepare(
                "SELECT $fields, p.post_title AS player_name
                 FROM {$table} rp
                 INNER JOIN {$wpdb->posts} p ON rp.player_id = p.ID
                 WHERE rp.list_id = %d AND p.post_type = 'player' AND p.post_status = 'publish'
                    AND p.post_password = ''
                 ORDER BY rp.sort_order ASC, rp.created_at DESC, rp.id DESC",
                $list_id
            ), ARRAY_A) ?: [];
        }

        public function coach_owns_list(int $coach_id, int $list_id): bool {
            global $wpdb;

            if ($list_id < 1 || !self::can_use_lists($coach_id)) {
                return false;
            }
            $table = $wpdb->prefix . 'spp_recruiting_lists';
            return (bool) $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$table} WHERE id = %d AND (coach_user_id = %d OR (coach_user_id IS NULL AND coach_id = %d)) AND is_active = 1",
                $list_id,
                $coach_id,
                $coach_id
            ));
        }

        /**
         * Count distinct coaches who viewed the profile in the site's calendar month.
         */
        public function get_coach_views_count(int $player_id): int {
            global $wpdb;
            $table = $wpdb->prefix . 'spp_player_views';
            $month = current_datetime()->modify('first day of this month')->setTime(0, 0);

            return (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT viewer_id) FROM {$table}
                 WHERE player_id = %d AND viewer_role = 'spp_coach'
                    AND viewed_at >= FROM_UNIXTIME(%d) AND viewed_at < FROM_UNIXTIME(%d)",
                $player_id,
                $month->getTimestamp(),
                $month->modify('+1 month')->getTimestamp()
            ));
        }

        public function ajax_create_list(): void {
            check_ajax_referer('spp_recruiting_nonce', 'nonce');
            if (!$this->rest_coach_permission()) {
                wp_send_json_error(['message' => __('Unauthorized.', 'sports-player-platform')], 403);
            }

            $coach_id = get_current_user_id();
            $name     = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
            if ($name === '') {
                wp_send_json_error(['message' => __('List name is required.', 'sports-player-platform')], 400);
            }
            $sport = SPP_Dashboard::request_value('sport');
            if (mb_strlen($name) > 255 || mb_strlen($sport) > 100) {
                wp_send_json_error(['message' => __('The list name or sport is too long.', 'sports-player-platform')], 400);
            }

            $list_id = $this->create_recruiting_list(
                $coach_id,
                $name,
                (string) wp_unslash($_POST['description'] ?? ''),
                $sport,
                isset($_POST['is_private']) ? (int) !empty($_POST['is_private']) : 1
            );

            if (!$list_id) {
                wp_send_json_error(['message' => __('Creating recruiting lists requires an active paid plan with an available list slot.', 'sports-player-platform')], 403);
            }
            wp_send_json_success(['list_id' => $list_id]);
        }

        public function ajax_add_player_to_list(): void {
            check_ajax_referer('spp_recruiting_nonce', 'nonce');
            if (!$this->rest_coach_permission()) {
                wp_send_json_error(['message' => __('Unauthorized.', 'sports-player-platform')], 403);
            }

            $list_id   = absint($_POST['list_id'] ?? 0);
            $player_id = absint($_POST['player_id'] ?? 0);
            $notes     = sanitize_textarea_field(wp_unslash($_POST['notes'] ?? ''));

            if (!$list_id || !$player_id) {
                wp_send_json_error(['message' => __('Invalid list or player.', 'sports-player-platform')], 400);
            }

            $ok = $this->add_player_to_list($list_id, $player_id, get_current_user_id(), $notes);
            $ok ? wp_send_json_success(['message' => __('Player added to list.', 'sports-player-platform')])
                : wp_send_json_error(['message' => __('Could not add player to list.', 'sports-player-platform')], 400);
        }

        public function ajax_remove_player_from_list(): void {
            check_ajax_referer('spp_recruiting_nonce', 'nonce');
            if (!$this->rest_coach_permission()) {
                wp_send_json_error(['message' => __('Unauthorized.', 'sports-player-platform')], 403);
            }

            $list_id   = absint($_POST['list_id'] ?? 0);
            $player_id = absint($_POST['player_id'] ?? 0);
            $ok        = $this->remove_player_from_list($list_id, $player_id, get_current_user_id());
            $ok ? wp_send_json_success() : wp_send_json_error(['message' => __('Failed to remove player.', 'sports-player-platform')], 400);
        }

        public function ajax_update_list_player_notes(): void {
            check_ajax_referer('spp_recruiting_nonce', 'nonce');
            if (!$this->rest_coach_permission()) {
                wp_send_json_error(['message' => __('Unauthorized.', 'sports-player-platform')], 403);
            }

            $list_id   = absint($_POST['list_id'] ?? 0);
            $player_id = absint($_POST['player_id'] ?? 0);
            $notes     = sanitize_textarea_field(wp_unslash($_POST['notes'] ?? ''));
            $ok        = $this->update_list_player_notes($list_id, $player_id, get_current_user_id(), $notes);
            $ok ? wp_send_json_success(['message' => __('Notes saved!', 'sports-player-platform')])
                : wp_send_json_error(['message' => __('Failed to save notes.', 'sports-player-platform')], 400);
        }

        public function handle_export_csv(): void {
            check_admin_referer('spp_export_list_nonce');
            $list_id = absint($_GET['list_id'] ?? 0);
            $coach_id = get_current_user_id();
            if (!$this->coach_owns_list($coach_id, $list_id)) {
                wp_die(esc_html__('Recruiting list is unavailable.', 'sports-player-platform'), '', ['response' => 403]);
            }
            $players = $this->get_list_players($list_id, $coach_id);

            nocache_headers();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=recruiting-list-' . $list_id . '.csv');

            $out = fopen('php://output', 'w');
            fputcsv($out, ['Player Name', 'Sport', 'Position', 'School', 'Graduation Year', 'Notes'], ',', '"', '');
            foreach ($players as $p) {
                $pid = (int) $p['player_id'];
                $cells = [
                    $p['player_name'],
                    get_post_meta($pid, 'sport', true),
                    SPP_Player_Profile::get($pid, 'playing_position'),
                    get_post_meta($pid, 'school', true),
                    get_post_meta($pid, 'graduation_year', true),
                    $p['notes'] ?? '',
                ];
                $cells = array_map(static function ($value): string {
                    $text = is_scalar($value) ? (string) $value : '';
                    return preg_match('/^[\t\r\n]|^[\s\p{Z}\x{FEFF}]*[=+@-]/u', $text) ? "'" . $text : $text;
                }, $cells);
                fputcsv($out, $cells, ',', '"', '');
            }
            fclose($out);
            exit;
        }

        public function rest_get_lists(): WP_REST_Response {
            return new WP_REST_Response($this->get_recruiting_lists(get_current_user_id()), 200);
        }

        public function rest_create_list(WP_REST_Request $request): WP_REST_Response {
            $name = sanitize_text_field((string) $request->get_param('name'));
            if ($name === '') {
                return new WP_REST_Response(['error' => 'List name required'], 400);
            }
            $id = $this->create_recruiting_list(
                get_current_user_id(),
                $name,
                (string) $request->get_param('description'),
                (string) $request->get_param('sport'),
                $request->get_param('is_private') !== null ? (int) $request->get_param('is_private') : 1
            );
            return $id
                ? new WP_REST_Response(['id' => $id], 201)
                : new WP_REST_Response(['error' => __('Creating recruiting lists requires an active paid plan with an available list slot.', 'sports-player-platform')], 403);
        }

        public function rest_add_player(WP_REST_Request $request): WP_REST_Response {
            $list_id   = absint($request['id']);
            $player_id = absint($request->get_param('player_id'));
            $notes     = sanitize_textarea_field((string) $request->get_param('notes'));
            $ok        = $this->add_player_to_list($list_id, $player_id, get_current_user_id(), $notes);
            return new WP_REST_Response(['success' => $ok], $ok ? 200 : 400);
        }

        /**
         * Render [spp_recruiting] coach dashboard shortcode.
         */
        public function render_recruiting_dashboard(): string {
            if (!is_user_logged_in()) {
                return '<div class="spp-notice spp-notice-error"><p>' . esc_html__('Please log in to access Recruiting Lists.', 'sports-player-platform') . '</p></div>';
            }
            if (!current_user_can('create_recruiting_list') && !current_user_can('manage_options')) {
                return SPP_Dashboard::restricted_notice(
                    'recruiting',
                    __('Recruiting Lists are available for Coach accounts', 'sports-player-platform'),
                    __('Use your shortlist, profile tools, and messages from the dashboard. Recruiting list creation is reserved for eligible Coach accounts.', 'sports-player-platform')
                );
            }

            $can_use_lists   = $this->rest_coach_permission();
            $coach_id       = get_current_user_id();
            $lists          = $this->get_recruiting_lists($coach_id);
            $active_list_id = isset($_GET['list_id']) && is_string($_GET['list_id']) ? absint($_GET['list_id']) : (int) ($lists[0]['id'] ?? 0);
            $active_list    = null;
            foreach ($lists as $l) {
                if ((int) $l['id'] === $active_list_id) {
                    $active_list = $l;
                    break;
                }
            }
            $list_players = $active_list ? $this->get_list_players($active_list_id, $coach_id) : [];
            $share_link = $active_list ? $this->get_share_link($active_list_id, $coach_id) : '';
            $share_notice = isset($_GET['spp_share_notice']) && is_string($_GET['spp_share_notice']) ? sanitize_key(wp_unslash($_GET['spp_share_notice'])) : '';

            $template_path = SPP_PLUGIN_DIR . 'templates/dashboard/recruiting.php';
            if (!file_exists($template_path)) {
                return '';
            }

            $active_tab = 'recruiting';
            ob_start();
            include $template_path;
            return (string) ob_get_clean();
        }

        public function render_recruiting_lists(): string {
            return $this->render_recruiting_dashboard();
        }
    }}
