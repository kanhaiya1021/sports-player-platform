<?php
/**
 * Opt-in, revocable links for recruiting lists.
 *
 * @package Sports_Player_Platform
 */

if (!defined('ABSPATH')) {
    exit;
}

trait SPP_Recruiting_Sharing {

    private const SHARE_QUERY_ARG = 'spp_recruiting_share';

    private function share_record(int $list_id): ?array {
        global $wpdb;

        return $wpdb->get_row($wpdb->prepare(
            "SELECT id, COALESCE(coach_user_id, coach_id) AS owner_id,
                    COALESCE(NULLIF(list_name, ''), name) AS name, sport, share_key
             FROM %i WHERE id = %d AND is_active = 1 AND share_key IS NOT NULL",
            $wpdb->prefix . 'spp_recruiting_lists',
            $list_id
        ), ARRAY_A);
    }

    private function share_signature(array $list): string {
        return hash_hmac('sha256', $list['id'] . ':' . $list['owner_id'] . ':' . $list['share_key'], wp_salt('auth'));
    }

    private function get_share_link(int $list_id, int $coach_id): string {
        $list = $this->share_record($list_id);
        if (!$list || (int) $list['owner_id'] !== $coach_id) {
            return '';
        }

        return add_query_arg(self::SHARE_QUERY_ARG, $list_id . '.' . $this->share_signature($list), home_url('/'));
    }

    public function handle_share_action(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            wp_die(esc_html__('Method not allowed.', 'sports-player-platform'), '', ['response' => 405]);
        }

        $list_id = (int) filter_var(SPP_Dashboard::request_value('list_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $operation = SPP_Dashboard::request_value('share_operation');
        if (!$list_id || !in_array($operation, ['create', 'revoke'], true)) {
            wp_die(esc_html__('Invalid sharing request.', 'sports-player-platform'), '', ['response' => 400]);
        }
        check_admin_referer('spp_recruiting_share_' . $list_id);

        $coach_id = get_current_user_id();
        if (!$this->coach_owns_list($coach_id, $list_id)) {
            wp_die(esc_html__('Recruiting list is unavailable.', 'sports-player-platform'), '', ['response' => 403]);
        }

        global $wpdb;
        $set = 'share_key = NULL';
        $args = [$wpdb->prefix . 'spp_recruiting_lists'];
        if ($operation === 'create') {
            // A duplicate submission keeps the same link until the owner revokes it.
            $set = 'share_key = COALESCE(share_key, %s)';
            $args[] = bin2hex(random_bytes(32));
        }
        $changed = $wpdb->query($wpdb->prepare(
            "UPDATE %i SET $set WHERE id = %d AND is_active = 1
             AND (coach_user_id = %d OR (coach_user_id IS NULL AND coach_id = %d))",
            [...$args, $list_id, $coach_id, $coach_id]
        ));

        wp_safe_redirect(add_query_arg([
            'list_id' => $list_id,
            'spp_share_notice' => $changed === false ? 'error' : $operation,
        ], spp_page_url('dashboard/recruiting')), 303);
        exit;
    }

    public function render_shared_list(): void {
        if (!isset($_GET[self::SHARE_QUERY_ARG])) {
            return;
        }

        nocache_headers();
        header('Cache-Control: private, no-store, max-age=0');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow, noarchive');

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            header('Allow: GET, HEAD');
            status_header(405);
            exit;
        }

        $value = $_GET[self::SHARE_QUERY_ARG];
        $shared_list = null;
        if (is_string($value) && preg_match('/\A([1-9][0-9]{0,18})\.([a-f0-9]{64})\z/', $value, $parts)) {
            $list_id = filter_var($parts[1], FILTER_VALIDATE_INT);
            $list = $list_id ? $this->share_record($list_id) : null;
            if ($list && hash_equals($this->share_signature($list), $parts[2]) && self::can_use_lists((int) $list['owner_id'])) {
                // The public view receives only display fields, never owner or key data.
                $shared_list = ['name' => $list['name'], 'sport' => (string) $list['sport']];
            }
        }

        status_header($shared_list ? 200 : 404);
        header('Content-Type: text/html; charset=' . get_option('blog_charset'));
        if ($method === 'GET') {
            $players = $shared_list ? $this->list_players($list_id, false) : [];
            require SPP_PLUGIN_DIR . 'templates/player/shared-recruiting-list.php';
        }
        exit;
    }
}
