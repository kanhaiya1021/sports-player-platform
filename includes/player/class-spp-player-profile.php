<?php
/**
 * Player profile metadata shared by the editor and profile readers.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class SPP_Player_Profile {

    public const MAX_SEASON_ROWS = 30;

    public const MAX_ROSTER = 50;

    private static string $last_error = '';

    /** Re-entrant roster save lock depth for the current database connection. */
    private static int $roster_lock_depth = 0;
    /** @var array<int, true> Post metadata refreshed under the current outer roster lock. */
    private static array $refreshed_roster_meta = [];

    public const STAT_SPORT_ALIASES = [
        'cricket' => 'cricket',
        'football' => 'football',
        'soccer' => 'football',
        'football / soccer' => 'football',
        'association football' => 'football',
        'basketball' => 'basketball',
    ];

    private const LEGACY_KEYS = [
        'playing_position' => 'player_position',
        'height' => 'player_height',
        'weight' => 'player_weight',
    ];

    private const PRIVATE_META_KEYS = [
        'linked_player_account' => '_spp_linked_player_account',
        'stats_verification_url' => '_spp_stats_verification_url',
        'recruiting_contact' => '_spp_recruiting_contact',
    ];

    public static function sections(): array {
        return [
            'personal' => [
                'title' => __('Personal Details', 'sports-player-platform'),
                'fields' => [
                    'location' => ['label' => __('Location', 'sports-player-platform'), 'public' => true, 'hint' => __('City and state or country', 'sports-player-platform')],
                    'date_of_birth' => ['label' => __('Date of Birth', 'sports-player-platform'), 'type' => 'date'],
                ],
            ],
            'athletic' => [
                'title' => __('Athletic Details', 'sports-player-platform'),
                'fields' => [
                    'sport' => ['label' => __('Primary Sport', 'sports-player-platform'), 'public' => true],
                    'playing_position' => ['label' => __('Playing Position', 'sports-player-platform'), 'public' => true],
                    'secondary_position' => ['label' => __('Secondary Position', 'sports-player-platform'), 'public' => true],
                    'dominant_side' => ['label' => __('Dominant Hand / Foot', 'sports-player-platform'), 'type' => 'select', 'public' => true, 'options' => [
                        'right' => __('Right', 'sports-player-platform'),
                        'left' => __('Left', 'sports-player-platform'),
                        'both' => __('Both', 'sports-player-platform'),
                    ]],
                    'club' => ['label' => __('Club / Team', 'sports-player-platform'), 'public' => true],
                    'player_jersey' => ['label' => __('Jersey Number', 'sports-player-platform'), 'public' => true],
                    'height' => ['label' => __('Height (cm)', 'sports-player-platform'), 'type' => 'decimal', 'max' => 300, 'public' => true],
                    'weight' => ['label' => __('Weight (kg)', 'sports-player-platform'), 'type' => 'decimal', 'max' => 700, 'public' => true],
                    'athletic_stats' => ['label' => __('Athletic Stats', 'sports-player-platform'), 'type' => 'textarea', 'public' => true, 'hint' => __('Add season, competition and results where applicable.', 'sports-player-platform')],
                ],
            ],
            'seasons' => [
                'title' => __('Teams & Season Stats', 'sports-player-platform'),
                'fields' => [
                    'team_seasons' => ['label' => __('Team History', 'sports-player-platform'), 'type' => 'teams', 'public' => true],
                    'season_stats' => ['label' => __('Season Stats', 'sports-player-platform'), 'type' => 'stats', 'public' => true],
                ],
            ],
            'academic' => [
                'title' => __('Academic Details & Achievements', 'sports-player-platform'),
                'fields' => [
                    'school' => ['label' => __('School / College', 'sports-player-platform'), 'public' => true],
                    'graduation_year' => ['label' => __('Graduation Year', 'sports-player-platform'), 'type' => 'year', 'public' => true],
                    'gpa' => ['label' => __('GPA', 'sports-player-platform'), 'hint' => __('Include the scale, for example 3.8 / 4.0.', 'sports-player-platform')],
                    'sat_act_scores' => ['label' => __('SAT / ACT Scores', 'sports-player-platform')],
                    'awards' => ['label' => __('Awards & Achievements', 'sports-player-platform'), 'type' => 'textarea', 'public' => true, 'hint' => __('Enter one award per line. Add a colon after the title to include a description.', 'sports-player-platform')],
                ],
            ],
            'media' => [
                'title' => __('Player Media', 'sports-player-platform'),
                'fields' => [
                    'avatar_url' => ['label' => __('Profile Photo URL', 'sports-player-platform'), 'type' => 'url', 'public' => true, 'hint' => __('Optional fallback for the featured image.', 'sports-player-platform')],
                    'image_gallery' => ['label' => __('Photo Gallery', 'sports-player-platform'), 'type' => 'urls', 'public' => true],
                    'videos_highlights' => ['label' => __('Highlight Videos', 'sports-player-platform'), 'type' => 'urls', 'public' => true],
                    'highlight_poster_url' => ['label' => __('Highlight Video Cover Image URL', 'sports-player-platform'), 'type' => 'url', 'public' => true],
                    'social_media' => ['label' => __('Social Profiles', 'sports-player-platform'), 'type' => 'urls', 'public' => true],
                ],
            ],
            'recruiting' => [
                'title' => __('Recruiting', 'sports-player-platform'),
                'fields' => [
                    'recruiting_status' => ['label' => __('Recruiting Status', 'sports-player-platform'), 'type' => 'select', 'public' => true, 'options' => [
                        'open' => __('Open to offers', 'sports-player-platform'),
                        'committed' => __('Committed', 'sports-player-platform'),
                        'unavailable' => __('Unavailable', 'sports-player-platform'),
                    ]],
                    'preferred_location' => ['label' => __('Preferred Location', 'sports-player-platform'), 'public' => true],
                    'competition_level' => ['label' => __('Preferred Competition Level', 'sports-player-platform'), 'public' => true],
                    'recruiting_info' => ['label' => __('Recruiting Notes', 'sports-player-platform'), 'type' => 'textarea'],
                ],
            ],
            'administration' => [
                'title' => __('Account & Private Contact', 'sports-player-platform'),
                'fields' => [
                    'linked_player_account' => ['label' => __('Linked Player Account', 'sports-player-platform'), 'type' => 'account', 'admin_only' => true],
                    'stats_verification_url' => ['label' => __('Stats Verification Source', 'sports-player-platform'), 'type' => 'url', 'admin_only' => true],
                    'recruiting_contact' => ['label' => __('Recruiting Contact', 'sports-player-platform'), 'type' => 'contact', 'admin_only' => true],
                ],
            ],
        ];
    }

    public static function stat_sports(): array {
        return [
            'cricket' => ['label' => __('Cricket', 'sports-player-platform'), 'metrics' => [
                'matches' => __('Matches', 'sports-player-platform'),
                'runs' => __('Runs', 'sports-player-platform'),
                'wickets' => __('Wickets', 'sports-player-platform'),
            ]],
            'football' => ['label' => __('Football / Soccer', 'sports-player-platform'), 'metrics' => [
                'appearances' => __('Appearances', 'sports-player-platform'),
                'goals' => __('Goals', 'sports-player-platform'),
                'assists' => __('Assists', 'sports-player-platform'),
            ]],
            'basketball' => ['label' => __('Basketball', 'sports-player-platform'), 'metrics' => [
                'games' => __('Games', 'sports-player-platform'),
                'points' => __('Points', 'sports-player-platform'),
                'rebounds' => __('Rebounds', 'sports-player-platform'),
                'assists' => __('Assists', 'sports-player-platform'),
                'steals' => __('Steals', 'sports-player-platform'),
            ]],
            'other' => ['label' => __('Other Sport', 'sports-player-platform'), 'metrics' => [
                'appearances' => __('Appearances', 'sports-player-platform'),
            ]],
        ];
    }

    public static function stat_sport(string $sport): string {
        return self::STAT_SPORT_ALIASES[strtolower(trim($sport))] ?? 'other';
    }

    public static function fields(): array {
        static $fields = null;
        return $fields ??= array_merge(...array_column(self::sections(), 'fields'));
    }

    public static function get(int $post_id, string $key) {
        if (isset(self::LEGACY_KEYS[$key]) && !metadata_exists('post', $post_id, $key)) {
            $key = self::LEGACY_KEYS[$key];
        }

        $value = get_post_meta($post_id, self::PRIVATE_META_KEYS[$key] ?? $key, true);
        if (in_array($key, ['team_seasons', 'season_stats'], true)
            && is_array($value) && isset($value['rows']) && is_array($value['rows'])) {
            return $value['rows'];
        }

        return $value;
    }

    /** @return array<int, array<string, mixed>> */
    public static function team_rows(int $post_id): array {
        self::refresh_roster_meta($post_id);
        $value = get_post_meta($post_id, 'team_seasons', true);
        if (is_array($value) && isset($value['rows']) && is_array($value['rows'])) {
            $value = $value['rows'];
        }

        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    /** @param array<int, array<string, mixed>> $rows */
    private static function current_team_from_rows(array $rows): int {
        foreach ($rows as $row) {
            if (empty($row['current'])) {
                continue;
            }
            $team_id = (int) ($row['team_id'] ?? 0);
            if ($team_id > 0) {
                return $team_id;
            }
        }

        return 0;
    }

    /**
     * Return the player's current team, including legacy team_id links when no
     * current season row exists.
     */
    public static function current_team_id(int $post_id): int {
        $current = self::current_team_from_rows(self::team_rows($post_id));
        if ($current > 0) {
            return $current;
        }

        return max(0, (int) get_post_meta($post_id, 'team_id', true));
    }

    /**
     * Whether a team still has room for another player. Managed rosters use the
     * stored order, which is also what the public roster displays.
     */
    public static function team_has_capacity(int $team_id, int $player_id = 0): bool {
        $team_id = absint($team_id);
        if ($team_id < 1) {
            return false;
        }

        self::refresh_roster_meta($team_id);
        if (metadata_exists('post', $team_id, '_spp_roster_managed')) {
            $order = array_values(array_unique(array_filter(array_map(
                'absint',
                (array) get_post_meta($team_id, '_spp_roster_order', true)
            ))));
            if ($player_id > 0 && in_array($player_id, $order, true)) {
                return true;
            }

            return count($order) < self::MAX_ROSTER;
        }

        $roster = self::team_roster($team_id);
        if ($player_id > 0) {
            $roster = array_values(array_filter($roster, static fn ($id) => (int) $id !== $player_id));
        }

        return count($roster) < self::MAX_ROSTER;
    }

    /**
     * Mark one team as the player's sole current team while preserving every
     * historical row. When the same team has several rows, only one is current.
     *
     * @param array<int, array<string, mixed>> $rows Current team history rows.
     * @return array<int, array<string, mixed>>|\WP_Error
     */
    public static function prepare_current_team(array $rows, int $team_id) {
        $team_id = absint($team_id);
        if ($team_id < 1) {
            return new \WP_Error('spp_invalid_team', __('Choose a valid team.', 'sports-player-platform'));
        }

        $rows = array_values(array_filter($rows, 'is_array'));
        $year = (string) wp_date('Y');
        $matches = [];
        $chosen = null;
        foreach ($rows as $index => $row) {
            $rows[$index]['current'] = false;
            if ((int) ($row['team_id'] ?? 0) !== $team_id) {
                continue;
            }

            $matches[] = $index;
            if ($chosen === null && trim((string) ($row['season'] ?? '')) === $year) {
                $chosen = $index;
            }
        }

        if ($matches) {
            $rows[$chosen ?? end($matches)]['current'] = true;
            return $rows;
        }

        if (count($rows) >= self::MAX_SEASON_ROWS) {
            return new \WP_Error(
                'spp_team_history_full',
                sprintf(
                    /* translators: %d: maximum number of team history rows. */
                    __('This player already has the maximum of %d team history rows, so the new team assignment could not be saved.', 'sports-player-platform'),
                    self::MAX_SEASON_ROWS
                )
            );
        }

        $rows[] = ['team_id' => $team_id, 'season' => $year, 'current' => true];
        return $rows;
    }

    /**
     * @param array<int, array<string, mixed>> $rows Current team history rows.
     * @return array<int, array<string, mixed>>
     */
    public static function prepare_remove_team(array $rows, int $team_id): array {
        $team_id = absint($team_id);
        foreach ($rows as $index => $row) {
            if (is_array($row) && (int) ($row['team_id'] ?? 0) === $team_id) {
                $rows[$index]['current'] = false;
            }
        }

        return array_values(array_filter($rows, 'is_array'));
    }

    /** Human-readable reason for the last failed team-history save. */
    public static function last_error(): string {
        return self::$last_error;
    }

    /**
     * Acquire the site-scoped roster write lock. The lock is re-entrant within
     * one request so a Team batch save does not acquire it again for every
     * player write. Returns false when another request holds it past the
     * timeout.
     */
    public static function acquire_roster_lock( ?int $timeout = null ): bool {
        global $wpdb;

        if ( self::$roster_lock_depth > 0 ) {
            self::$roster_lock_depth++;
            return true;
        }

        $timeout = null === $timeout ? (int) apply_filters( 'spp_roster_lock_timeout', 5 ) : $timeout;
        $timeout = max( 1, $timeout );
        $acquired = (int) $wpdb->get_var( $wpdb->prepare(
            'SELECT GET_LOCK(%s, %d)',
            self::roster_lock_name(),
            $timeout
        ) );

        if ( 1 !== $acquired ) {
            return false;
        }

        self::$roster_lock_depth = 1;
        self::$refreshed_roster_meta = [];
        return true;
    }

    /** Release one level of the roster write lock. */
    public static function release_roster_lock(): void {
        global $wpdb;

        if ( self::$roster_lock_depth < 1 ) {
            return;
        }

        self::$roster_lock_depth--;
        if ( self::$roster_lock_depth > 0 ) {
            return;
        }

        self::$refreshed_roster_meta = [];
        $wpdb->get_var( $wpdb->prepare(
            'SELECT RELEASE_LOCK(%s)',
            self::roster_lock_name()
        ) );
    }

    /**
     * A request may have cached metadata before waiting for the roster lock.
     * Invalidate each relevant post once, so nested saves see current writes
     * without having to flush unrelated WordPress cache entries.
     */
    private static function refresh_roster_meta(int $post_id): void {
        if (self::$roster_lock_depth > 0 && !isset(self::$refreshed_roster_meta[$post_id])) {
            wp_cache_delete($post_id, 'post_meta');
            self::$refreshed_roster_meta[$post_id] = true;
        }
    }

    /** Visible retry message used when the shared roster lock times out. */
    public static function roster_lock_error(): string {
        return __( 'Another roster update is still being saved. Please wait a moment and try again. No roster changes were saved.', 'sports-player-platform' );
    }

    /** MySQL advisory lock shared by every roster writer on this site. */
    private static function roster_lock_name(): string {
        global $wpdb;
        $database = defined( 'DB_NAME' ) ? DB_NAME : '';
        return 'spp_roster_' . md5( $database . ':' . $wpdb->prefix );
    }

    /**
     * Fingerprint the roster order currently shown in the Team editor. A save
     * compares its rendered fingerprint against this value while holding the
     * roster lock, so an older tab cannot overwrite a newer order or membership.
     */
    public static function team_roster_fingerprint( int $team_id ): string {
        $team_id = absint( $team_id );
        if ( $team_id < 1 ) {
            return '';
        }

        self::refresh_roster_meta( $team_id );
        if ( metadata_exists( 'post', $team_id, '_spp_roster_managed' ) ) {
            $order = array_values( array_unique( array_filter( array_map(
                'absint',
                (array) get_post_meta( $team_id, '_spp_roster_order', true )
            ) ) ) );
            return hash( 'sha256', 'managed:' . implode( ',', $order ) );
        }

        $roster = array_values( array_map( 'absint', self::team_roster( $team_id ) ) );
        return hash( 'sha256', 'derived:' . implode( ',', $roster ) );
    }

    /**
     * Persist team history, reconcile the legacy current-team pointer and keep
     * managed team rosters in sync. All mutated meta is snapshotted so a failed
     * write can be rolled back instead of leaving a partially updated roster.
     */
    public static function save_team_rows(int $post_id, array $rows, bool $enforce_capacity = true): bool {
        self::$last_error = '';
        $post_id = absint($post_id);
        if ($post_id < 1) {
            self::$last_error = __('The player could not be saved because the player record is invalid.', 'sports-player-platform');
            return false;
        }

        if (!self::acquire_roster_lock()) {
            self::$last_error = self::roster_lock_error();
            return false;
        }

        try {
            // Re-read all current state after the lock is held so a concurrent
            // editor cannot change capacity or membership between the check
            // and the writes.
            $rows = array_values(array_filter($rows, 'is_array'));
            $previous_rows = self::team_rows($post_id);
            $legacy_team = max(0, (int) get_post_meta($post_id, 'team_id', true));
            $previous_current = self::current_team_from_rows($previous_rows) ?: $legacy_team;
            $current = self::current_team_from_rows($rows);

            if ($enforce_capacity && $current > 0 && !self::team_has_capacity($current, $post_id)) {
                self::$last_error = sprintf(
                    /* translators: %d: maximum number of roster players. */
                    __('This player could not be assigned because the team already has the maximum of %d roster players. Remove a player from that team and try again.', 'sports-player-platform'),
                    self::MAX_ROSTER
                );
                return false;
            }

            $snapshot = self::snapshot_roster_state([$post_id], [$current, $previous_current]);
            $ok = self::write_post_meta($post_id, 'team_seasons', $rows);

            if ($ok) {
                if ($current > 0) {
                    $ok = self::write_post_meta($post_id, 'team_id', $current);
                } elseif ($legacy_team > 0 && $previous_current === $legacy_team) {
                    $ok = self::delete_post_meta_key($post_id, 'team_id');
                }
            }

            if ($ok) {
                $ok = self::sync_managed_roster_membership($post_id, $current);
            }

            if (!$ok) {
                $restored = self::restore_roster_state($snapshot);
                self::$last_error = $restored
                    ? __('The team history could not be saved because a database write failed. All changes were rolled back.', 'sports-player-platform')
                    : __('The team history could not be saved because a database write failed and automatic rollback also failed. Some changes may have been applied; review the player and team rosters.', 'sports-player-platform');
                return false;
            }

            return true;
        } finally {
            self::release_roster_lock();
        }
    }

    /**
     * Save a managed team roster order. Used by the Team editor after all
     * player assignments have been applied.
     *
     * @param int[] $order Player IDs in public display order.
     */
    public static function save_team_roster_order(int $team_id, array $order): bool {
        $team_id = absint($team_id);
        if ($team_id < 1) {
            self::$last_error = __('The team roster could not be saved because the team record is invalid.', 'sports-player-platform');
            return false;
        }

        if (!self::acquire_roster_lock()) {
            self::$last_error = self::roster_lock_error();
            return false;
        }

        try {
            $order = array_values(array_unique(array_filter(array_map('absint', $order))));
            $snapshot = self::snapshot_roster_state([], [$team_id]);
            $saved = self::write_post_meta($team_id, '_spp_roster_order', $order);
            $managed = self::write_post_meta($team_id, '_spp_roster_managed', '1');

            if (!$saved || !$managed) {
                self::restore_roster_state($snapshot);
                return false;
            }

            return true;
        } finally {
            self::release_roster_lock();
        }
    }

    /**
     * Snapshot every piece of meta that a roster save can mutate. Only affected
     * players and teams are captured: the players passed in, their current and
     * legacy teams, and managed teams whose stored order contains them.
     *
     * @param int[] $player_ids Player posts to capture.
     * @param int[] $team_ids   Extra teams to capture beyond affected rosters.
     * @return array<string, array<int, array<string, array{exists: bool, value: mixed}>>>
     */
    public static function snapshot_roster_state(array $player_ids, array $team_ids = []): array {
        $player_ids = array_values(array_unique(array_filter(array_map('absint', $player_ids))));
        $team_ids = array_values(array_unique(array_filter(array_map('absint', $team_ids))));

        $affected_teams = [];
        foreach ($team_ids as $team_id) {
            $affected_teams[$team_id] = true;
        }
        foreach (self::affected_team_ids_for_players($player_ids) as $team_id) {
            $affected_teams[$team_id] = true;
        }

        $players = [];
        foreach ($player_ids as $player_id) {
            $players[$player_id] = self::snapshot_post_meta($player_id, ['team_seasons', 'team_id']);
        }

        $teams = [];
        foreach (array_keys($affected_teams) as $team_id) {
            $teams[$team_id] = self::snapshot_post_meta($team_id, ['_spp_roster_order', '_spp_roster_managed']);
        }

        return ['players' => $players, 'teams' => $teams];
    }

    /**
     * Restore a snapshot taken before a roster save. Returns true only when all
     * captured values were verified back in place.
     *
     * @param array<string, mixed> $snapshot Snapshot from snapshot_roster_state().
     */
    public static function restore_roster_state(array $snapshot): bool {
        $ok = true;
        foreach ((array) ($snapshot['players'] ?? []) as $post_id => $keys) {
            $ok = self::restore_post_meta((int) $post_id, (array) $keys) && $ok;
        }
        foreach ((array) ($snapshot['teams'] ?? []) as $post_id => $keys) {
            $ok = self::restore_post_meta((int) $post_id, (array) $keys) && $ok;
        }

        return $ok;
    }

    /**
     * Team IDs a roster write can touch for these players.
     *
     * @param int[] $player_ids Player posts.
     * @return int[]
     */
    private static function affected_team_ids_for_players(array $player_ids): array {
        $player_ids = array_values(array_unique(array_filter(array_map('absint', $player_ids))));
        if (!$player_ids) {
            return [];
        }

        $teams = [];
        foreach ($player_ids as $player_id) {
            $current = self::current_team_id($player_id);
            if ($current > 0) {
                $teams[$current] = true;
            }

            $legacy = max(0, (int) get_post_meta($player_id, 'team_id', true));
            if ($legacy > 0) {
                $teams[$legacy] = true;
            }
        }

        foreach (self::managed_team_ids() as $team_id) {
            $order = array_values(array_unique(array_filter(array_map(
                'absint',
                (array) get_post_meta($team_id, '_spp_roster_order', true)
            ))));
            if ($order && array_intersect($player_ids, $order)) {
                $teams[$team_id] = true;
            }
        }

        return array_keys($teams);
    }

    /** @return int[] */
    private static function managed_team_ids(): array {
        $team_ids = array_values(array_filter(array_map('absint', get_posts([
            'post_type' => 'team',
            'post_status' => 'any',
            'fields' => 'ids',
            'posts_per_page' => -1,
            'cache_results' => self::$roster_lock_depth === 0,
            'meta_key' => '_spp_roster_managed',
            'meta_value' => '1',
        ]))));

        foreach ($team_ids as $team_id) {
            self::refresh_roster_meta($team_id);
        }
        return $team_ids;
    }

    /**
     * Keep managed team orders aligned with the player's current team. Existing
     * player order is preserved and newly added players are appended.
     */
    private static function sync_managed_roster_membership(int $player_id, int $current_team_id): bool {
        $ok = true;
        foreach (self::managed_team_ids() as $team_id) {
            $order = array_values(array_unique(array_filter(array_map(
                'absint',
                (array) get_post_meta($team_id, '_spp_roster_order', true)
            ))));
            $present = in_array($player_id, $order, true);

            if ($team_id === $current_team_id) {
                if (!$present) {
                    $order[] = $player_id;
                }
            } elseif ($present) {
                $order = array_values(array_filter($order, static fn ($id) => $id !== $player_id));
            } else {
                continue;
            }

            $ok = self::write_post_meta($team_id, '_spp_roster_order', $order) && $ok;
        }

        return $ok;
    }

    /** @return array<string, array{exists: bool, value: mixed}> */
    private static function snapshot_post_meta(int $post_id, array $keys): array {
        self::refresh_roster_meta($post_id);
        $snapshot = [];
        foreach ($keys as $key) {
            $snapshot[$key] = [
                'exists' => metadata_exists('post', $post_id, $key),
                'value' => get_post_meta($post_id, $key, true),
            ];
        }

        return $snapshot;
    }

    /** @param array<string, array{exists: bool, value: mixed}> $keys */
    private static function restore_post_meta(int $post_id, array $keys): bool {
        $ok = true;
        foreach ($keys as $key => $state) {
            if (!empty($state['exists'])) {
                $ok = self::write_post_meta($post_id, $key, $state['value']) && $ok;
            } else {
                $ok = self::delete_post_meta_key($post_id, $key) && $ok;
            }
        }

        return $ok;
    }

    private static function write_post_meta(int $post_id, string $key, $value): bool {
        if (metadata_exists('post', $post_id, $key)) {
            $current = get_post_meta($post_id, $key, true);
            if (self::meta_matches($current, $value)) {
                return true;
            }
        }

        update_post_meta($post_id, $key, wp_slash($value));
        return metadata_exists('post', $post_id, $key)
            && self::meta_matches(get_post_meta($post_id, $key, true), $value);
    }

    private static function delete_post_meta_key(int $post_id, string $key): bool {
        if (!metadata_exists('post', $post_id, $key)) {
            return true;
        }

        delete_post_meta($post_id, $key);
        return !metadata_exists('post', $post_id, $key);
    }

    private static function meta_matches($stored, $expected): bool {
        if (is_array($stored) || is_array($expected)) {
            return $stored === $expected;
        }

        return (string) $stored === (string) $expected;
    }

    public static function owner_id(WP_Post $post): int {
        return (int) (self::get($post->ID, 'linked_player_account') ?: $post->post_author);
    }

    /** @return int[] Public player IDs on this team's roster. */
    public static function team_roster(int $team_id): array {
        self::refresh_roster_meta($team_id);
        $query = [
            'post_type' => 'player',
            'post_status' => 'publish',
            'has_password' => false,
            'fields' => 'ids',
            'orderby' => ['title' => 'ASC', 'ID' => 'ASC'],
            'cache_results' => self::$roster_lock_depth === 0,
            'update_post_term_cache' => false,
        ];

        // Once an administrator saves the Team roster, its stored order is authoritative.
        if (metadata_exists('post', $team_id, '_spp_roster_managed')) {
            $ordered = array_values(array_unique(array_filter(array_map(
                'absint',
                (array) get_post_meta($team_id, '_spp_roster_order', true)
            ))));
            if (!$ordered) {
                return [];
            }

            return get_posts(array_merge($query, [
                'posts_per_page' => min(50, count($ordered)),
                'post__in' => array_slice($ordered, 0, 50),
                'orderby' => 'post__in',
            ]));
        }

        // Team History stores normalized integer IDs in a serialized array.
        $candidates = get_posts($query + [
            'posts_per_page' => -1,
            'meta_query' => [
                'relation' => 'OR',
                ['key' => 'team_seasons', 'value' => 's:7:"team_id";i:' . $team_id . ';', 'compare' => 'LIKE'],
                ['key' => 'team_id', 'value' => $team_id, 'type' => 'NUMERIC'],
            ],
        ]);
        foreach ($candidates as $player_id) {
            self::refresh_roster_meta((int) $player_id);
        }
        update_meta_cache('post', $candidates);

        $roster = [];
        foreach ($candidates as $player_id) {
            if (self::current_team_id($player_id) === $team_id) {
                $roster[] = $player_id;
                if (count($roster) === 50) {
                    break;
                }
            }
        }

        $team_name = trim((string) get_post_field('post_title', $team_id));
        if ($roster || $team_name === '') {
            return $roster;
        }

        return get_posts($query + [
            'posts_per_page' => 50,
            'meta_query' => [
                ['key' => 'school', 'value' => $team_name, 'compare' => 'LIKE'],
                [
                    'relation' => 'OR',
                    ['key' => 'team_seasons', 'compare' => 'NOT EXISTS'],
                    ['key' => 'team_seasons', 'value' => ''],
                ],
                [
                    'relation' => 'OR',
                    ['key' => 'team_id', 'compare' => 'NOT EXISTS'],
                    ['key' => 'team_id', 'value' => 0, 'type' => 'NUMERIC'],
                ],
            ],
        ]);
    }

    public static function account_profile(int $user_id, int $exclude_post = 0): ?WP_Post {
        if ($user_id < 1) {
            return null;
        }

        $query = [
            'post_type' => 'player',
                'post_status' => ['publish', 'spp_pending', 'draft', 'pending', 'future', 'private', 'rejected'],
            'post__not_in' => $exclude_post ? [$exclude_post] : [],
            'posts_per_page' => 1,
        ];
        $account_key = self::PRIVATE_META_KEYS['linked_player_account'];
        $linked = get_posts($query + ['meta_key' => $account_key, 'meta_value' => $user_id]);
        if ($linked) {
            return $linked[0];
        }

        $authored = get_posts($query + [
            'author' => $user_id,
            'meta_query' => [
                'relation' => 'OR',
                ['key' => $account_key, 'compare' => 'NOT EXISTS'],
                ['key' => $account_key, 'value' => ''],
            ],
        ]);
        return $authored[0] ?? null;
    }

    /**
     * Save only submitted fields. Invalid input leaves the previous value intact.
     *
     * @return string[] Keys that could not be saved.
     */
    public static function save(int $post_id, array $input): array {
        self::$last_error = '';
        if (array_key_exists('team_seasons', $input)) {
            self::refresh_roster_meta($post_id);
        }
        $invalid = [];
        foreach (array_intersect_key(self::fields(), $input) as $key => $field) {
            if (!empty($field['admin_only']) && !current_user_can('manage_options')) {
                $invalid[] = $key;
                continue;
            }
            if (in_array($key, ['preferred_location', 'competition_level'], true) && self::get($post_id, 'recruiting_status') !== 'open') {
                continue;
            }

            $previous = self::get($post_id, $key);
            $type = $field['type'] ?? 'text';
            if (in_array($type, ['teams', 'stats', 'contact'], true)) {
                $value = is_array($input[$key])
                    ? self::normalize_group($type, $input[$key], $post_id, is_array($previous) ? $previous : [])
                    : null;
                if ($value === null) {
                    $invalid[] = $key;
                } elseif ($key === 'team_seasons') {
                    if (!self::save_team_rows($post_id, $value)) {
                        $invalid[] = $key;
                    }
                } elseif (!self::store($post_id, $key, $value, $previous)) {
                    $invalid[] = $key;
                }
                continue;
            }

            if (!is_scalar($input[$key])) {
                $invalid[] = $key;
                continue;
            }

            $raw = trim((string) $input[$key]);
            // Keep existing values saved by previous versions when the editor leaves them as entered.
            if (is_scalar($previous) && $raw === trim((string) $previous)) {
                continue;
            }

            if ($type === 'account') {
                if (!self::save_account($post_id, $key, $raw)) {
                    $invalid[] = $key;
                }
                continue;
            }

            $value = self::normalize($raw, $field);
            if ($value === null || !self::store($post_id, $key, $value, $previous)) {
                $invalid[] = $key;
            }
        }

        return $invalid;
    }

    private static function store(int $post_id, string $key, string|array $value, $previous): bool {
        return $previous === $value || ($previous === '' && $value === [])
            || update_post_meta($post_id, self::PRIVATE_META_KEYS[$key] ?? $key, wp_slash($value)) !== false
            || self::get($post_id, $key) === $value;
    }

    private static function save_account(int $post_id, string $key, string $value): bool {
        global $wpdb;

        $user = ctype_digit($value) && (int) $value > 0 ? get_userdata((int) $value) : false;
        if ($value !== '' && (!$user || !in_array(SPP_Auth::ROLE_PLAYER, $user->roles, true))) {
            return false;
        }

        // Serialize explicit account changes so two player edits cannot claim the same account.
        $lock = 'spp_player_account_' . md5(DB_NAME . ':' . $wpdb->prefix);
        if ((int) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 5)', $lock)) !== 1) {
            return false;
        }

        try {
            if ($user && self::account_profile($user->ID, $post_id)) {
                return false;
            }
            return self::store($post_id, $key, $user ? (string) $user->ID : '', self::get($post_id, $key));
        } finally {
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
        }
    }

    private static function normalize_group(string $type, array $input, int $post_id, array $previous): ?array {
        if ($type === 'contact') {
            return self::normalize_contact($input, $post_id);
        }

        $rows = $input['rows'] ?? [];
        if (($input['present'] ?? '') !== '1' || !is_array($rows) || count($rows) > self::MAX_SEASON_ROWS) {
            return null;
        }

        return $type === 'teams' ? self::normalize_teams($rows, $previous) : self::normalize_stats($rows);
    }

    private static function normalize_teams(array $rows, array $previous): ?array {
        $teams = [];
        $has_current = false;
        $known = array_column($previous, 'team_id', 'team_id');
        foreach ($rows as $row) {
            if (!is_array($row)) {
                return null;
            }
            $team_id = self::text($row['team_id'] ?? '');
            $season = self::text($row['season'] ?? '');
            $current = ($row['current'] ?? '') === '1';
            if ($team_id === null || $season === null || !in_array($row['current'] ?? '', ['', '1'], true)) {
                return null;
            }
            if ($team_id === '' && $season === '' && !$current) {
                continue;
            }
            if (!ctype_digit($team_id) || (int) $team_id < 1 || $season === '' || strlen($season) > 40 || ($has_current && $current)) {
                return null;
            }
            $team_id = (int) $team_id;
            $team = get_post($team_id);
            if (!isset($known[$team_id]) && (
                !$team || $team->post_type !== 'team' || in_array($team->post_status, ['trash', 'auto-draft'], true)
                || !current_user_can('read_post', $team_id)
            )) {
                return null;
            }
            $key = $team_id . ':' . strtolower($season);
            if (isset($teams[$key])) {
                return null;
            }
            $teams[$key] = ['team_id' => $team_id, 'season' => $season, 'current' => $current];
            $has_current = $has_current || $current;
        }
        return array_values($teams);
    }

    private static function normalize_stats(array $rows): ?array {
        $stats = [];
        $sports = self::stat_sports();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                return null;
            }
            $sport = self::text($row['sport'] ?? '');
            $season = self::text($row['season'] ?? '');
            $competition = self::text($row['competition'] ?? '');
            $raw_metrics = $row['metrics'] ?? [];
            if ($sport === null || $season === null || $competition === null || !isset($sports[$sport]) || !is_array($raw_metrics)) {
                return null;
            }
            $metrics = [];
            foreach (array_intersect_key($raw_metrics, $sports[$sport]['metrics']) as $metric => $raw_value) {
                $value = self::text($raw_value);
                if ($value === '') {
                    continue;
                }
                if ($value === null || !ctype_digit($value) || (int) $value > 9999999) {
                    return null;
                }
                $metrics[$metric] = (int) $value;
            }
            if ($season === '' && $competition === '' && !$metrics) {
                continue;
            }
            if ($season === '' || strlen($season) > 40 || strlen($competition) > 120 || !$metrics) {
                return null;
            }
            $key = wp_json_encode([$sport, strtolower($season), strtolower($competition)]);
            if (isset($stats[$key])) {
                return null;
            }
            $stats[$key] = ['sport' => $sport, 'season' => $season, 'competition' => $competition, 'metrics' => $metrics];
        }
        return array_values($stats);
    }

    private static function normalize_contact(array $input, int $post_id): ?array {
        $role = self::text($input['role'] ?? '');
        $name = self::text($input['name'] ?? '');
        $email = self::text($input['email'] ?? '');
        $phone = self::text($input['phone'] ?? '');
        if (in_array(null, [$role, $name, $email, $phone], true)) {
            return null;
        }
        if ($role === '' && $name === '' && $email === '' && $phone === '') {
            return [];
        }

        if (!in_array($role, ['player', 'guardian', 'coach'], true) || ($email === '' && $phone === '')
            || ($email !== '' && !is_email($email)) || ($phone !== '' && !preg_match('/^(?=.*\d)[+\d ().-]{5,40}$/D', $phone))) {
            return null;
        }
        if ($role === 'player') {
            $date = self::get($post_id, 'date_of_birth');
            $validated = is_string($date) ? self::normalize($date, ['type' => 'date']) : null;
            if (!$validated || $validated > (new DateTimeImmutable('today', wp_timezone()))->modify('-18 years')->format('Y-m-d')) {
                return null;
            }
        }
        return compact('role', 'name', 'email', 'phone');
    }

    private static function text($value): ?string {
        return is_scalar($value) ? sanitize_text_field((string) $value) : null;
    }

    /**
     * Parse individual HTTP(S) links from a line-separated or legacy comma-separated list.
     */
    public static function urls(string $input): array {
        $parts = preg_split('/\R+|,\s*(?=https?:\/\/)/i', trim($input), -1, PREG_SPLIT_NO_EMPTY);
        $urls = [];
        foreach ($parts as $part) {
            $url = trim($part);
            if ($url !== '') {
                $urls[] = self::normalize_url($url);
            }
        }

        return $urls;
    }

    /**
     * Sanitize and validate a scalar value against its field definition.
     *
     * @param string $value Trimmed field value.
     * @param array  $field Field definition.
     * @return string|null Normalized value or null when invalid.
     */
    public static function normalize(string $value, array $field): ?string {
        if ($value === '') {
            return '';
        }

        switch ($field['type'] ?? 'text') {
            case 'date':
                if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $date)
                    || !checkdate((int) $date[2], (int) $date[3], (int) $date[1])
                    || $value > wp_date('Y-m-d')) {
                    return null;
                }
                return $value;
            case 'year':
                return preg_match('/^\d{4}$/D', $value) && $value >= 1900 && $value <= 2100 ? $value : null;
            case 'decimal':
                $value = str_replace(',', '.', $value);
                return preg_match('/^\d+(?:\.\d+)?$/D', $value) && (float) $value > 0 && (float) $value <= $field['max'] ? $value : null;
            case 'url':
                return self::normalize_url($value);
            case 'select':
                return isset($field['options'][$value]) ? $value : null;
            case 'urls':
                $urls = self::urls($value);
                return in_array(null, $urls, true) ? null : implode("\n", array_unique($urls));
            case 'textarea':
                return sanitize_textarea_field($value);
            default:
                return sanitize_text_field($value);
        }
    }

    private static function normalize_url(string $value): ?string {
        if (!preg_match('~^https?://~i', $value) || preg_match('/\s/', $value)) {
            return null;
        }

        $url = esc_url_raw($value, ['http', 'https']);
        $parts = wp_parse_url($url);
        return !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) ? $url : null;
    }
}
