<?php
/** Team fields on the native Add/Edit Team screen. */
defined( 'ABSPATH' ) || exit;

final class SPP_Team_Editor {
	private string $roster_error = '';

	private string $roster_error_token = '';

	public function __construct() {
		add_action( 'add_meta_boxes_team', array( $this, 'add_box' ) );
		add_action( 'save_post_team', array( $this, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'show_roster_notice' ) );
		add_filter( 'redirect_post_location', array( $this, 'add_roster_result' ) );
	}

	public function enqueue_assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || 'team' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_style( 'spp-team-editor', SPP_PLUGIN_URL . 'assets/css/team-editor.css', array(), (string) filemtime( SPP_PLUGIN_DIR . 'assets/css/team-editor.css' ) );
		wp_enqueue_script( 'spp-team-editor', SPP_PLUGIN_URL . 'assets/js/team-editor.js', array(), (string) filemtime( SPP_PLUGIN_DIR . 'assets/js/team-editor.js' ), true );
	}

	public function add_box(): void {
		add_meta_box(
			'spp-team-details',
			__( 'Team Details', 'sports-player-platform' ),
			array( $this, 'render' ),
			'team',
			'normal',
			'high'
		);
	}

	public function render( WP_Post $post ): void {
		wp_nonce_field( 'spp_team_details_' . $post->ID, 'spp_team_nonce' );
		$sport = (string) get_post_meta( $post->ID, 'sport', true );
		$location = (string) get_post_meta( $post->ID, 'location', true );
		$founded = (string) get_post_meta( $post->ID, 'founded', true );
		$selected = array();
		$player_map = array();
		$roster_players = array();
		$can_manage_roster = current_user_can( 'manage_options' );
		$roster_version = '';
		if ( $can_manage_roster ) {
			$selected = metadata_exists( 'post', $post->ID, '_spp_roster_managed' )
				? (array) get_post_meta( $post->ID, '_spp_roster_order', true )
				: SPP_Player_Profile::team_roster( $post->ID );
			$selected = array_values( array_unique( array_filter( array_map( 'absint', $selected ) ) ) );
			$roster_version = SPP_Player_Profile::team_roster_fingerprint( $post->ID );
			$players = get_posts(
			array(
				'post_type'              => 'player',
				'post_status'            => array( 'publish', 'spp_pending', 'draft', 'pending', 'future', 'private', 'rejected' ),
				'posts_per_page'         => 500,
				'orderby'                => array( 'title' => 'ASC', 'ID' => 'ASC' ),
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
			);
			foreach ( $players as $player ) {
				if ( current_user_can( 'edit_post', $player->ID ) ) {
					$player_map[ $player->ID ] = $player;
				}
			}
			foreach ( $selected as $index => $player_id ) {
				$player = $player_map[ $player_id ] ?? get_post( $player_id );
				if ( ! $this->is_roster_player( $player ) ) {
					unset( $selected[ $index ] );
					continue;
				}
				$roster_players[ $player_id ] = $player;
			}
		}
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="spp-team-sport"><?php esc_html_e( 'Sport', 'sports-player-platform' ); ?></label></th>
				<td><input class="regular-text" id="spp-team-sport" name="spp_team_sport" type="text" value="<?php echo esc_attr( $sport ); ?>" required></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-team-location"><?php esc_html_e( 'Location', 'sports-player-platform' ); ?></label></th>
				<td><input class="regular-text" id="spp-team-location" name="spp_team_location" type="text" value="<?php echo esc_attr( $location ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-team-founded"><?php esc_html_e( 'Founded year', 'sports-player-platform' ); ?></label></th>
				<td><input class="small-text" id="spp-team-founded" name="spp_team_founded" type="number" min="1800" max="<?php echo esc_attr( wp_date( 'Y' ) ); ?>" value="<?php echo esc_attr( $founded ); ?>"></td>
			</tr>
		</table>
		<p class="description"><?php esc_html_e( 'Use the excerpt for the short directory summary and the featured image for team artwork.', 'sports-player-platform' ); ?></p>
		<?php if ( $can_manage_roster ) : ?>
		<hr>
		<div class="spp-team-roster-editor" data-spp-team-roster data-max="50">
			<input type="hidden" name="spp_team_roster_present" value="1">
			<input type="hidden" name="spp_team_roster_version" value="<?php echo esc_attr( $roster_version ); ?>">
			<div class="spp-team-roster-heading">
				<div><h3><?php esc_html_e( 'Team Roster', 'sports-player-platform' ); ?></h3><p class="description"><?php esc_html_e( 'Search and add players, then use the arrow buttons to control their public display order. Saving this Team also updates each Player’s current team.', 'sports-player-platform' ); ?></p></div>
				<strong><span data-spp-roster-count><?php echo esc_html( count( $selected ) ); ?></span>/50</strong>
			</div>
			<div class="spp-team-roster-columns">
				<section class="spp-team-roster-picker" aria-labelledby="spp-available-players-title">
					<h4 id="spp-available-players-title"><?php esc_html_e( 'Available players', 'sports-player-platform' ); ?></h4>
					<label class="screen-reader-text" for="spp-player-search"><?php esc_html_e( 'Search available players', 'sports-player-platform' ); ?></label>
					<input id="spp-player-search" type="search" data-spp-player-search placeholder="<?php esc_attr_e( 'Search players…', 'sports-player-platform' ); ?>">
					<select multiple size="10" data-spp-player-options aria-label="<?php esc_attr_e( 'Available players', 'sports-player-platform' ); ?>">
						<?php foreach ( $player_map as $player_id => $player ) : if ( in_array( $player_id, $selected, true ) ) { continue; } ?>
							<option value="<?php echo esc_attr( $player_id ); ?>" data-status="<?php echo esc_attr( get_post_status_object( $player->post_status )->label ?? $player->post_status ); ?>"><?php echo esc_html( get_the_title( $player ) ?: __( 'Untitled player', 'sports-player-platform' ) ); ?> — <?php echo esc_html( get_post_status_object( $player->post_status )->label ?? $player->post_status ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="button" class="button button-secondary" data-spp-add-players><?php esc_html_e( 'Add selected players', 'sports-player-platform' ); ?> →</button>
				</section>
				<section aria-labelledby="spp-current-roster-title">
					<h4 id="spp-current-roster-title"><?php esc_html_e( 'Current roster', 'sports-player-platform' ); ?></h4>
					<p class="spp-team-roster-empty" data-spp-roster-empty <?php echo $selected ? 'hidden' : ''; ?>><?php esc_html_e( 'No players selected.', 'sports-player-platform' ); ?></p>
					<ol class="spp-team-roster-list" data-spp-roster-list>
						<?php foreach ( $selected as $player_id ) :
							$player = $roster_players[ $player_id ];
							$can_edit_player = current_user_can( 'edit_post', $player_id );
							$label = $can_edit_player ? get_the_title( $player ) ?: __( 'Untitled player', 'sports-player-platform' ) : __( 'Roster member', 'sports-player-platform' );
							$status = $can_edit_player ? get_post_status_object( $player->post_status )->label ?? $player->post_status : __( 'You do not have permission to remove this player.', 'sports-player-platform' );
							?>
							<li data-player-id="<?php echo esc_attr( $player_id ); ?>" data-player-label="<?php echo esc_attr( $label ); ?>" data-player-status="<?php echo esc_attr( $status ); ?>">
								<input type="hidden" name="spp_team_roster[]" value="<?php echo esc_attr( $player_id ); ?>">
								<span><strong><?php echo esc_html( $label ); ?></strong><small><?php echo esc_html( $status ); ?></small></span>
								<span class="spp-team-roster-actions"><button type="button" class="button" data-spp-move-up aria-label="<?php esc_attr_e( 'Move player up', 'sports-player-platform' ); ?>">↑</button><button type="button" class="button" data-spp-move-down aria-label="<?php esc_attr_e( 'Move player down', 'sports-player-platform' ); ?>">↓</button><?php if ( $can_edit_player ) : ?><button type="button" class="button-link-delete" data-spp-remove-player><?php esc_html_e( 'Remove', 'sports-player-platform' ); ?></button><?php endif; ?></span>
							</li>
						<?php endforeach; ?>
					</ol>
				</section>
			</div>
			<p class="notice notice-warning inline" data-spp-roster-limit hidden><?php esc_html_e( 'A Team can contain up to 50 roster players.', 'sports-player-platform' ); ?></p>
		</div>
		<?php endif; ?>
		<?php
	}

	public function save( int $post_id, WP_Post $post ): void {
		$nonce = $_POST['spp_team_nonce'] ?? '';
		if ( ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), 'spp_team_details_' . $post_id )
			|| ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$values = array(
			'sport'    => isset( $_POST['spp_team_sport'] ) && is_string( $_POST['spp_team_sport'] ) ? sanitize_text_field( wp_unslash( $_POST['spp_team_sport'] ) ) : '',
			'location' => isset( $_POST['spp_team_location'] ) && is_string( $_POST['spp_team_location'] ) ? sanitize_text_field( wp_unslash( $_POST['spp_team_location'] ) ) : '',
		);
		$year = $_POST['spp_team_founded'] ?? '';
		$values['founded'] = is_string( $year ) && preg_match( '/^\d{4}$/D', $year ) && (int) $year >= 1800 && (int) $year <= (int) wp_date( 'Y' ) ? $year : '';

		$roster_present = current_user_can( 'manage_options' )
			&& isset( $_POST['spp_team_roster_present'] )
			&& '1' === $_POST['spp_team_roster_present'];

		if ( ! $roster_present ) {
			$this->write_team_values( $post_id, $values );
			return;
		}

		// Hold the shared lock across the stale check, field writes and every
		// player/team roster write so a concurrent Player save cannot interleave.
		if ( ! SPP_Player_Profile::acquire_roster_lock() ) {
			$this->queue_roster_error( $post_id, SPP_Player_Profile::roster_lock_error() );
			return;
		}

		try {
			if ( ! $this->roster_version_matches( $post_id ) ) {
				$this->queue_roster_error(
					$post_id,
					__( 'This team roster was changed in another tab or by another editor after this page was loaded. Reload the Team editor and try again. No roster changes were applied.', 'sports-player-platform' )
				);
				return;
			}

			$this->write_team_values( $post_id, $values );
			$this->save_roster( $post_id );
		} finally {
			SPP_Player_Profile::release_roster_lock();
		}
	}

	/** @param array<string, string> $values */
	private function write_team_values( int $post_id, array $values ): void {
		foreach ( $values as $key => $value ) {
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}
	}

	private function roster_version_matches( int $team_id ): bool {
		$submitted = isset( $_POST['spp_team_roster_version'] ) && is_string( $_POST['spp_team_roster_version'] )
			? sanitize_text_field( wp_unslash( $_POST['spp_team_roster_version'] ) )
			: '';
		if ( '' === $submitted ) {
			return false;
		}

		$current = SPP_Player_Profile::team_roster_fingerprint( $team_id );
		return '' !== $current && hash_equals( $current, $submitted );
	}

	private function save_roster( int $team_id ): bool {
		$this->roster_error = '';
		$raw_ids = isset( $_POST['spp_team_roster'] ) && is_array( $_POST['spp_team_roster'] ) ? wp_unslash( $_POST['spp_team_roster'] ) : array();
		$submitted = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $raw_ids ) ) ) ), 0, SPP_Player_Profile::MAX_ROSTER );
		$previous = metadata_exists( 'post', $team_id, '_spp_roster_managed' )
			? (array) get_post_meta( $team_id, '_spp_roster_order', true )
			: SPP_Player_Profile::team_roster( $team_id );
		$previous = array_values( array_unique( array_filter( array_map( 'absint', $previous ) ) ) );
		$protected_members = array();
		foreach ( $previous as $index => $player_id ) {
			if ( ! current_user_can( 'edit_post', $player_id ) && $this->is_roster_player( get_post( $player_id ) ) ) {
				$protected_members[ $index ] = $player_id;
			}
		}

		$selected = array();
		foreach ( $submitted as $player_id ) {
			if ( in_array( $player_id, $protected_members, true )
				|| ( $this->is_roster_player( get_post( $player_id ) ) && current_user_can( 'edit_post', $player_id ) ) ) {
				$selected[] = $player_id;
			}
		}
		foreach ( $protected_members as $index => $player_id ) {
			if ( ! in_array( $player_id, $selected, true ) ) {
				array_splice( $selected, $index, 0, array( $player_id ) );
			}
		}
		if ( count( $selected ) > SPP_Player_Profile::MAX_ROSTER ) {
			$this->queue_roster_error( $team_id, __( 'The roster was not saved because the 50-player limit includes existing members you do not have permission to remove.', 'sports-player-platform' ) );
			return false;
		}

		$editable_selected = array_values( array_diff( $selected, $protected_members ) );
		$removed = array_values( array_diff( $previous, $selected ) );

		// Validate every assignment before changing any player or team meta so a
		// full history can never leave a partially updated roster behind.
		$assignments = array();
		foreach ( $editable_selected as $player_id ) {
			$rows = SPP_Player_Profile::team_rows( $player_id );
			$current_rows = array_values( array_filter( $rows, static fn ( $row ) => ! empty( $row['current'] ) ) );
			$current_team = $current_rows[0]['team_id'] ?? '';
			$current_season = $current_rows[0]['season'] ?? '';
			$season = is_scalar( $current_season ) ? trim( (string) $current_season ) : '';

			// Reordering the roster should not advance an existing player's season.
			if ( 1 !== count( $current_rows ) || ! is_scalar( $current_team )
				|| ! ctype_digit( (string) $current_team ) || (int) $current_team !== $team_id
				|| '' === $season || strlen( $season ) > 40 ) {
				$rows = SPP_Player_Profile::prepare_current_team( $rows, $team_id );
			}
			if ( is_wp_error( $rows ) ) {
				$this->queue_roster_error(
					$team_id,
					sprintf(
						/* translators: 1: player name, 2: maximum number of team history rows. */
						__( 'The roster was not saved. %1$s could not be moved to this team because their team history already has the maximum of %2$d rows. Remove a historical team from the Player editor and try again.', 'sports-player-platform' ),
						$this->player_label( $player_id ),
						SPP_Player_Profile::MAX_SEASON_ROWS
					)
				);
				return false;
			}
			$assignments[ $player_id ] = $rows;
		}

		// Capture every mutated value so a mid-save database failure can be
		// rolled back instead of leaving a half-applied roster. The snapshot is
		// limited to the affected players and the teams their writes can touch.
		$snapshot = SPP_Player_Profile::snapshot_roster_state(
			array_values( array_unique( array_merge( $editable_selected, $removed ) ) ),
			array( $team_id )
		);

		// Remove players first so a full roster makes room before new players
		// are appended to the managed order.
		foreach ( $removed as $player_id ) {
			if ( ! current_user_can( 'edit_post', $player_id ) ) {
				continue;
			}
			$rows = SPP_Player_Profile::prepare_remove_team( SPP_Player_Profile::team_rows( $player_id ), $team_id );
			if ( ! SPP_Player_Profile::save_team_rows( $player_id, $rows, false ) ) {
				$this->queue_roster_error( $team_id, $this->roster_write_failure( $snapshot ) );
				return false;
			}
		}

		foreach ( $assignments as $player_id => $rows ) {
			// The Team editor already limits the submitted roster to 50, so its
			// selected list is authoritative for capacity.
			if ( ! SPP_Player_Profile::save_team_rows( $player_id, $rows, false ) ) {
				$this->queue_roster_error( $team_id, $this->roster_write_failure( $snapshot ) );
				return false;
			}
		}

		if ( ! SPP_Player_Profile::save_team_roster_order( $team_id, $selected ) ) {
			$this->queue_roster_error( $team_id, $this->roster_write_failure( $snapshot ) );
			return false;
		}

		return true;
	}

	private function is_roster_player( ?WP_Post $player ): bool {
		return $player && 'player' === $player->post_type && ! in_array( $player->post_status, array( 'trash', 'auto-draft' ), true );
	}

	/** @param array<string, mixed> $snapshot */
	private function roster_write_failure( array $snapshot ): string {
		$restored = SPP_Player_Profile::restore_roster_state( $snapshot );
		if ( ! $restored ) {
			return __( 'The roster could not be fully saved because a database write failed and automatic rollback also failed. Some roster changes may have been applied; review the team and player rosters.', 'sports-player-platform' );
		}

		return __( 'The roster was not saved because a database write failed. All roster changes were rolled back.', 'sports-player-platform' );
	}

	private function player_label( int $player_id ): string {
		$title = get_the_title( $player_id );
		return '' !== $title ? $title : sprintf(
			/* translators: %d: player post ID. */
			__( 'Player #%d', 'sports-player-platform' ),
			$player_id
		);
	}

	private function queue_roster_error( int $team_id, string $message ): void {
		$this->roster_error = $message;
		$this->roster_error_token = bin2hex( random_bytes( 16 ) );
		set_transient(
			$this->roster_error_key( $this->roster_error_token ),
			array(
				'message' => $message,
				'user'    => get_current_user_id(),
				'team'    => $team_id,
			),
			120
		);
	}

	private function roster_error_key( string $token ): string {
		return 'spp_team_roster_error_' . preg_replace( '/[^a-z0-9]/i', '', $token );
	}

	public function add_roster_result( string $url ): string {
		if ( '' !== $this->roster_error && '' !== $this->roster_error_token ) {
			$url = add_query_arg( 'spp_team_roster_error', $this->roster_error_token, $url );
		}

		return $url;
	}

	public function show_roster_notice(): void {
		$token = isset( $_GET['spp_team_roster_error'] ) && is_string( $_GET['spp_team_roster_error'] )
			? sanitize_text_field( wp_unslash( $_GET['spp_team_roster_error'] ) )
			: '';
		$screen = get_current_screen();
		$post_id = absint( $_GET['post'] ?? 0 );
		if ( '' === $token || ! $screen || 'team' !== $screen->post_type || 'post' !== $screen->base || $post_id < 1 ) {
			return;
		}

		$key = $this->roster_error_key( $token );
		$payload = get_transient( $key );
		if ( ! is_array( $payload )
			|| (int) ( $payload['user'] ?? 0 ) !== get_current_user_id()
			|| (int) ( $payload['team'] ?? 0 ) !== $post_id ) {
			return;
		}
		delete_transient( $key );

		$message = $payload['message'] ?? '';
		if ( ! is_string( $message ) || '' === $message ) {
			$message = __( 'The team roster could not be saved. No roster changes were applied.', 'sports-player-platform' );
		}

		printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( $message ) );
	}
}
