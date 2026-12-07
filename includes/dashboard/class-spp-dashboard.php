<?php
/**
 * Dashboard shortcodes and authenticated actions.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the member dashboard and handle its requests.
 */
final class SPP_Dashboard {
	/**
	 * Registered dashboard instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	private const SECTIONS = array(
		'spp_dashboard'     => 'render_dashboard',
		'spp_edit_profile'  => 'render_edit_profile',
		'spp_my_membership' => 'render_membership',
		'spp_shortlist'     => 'render_shortlist',
	);

	/**
	 * Initialize the dashboard once.
	 *
	 * @return self
	 */
	public static function get_instance(): self {
		return self::$instance ??= new self();
	}

	/**
	 * Register dashboard hooks.
	 */
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 8 );
		foreach ( self::SECTIONS as $tag => $renderer ) {
			add_shortcode( $tag, array( $this, $renderer ) );
		}
		add_action( 'wp_ajax_spp_save_player_profile', array( $this, 'ajax_save_player_profile' ) );
		add_action( 'wp_ajax_spp_cancel_membership', array( 'SPP_Dashboard_Billing', 'cancel' ) );
		add_action( 'wp_ajax_spp_remove_saved_player', array( $this, 'ajax_remove_saved_player' ) );
	}

	/**
	 * Load dashboard assets on account pages and embedded dashboard shortcodes.
	 */
	public function enqueue_assets(): void {
		$post = get_queried_object();
		if ( ! self::can_access() || ! $post instanceof WP_Post ) {
			return;
		}
		$path = is_page() ? (string) get_page_uri( $post ) : '';
		if ( 'dashboard' === $path || str_starts_with( $path, 'dashboard/' ) ) {
			self::assets();
			return;
		}
		foreach ( array_keys( self::SECTIONS ) as $tag ) {
			if ( has_shortcode( $post->post_content, $tag ) ) {
				self::assets();
				return;
			}
		}
	}

	/**
	 * Render the dashboard overview.
	 *
	 * @return string
	 */
	public function render_dashboard(): string {
		if ( ! self::can_access() ) {
			return self::restricted_notice( 'overview' );
		}

		$user    = wp_get_current_user();
		SPP_Auth::get_instance()->ensure_registered_profile( $user->ID );
		$post    = current_user_can( 'edit_own_profile' ) ? SPP_Player_Profile::account_profile( $user->ID ) : null;
		$coach_profile = class_exists( 'SPP_Coach_Directory' ) ? SPP_Coach_Directory::account_profile( $user->ID ) : null;
		$profile = $post ? SPP_Dashboard_Profile::data( $user->ID, $post ) : array();
		$avatar  = $post ? get_avatar_url( $user->ID, array( 'size' => 80 ) ) : spp_get_avatar_url( $user->ID, 80 );
		return self::template(
			'dashboard',
			array(
				'user'       => $user,
				'membership' => SPP_Dashboard_Billing::plan( spp_get_user_membership( $user->ID ) ),
				'stats'      => $this->stats( $user->ID, $post, $profile['completion'] ?? 0 ),
				'avatar_url' => ! empty( $profile['photo_url'] ) ? $profile['photo_url'] : $avatar,
				'active_tab' => 'overview',
				'coach_profile_url' => $coach_profile ? get_permalink( $coach_profile ) : '',
				'guardian_links'    => 'spp_parent' === spp_get_current_user_role() ? SPP_Guardian::parent_links( $user->ID ) : array(),
			)
		);
	}

	/**
	 * Render the signed-in player's form.
	 *
	 * @return string
	 */
	public function render_edit_profile(): string {
		if ( ! self::can_access( 'edit_own_profile' ) ) {
			return self::restricted_notice(
				'edit-profile',
				__( 'Profile editing is not available for this account', 'sports-player-platform' ),
				__( 'Your account role does not include player profile editing. Return to your dashboard to use the tools available to you.', 'sports-player-platform' )
			);
		}

		$user_id = get_current_user_id();
		$post    = SPP_Player_Profile::account_profile( $user_id );
		if ( $post && ! current_user_can( 'edit_own_profile', $post->ID ) ) {
			return self::restricted_notice( 'edit-profile' );
		}
		return self::template(
			'edit-profile',
			array(
				'profile'    => SPP_Dashboard_Profile::data( $user_id, $post ),
				'active_tab' => 'edit-profile',
			)
		);
	}

	/**
	 * Render the plan and account history.
	 *
	 * @return string
	 */
	public function render_membership(): string {
		return self::can_access() ? self::template( 'membership', SPP_Dashboard_Billing::view( get_current_user_id() ) ) : self::restricted_notice( 'membership' );
	}

	/**
	 * Render the account's saved players.
	 *
	 * @return string
	 */
	public function render_shortlist(): string {
		if ( ! self::can_access( 'view_saved_players' ) && ! self::can_access( 'manage_options' ) ) {
			return self::restricted_notice(
				'shortlist',
				__( 'Shortlists are for coaches and parents', 'sports-player-platform' ),
				__( 'Player accounts can manage their profile, membership, and messages. Shortlist tools are available to Coach and Parent/Guardian accounts.', 'sports-player-platform' )
			);
		}

		return self::template(
			'shortlist',
			array(
				'saved_players' => SPP_Recruiting::get_instance()->get_saved_players( get_current_user_id() ),
				'active_tab'    => 'shortlist',
			)
		);
	}

	/**
	 * Save the current player's profile and staged image uploads.
	 */
	public function ajax_save_player_profile(): void {
		self::verify_request( 'spp_save_player_profile', 'edit_own_profile' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Verified above. The profile service validates each used field and uploaded file.
		$result = SPP_Dashboard_Profile::submit( get_current_user_id(), wp_unslash( $_POST ), $_FILES );
		if ( is_wp_error( $result ) ) {
			$details = $result->get_error_data();
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
					'fields'  => $details['fields'] ?? array(),
				),
				is_array( $details ) ? $details['status'] : (int) $details
			);
		}
		wp_send_json_success( $result );
	}

	/**
	 * Remove a player from the signed-in account's own shortlist.
	 */
	public function ajax_remove_saved_player(): void {
		self::verify_request( 'spp_remove_saved_player', 'view_saved_players', 'manage_options' );
		$player_id = filter_var( self::request_value( 'player_id' ), FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
		if ( ! $player_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid player ID.', 'sports-player-platform' ) ), 400 );
		}
		if ( ! SPP_Recruiting::get_instance()->remove_saved_player( get_current_user_id(), $player_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not remove this player from your shortlist.', 'sports-player-platform' ) ), 400 );
		}
		wp_send_json_success( array( 'message' => __( 'Player removed from your shortlist.', 'sports-player-platform' ) ) );
	}

	/**
	 * Read the counters shown to each member role.
	 *
	 * @param int          $user_id    Account ID.
	 * @param WP_Post|null $post       Owned player post.
	 * @param int          $completion Profile completion percentage.
	 * @return array Labels mapped to display values.
	 */
	private function stats( int $user_id, ?WP_Post $post, int $completion ): array {
		global $wpdb;
		$role     = spp_get_current_user_role();
		$messages = $wpdb->prefix . 'spp_messages';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read current, account-scoped counts from plugin tables.
		if ( in_array( $role, array( 'spp_parent', 'spp_coach' ), true ) ) {
			$saved = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*) FROM %i AS sp INNER JOIN %i AS p ON p.ID = sp.player_id
					WHERE sp.user_id = %d AND p.post_type = 'player' AND p.post_status = 'publish' AND p.post_password = ''",
					$wpdb->prefix . 'spp_saved_players',
					$wpdb->posts,
					$user_id
				)
			);
			$stats = array( __( 'Players shortlisted', 'sports-player-platform' ) => $saved );
			if ( 'spp_coach' === $role ) {
				$sent  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE sender_id = %d AND is_deleted = 0 AND deleted_by_sender = 0', $messages, $user_id ) );
				$lists = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE (coach_user_id = %d OR (coach_user_id IS NULL AND coach_id = %d)) AND is_active = 1', $wpdb->prefix . 'spp_recruiting_lists', $user_id, $user_id ) );
				$stats[ __( 'Messages sent', 'sports-player-platform' ) ]    = $sent;
				$stats[ __( 'Recruiting lists', 'sports-player-platform' ) ] = $lists;
			}
			return $stats;
		}

		if ( 'spp_player' !== $role ) {
			return array();
		}
		$month    = current_datetime()->modify( 'first day of this month' )->setTime( 0, 0 );
		$views    = $post ? (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE player_id = %d AND viewed_at >= FROM_UNIXTIME(%d) AND viewed_at < FROM_UNIXTIME(%d)',
				$wpdb->prefix . 'spp_player_views',
				$post->ID,
				$month->getTimestamp(),
				$month->modify( '+1 month' )->getTimestamp()
			)
		) : 0;
		$received = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE (receiver_id = %d OR (receiver_id IS NULL AND recipient_id = %d)) AND is_deleted = 0 AND deleted_by_receiver = 0', $messages, $user_id, $user_id ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array(
			__( 'Profile views this month', 'sports-player-platform' ) => $views,
			__( 'Coaches who viewed your profile this month', 'sports-player-platform' ) => $post ? SPP_Recruiting::get_instance()->get_coach_views_count( $post->ID ) : 0,
			__( 'Messages received', 'sports-player-platform' )        => $received,
			__( 'Profile completion', 'sports-player-platform' )       => $completion . '%',
		);
	}

	/**
	 * Require capability and an action-specific nonce.
	 *
	 * @param string $action      Nonce action.
	 * @param string $capability  Required capability.
	 * @param string $alternative Optional alternate capability.
	 */
	public static function verify_request( string $action, string $capability, string $alternative = '' ): void {
		$allowed = self::can_access( $capability ) || ( '' !== $alternative && self::can_access( $alternative ) );
		if ( ! $allowed || ! wp_verify_nonce( self::request_value( 'nonce' ), $action ) ) {
			wp_send_json_error( array( 'message' => __( 'Your account or session cannot perform this action. Reload the page and try again.', 'sports-player-platform' ) ), 403 );
		}
	}

	/**
	 * Check that the current account is signed in, verified, and capable.
	 *
	 * @param string $capability Required capability.
	 * @return bool
	 */
	private static function can_access( string $capability = 'read' ): bool {
		return is_user_logged_in() && ! SPP_Auth_Verification::is_pending( get_current_user_id() ) && current_user_can( $capability );
	}

	/**
	 * Read a scalar POST field safely. Callers verify their own action nonce.
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	public static function request_value( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Used when reading the nonce itself and by verified action handlers.
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * Render a plugin template.
	 *
	 * @param string $name Template filename without the extension.
	 * @param array  $view Template data.
	 * @return string
	 */
	public static function template( string $name, array $view ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Included templates use $view.
		if ( ! wp_doing_ajax() ) {
			self::assets();
		}
		ob_start();
		require SPP_PLUGIN_DIR . 'templates/dashboard/' . $name . '.php';
		return (string) ob_get_clean();
	}

	/**
	 * Return a direct shortcode access notice.
	 *
	 * @return string
	 */
	public static function restricted_notice( string $active_tab = 'overview', string $title = '', string $message = '' ): string {
		return self::template(
			'restricted',
			array(
				'active_tab' => $active_tab,
				'title'      => $title ?: __( 'This section is not available for your account', 'sports-player-platform' ),
				'message'    => $message ?: __( 'Your account cannot access this dashboard section. Return to your dashboard to continue with the tools available to your role.', 'sports-player-platform' ),
			)
		);
	}

	/**
	 * Enqueue dashboard styles, scripts and translated feedback.
	 */
	private static function assets(): void {
		if ( wp_script_is( 'spp-dashboard', 'enqueued' ) ) {
			return;
		}
		$dependencies = array();
		if ( function_exists( 'amelia_render_home_block' ) ) {
			wp_enqueue_style( 'amelia-home', get_theme_file_uri( 'assets/css/main.css' ), array(), (string) filemtime( get_theme_file_path( 'assets/css/main.css' ) ) );
			wp_enqueue_style( 'amelia-responsive', get_theme_file_uri( 'assets/css/responsive.css' ), array( 'amelia-home' ), (string) wp_get_theme()->get( 'Version' ) );
			wp_enqueue_script( 'amelia-home', get_theme_file_uri( 'assets/js/main.js' ), array(), (string) filemtime( get_theme_file_path( 'assets/js/main.js' ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
			$dependencies[] = 'amelia-responsive';
		}
		wp_enqueue_style( 'spp-dashboard', SPP_PLUGIN_URL . 'assets/css/dashboard.css', $dependencies, (string) filemtime( SPP_PLUGIN_DIR . 'assets/css/dashboard.css' ) );
		wp_enqueue_script( 'spp-dashboard', SPP_PLUGIN_URL . 'assets/js/dashboard.js', array(), (string) filemtime( SPP_PLUGIN_DIR . 'assets/js/dashboard.js' ), true );
		wp_localize_script(
			'spp-dashboard',
			'sppDashboard',
			array(
				'i18n' => array(
					'saving' => __( 'Saving…', 'sports-player-platform' ),
					'error'  => __( 'The request could not be completed. Try again.', 'sports-player-platform' ),
				),
			)
		);
	}
}
