<?php
/**
 * Parent/Guardian-to-player consented relationships.
 *
 * @package Sports_Player_Platform
 */

defined( 'ABSPATH' ) || exit;

final class SPP_Guardian {

	private const PENDING = 'pending';
	private const APPROVED = 'approved';
	private const REVOKED = 'revoked';

	private static ?self $instance = null;

	public static function get_instance(): self {
		return self::$instance ??= new self();
	}

	private function __construct() {
		add_action( 'user_register', array( $this, 'request_from_registration' ), 20 );
		add_action( 'wp_ajax_spp_guardian_decision', array( $this, 'handle_player_decision' ) );
		add_action( 'wp_ajax_spp_guardian_request', array( $this, 'handle_parent_request' ) );
	}

	public function request_from_registration( int $parent_id ): void {
		$user = get_userdata( $parent_id );
		if ( ! $user instanceof WP_User || ! in_array( SPP_Auth::ROLE_PARENT, $user->roles, true ) ) {
			return;
		}
		// Registration is handled on the same request; this cookie-free source is validated below.
		$child = '';
		if ( isset( $_POST['child_player'] ) && is_string( $_POST['child_player'] ) ) {
			$child = sanitize_text_field( wp_unslash( $_POST['child_player'] ) );
		}
		if ( '' === $child ) {
			return;
		}
		$player = $this->find_player_by_identity( $child );
		if ( $player ) {
			$this->request( $parent_id, $player->ID, 'guardian' );
		}
	}

	public function handle_parent_request(): void {
		if ( ! is_user_logged_in() || ! in_array( SPP_Auth::ROLE_PARENT, wp_get_current_user()->roles, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Only Parent/Guardian accounts can request player access.', 'sports-player-platform' ) ), 403 );
		}
		check_ajax_referer( 'spp_guardian_request', 'nonce' );
		$identity = isset( $_POST['child_player'] ) && is_string( $_POST['child_player'] ) ? sanitize_text_field( wp_unslash( $_POST['child_player'] ) ) : '';
		$relationship = isset( $_POST['relationship'] ) && is_string( $_POST['relationship'] ) ? sanitize_key( wp_unslash( $_POST['relationship'] ) ) : 'guardian';
		$player = $this->find_player_by_identity( $identity );
		if ( ! $player ) {
			wp_send_json_error( array( 'message' => __( 'No published player account matches that username or email.', 'sports-player-platform' ) ), 404 );
		}
		if ( ! $this->request( get_current_user_id(), $player->ID, $relationship ) ) {
			wp_send_json_error( array( 'message' => __( 'This guardian request could not be saved.', 'sports-player-platform' ) ), 400 );
		}
		wp_send_json_success( array( 'message' => __( 'Request sent. The player must approve it from their dashboard.', 'sports-player-platform' ) ) );
	}

	public function handle_player_decision(): void {
		if ( ! is_user_logged_in() || ! in_array( SPP_Auth::ROLE_PLAYER, wp_get_current_user()->roles, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Only the linked player can review guardian requests.', 'sports-player-platform' ) ), 403 );
		}
		check_ajax_referer( 'spp_guardian_decision', 'nonce' );
		$link_id = isset( $_POST['link_id'] ) ? absint( wp_unslash( $_POST['link_id'] ) ) : 0;
		$decision = isset( $_POST['decision'] ) && is_string( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
		$player = SPP_Player_Profile::account_profile( get_current_user_id() );
		if ( ! $player || ! in_array( $decision, array( self::APPROVED, self::REVOKED ), true ) || ! $link_id || ! $this->decide( $link_id, $player->ID, $decision ) ) {
			wp_send_json_error( array( 'message' => __( 'The guardian request could not be updated.', 'sports-player-platform' ) ), 400 );
		}
		wp_send_json_success(
			array(
				'message' => self::APPROVED === $decision
					? __( 'Guardian access approved.', 'sports-player-platform' )
					: __( 'Guardian access revoked.', 'sports-player-platform' ),
			)
		);
	}

	public function request( int $parent_id, int $player_id, string $relationship = 'guardian' ): bool {
		global $wpdb;
		$relationship = in_array( $relationship, array( 'parent', 'guardian' ), true ) ? $relationship : 'guardian';
		$player = get_post( $player_id );
		$parent = get_userdata( $parent_id );
		if ( ! $player || 'player' !== $player->post_type || ! $parent || ! in_array( SPP_Auth::ROLE_PARENT, $parent->roles, true ) ) {
			return false;
		}
		$current = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id,status FROM {$wpdb->prefix}spp_guardian_links WHERE parent_user_id=%d AND player_id=%d",
				$parent_id,
				$player_id
			),
			ARRAY_A
		);
		if ( $current && in_array( $current['status'], array( self::PENDING, self::APPROVED ), true ) ) {
			return true;
		}
		$result = $current
			? $wpdb->update(
				$wpdb->prefix . 'spp_guardian_links',
				array(
					'relationship' => $relationship,
					'status'       => self::PENDING,
					'requested_by' => $parent_id,
					'approved_at'  => null,
				),
				array( 'id' => (int) $current['id'] ),
				array( '%s', '%s', '%d', '%s' ),
				array( '%d' )
			)
			: $wpdb->insert(
				$wpdb->prefix . 'spp_guardian_links',
				array(
					'parent_user_id'  => $parent_id,
					'player_id'       => $player_id,
					'relationship'    => $relationship,
					'status'          => self::PENDING,
					'requested_by'    => $parent_id,
					'contact_allowed' => 1,
				),
				array( '%d', '%d', '%s', '%s', '%d', '%d' )
			);
		$owner = SPP_Player_Profile::owner_id( $player );
		$saved = false !== $result;
		if ( $saved && $owner ) {
			$parent = get_userdata( $parent_id );
			$this->notify(
				$owner,
				'guardian_request',
				__( 'New Parent/Guardian request', 'sports-player-platform' ),
				sprintf(
					__( '%s requested access as a linked %s.', 'sports-player-platform' ),
					$parent?->display_name ?: __( 'A user', 'sports-player-platform' ),
					$relationship
				),
				spp_page_url( 'dashboard/edit-profile' )
			);
		}
		return $saved;
	}

	public function decide( int $link_id, int $player_id, string $status ): bool {
		global $wpdb;
		$parent_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT parent_user_id FROM {$wpdb->prefix}spp_guardian_links WHERE id=%d AND player_id=%d",
				$link_id,
				$player_id
			)
		);
		$updated = 1 === (int) $wpdb->update(
			$wpdb->prefix . 'spp_guardian_links',
			array(
				'status'       => $status,
				'approved_at'  => self::APPROVED === $status ? current_time( 'mysql' ) : null,
			),
			array( 'id' => $link_id, 'player_id' => $player_id ),
			array( '%s', '%s' ),
			array( '%d', '%d' )
		);
		if ( $updated && $parent_id ) {
			$this->notify(
				$parent_id,
				'guardian_' . $status,
				self::APPROVED === $status ? __( 'Player access approved', 'sports-player-platform' ) : __( 'Player access revoked', 'sports-player-platform' ),
				self::APPROVED === $status
					? __( 'Your Parent/Guardian request was approved. You can now access the player profile and family messaging.', 'sports-player-platform' )
					: __( 'Your Parent/Guardian access is no longer active.', 'sports-player-platform' ),
				spp_page_url( 'dashboard' )
			);
		}
		return $updated;
	}

	public static function approved( int $parent_id, int $player_id ): bool {
		global $wpdb;
		return 1 === (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT EXISTS(SELECT 1 FROM {$wpdb->prefix}spp_guardian_links WHERE parent_user_id = %d AND player_id = %d AND status = %s)",
				$parent_id,
				$player_id,
				self::APPROVED
			)
		);
	}

	public static function approved_parents( int $player_id ): array {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT g.*,u.display_name,u.user_email FROM {$wpdb->prefix}spp_guardian_links g INNER JOIN {$wpdb->users} u ON u.ID=g.parent_user_id WHERE g.player_id=%d AND g.status=%s ORDER BY g.approved_at ASC",
				$player_id,
				self::APPROVED
			),
			ARRAY_A
		);
	}

	public static function parent_has_approved_player( int $parent_id ): bool {
		global $wpdb;
		return 1 === (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT EXISTS(SELECT 1 FROM {$wpdb->prefix}spp_guardian_links WHERE parent_user_id=%d AND status=%s)",
				$parent_id,
				self::APPROVED
			)
		);
	}

	public static function player_has_approved_parent( int $player_user_id ): bool {
		$player = SPP_Player_Profile::account_profile( $player_user_id );
		return $player ? count( self::approved_parents( $player->ID ) ) > 0 : false;
	}

	public static function player_requests( int $player_id ): array {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT g.*,u.display_name,u.user_email FROM {$wpdb->prefix}spp_guardian_links g INNER JOIN {$wpdb->users} u ON u.ID=g.parent_user_id WHERE g.player_id=%d AND g.status IN (%s,%s) ORDER BY g.created_at DESC",
				$player_id,
				self::PENDING,
				self::APPROVED
			),
			ARRAY_A
		);
	}

	public static function parent_links( int $parent_id ): array {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT g.*,p.post_title AS player_name,p.post_status AS player_status FROM {$wpdb->prefix}spp_guardian_links g INNER JOIN {$wpdb->posts} p ON p.ID=g.player_id AND p.post_type='player' WHERE g.parent_user_id=%d ORDER BY g.updated_at DESC",
				$parent_id
			),
			ARRAY_A
		);
	}

	private function find_player_by_identity( string $identity ): ?WP_Post {
		$identity = trim( $identity );
		$user = is_email( $identity ) ? get_user_by( 'email', sanitize_email( $identity ) ) : get_user_by( 'login', sanitize_user( $identity ) );
		if ( ! $user || ! in_array( SPP_Auth::ROLE_PLAYER, $user->roles, true ) ) {
			return null;
		}
		$player = SPP_Player_Profile::account_profile( $user->ID );
		if ( ! $player || 'publish' !== $player->post_status || ! empty( $player->post_password ) ) {
			return null;
		}
		return $player;
	}

	private function notify( int $user_id, string $type, string $title, string $message, string $link ): void {
		global $wpdb;
		$wpdb->insert(
			$wpdb->prefix . 'spp_notifications',
			array(
				'user_id' => $user_id,
				'type'    => $type,
				'title'   => $title,
				'message' => $message,
				'link'    => $link,
			),
			array( '%d', '%s', '%s', '%s', '%s' )
		);
	}
}
