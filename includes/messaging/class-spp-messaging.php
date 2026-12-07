<?php
/**
 * Paid direct messaging routes and views.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-spp-message-store.php';
require_once __DIR__ . '/class-spp-message-notifications.php';
require_once __DIR__ . '/trait-spp-message-relay.php';

/**
 * Enforce the same conversation and membership rules in WordPress and REST.
 */
final class SPP_Messaging {
	use SPP_Message_Relay;

	const STATUS_SENT        = 'sent';
	const STATUS_READ        = 'read';
	const MONTHLY_PLAN_LIMIT = 50;
	const MAX_MESSAGE_LENGTH = 2000;
	const MAX_SUBJECT_LENGTH = 120;

	/**
	 * Registered messaging instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Get the registered instance.
	 *
	 * @return self
	 */
	public static function get_instance(): self {
		return self::$instance ??= new self();
	}

	/**
	 * Register dashboard and API entry points.
	 */
	private function __construct() {
		add_shortcode( 'spp_messages', array( $this, 'render_messages_page' ) );
		add_shortcode( 'spp_message_form', array( $this, 'render_message_form' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'template_redirect', array( $this, 'prevent_message_cache' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );

		$actions = array(
			'spp_send_message'            => 'ajax_send_message',
			'spp_fetch_messages'          => 'ajax_fetch_messages',
			'spp_mark_thread_read'        => 'ajax_mark_thread_read',
			'spp_mark_notifications_read' => 'ajax_mark_notifications_read',
			'spp_message_preferences'     => 'ajax_message_preferences',
			'spp_message_recipients'      => 'ajax_recipients',
			'spp_ws_token'                => 'ajax_ws_token',
		);
		foreach ( $actions as $name => $handler ) {
			add_action( 'wp_ajax_' . $name, array( $this, $handler ) );
		}
	}

	/**
	 * Install the foundation table catalogue.
	 */
	public function create_messaging_tables(): void {
		SPP_DB::get_instance()->create_tables();
	}

	/**
	 * Return the account's verified messaging role.
	 *
	 * @param int $user_id Account ID.
	 * @return string Coach, player, or an empty string.
	 */
	public static function role( int $user_id ): string {
		$user = $user_id ? get_userdata( $user_id ) : false;
		if ( ! $user || SPP_Auth_Verification::is_pending( $user_id ) || ! user_can( $user, 'send_messages' ) ) {
			return '';
		}
		if ( in_array( 'spp_coach', $user->roles, true ) ) {
			return 'coach';
		}
		if ( in_array( 'spp_parent', $user->roles, true ) ) {
			return 'parent';
		}
		return in_array( 'spp_player', $user->roles, true ) ? 'player' : '';
	}

	/**
	 * Check an active paid plan for a verified sender or reader.
	 *
	 * @param int        $user_id    Account ID.
	 * @param array|null $membership Already loaded membership when available.
	 * @return bool
	 */
	public static function paid( int $user_id, ?array $membership = null ): bool {
		if ( '' === self::role( $user_id ) ) {
			return false;
		}
		$membership ??= spp_get_user_membership( $user_id );
		return 'active' === ( $membership['status'] ?? '' ) && in_array( $membership['type'], array( 'monthly', 'annual' ), true );
	}

	/**
	 * Enqueue messaging assets on eligible dashboard pages and embedded forms.
	 */
	public function enqueue_assets(): void {
		$post = get_queried_object();
		if ( ! $post instanceof WP_Post ) {
			return;
		}
		$path = is_page() ? (string) get_page_uri( $post ) : '';
		if ( 'dashboard' === $path || str_starts_with( $path, 'dashboard/' ) || has_shortcode( $post->post_content, 'spp_messages' )
			|| has_shortcode( $post->post_content, 'spp_message_form' ) || ( is_singular( 'player' ) && 'coach' === self::role( get_current_user_id() ) ) ) {
			$this->enqueue_view();
		}
	}

	/**
	 * Prevent shared caching of embedded private account content.
	 */
	public function prevent_message_cache(): void {
		$post = get_queried_object();
		if ( is_user_logged_in() && $post instanceof WP_Post
			&& ( has_shortcode( $post->post_content, 'spp_messages' ) || has_shortcode( $post->post_content, 'spp_message_form' ) ) ) {
			nocache_headers();
		}
	}

	/**
	 * Enqueue assets for a rendered messaging view.
	 */
	public function enqueue_view(): void {
		$user_id = get_current_user_id();
		$relationship_access = SPP_Guardian::parent_has_approved_player( $user_id )
			|| SPP_Guardian::player_has_approved_parent( $user_id )
			|| SPP_Message_Store::conversation_count( $user_id ) > 0;
		if ( wp_script_is( 'spp-messaging', 'enqueued' ) || ( ! self::paid( $user_id ) && ! $relationship_access ) ) {
			return;
		}
		$relay = $this->get_ws_settings();
		wp_enqueue_style( 'spp-dashboard', SPP_PLUGIN_URL . 'assets/css/dashboard.css', array(), SPP_VERSION );
		wp_enqueue_style( 'spp-messaging', SPP_PLUGIN_URL . 'assets/css/messaging.css', array( 'spp-dashboard' ), (string) filemtime( SPP_PLUGIN_DIR . 'assets/css/messaging.css' ) );
		wp_enqueue_script( 'spp-messaging', SPP_PLUGIN_URL . 'assets/js/messaging.js', array(), (string) filemtime( SPP_PLUGIN_DIR . 'assets/js/messaging.js' ), true );
		wp_localize_script(
			'spp-messaging',
			'sppMessaging',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'spp_messaging_nonce' ),
				'userId'  => $user_id,
				'wsUrl'   => $relay['enabled'] ? $relay['url'] : '',
				'wsNonce' => $relay['enabled'] ? wp_create_nonce( 'spp_ws_token_nonce' ) : '',
				'strings' => array(
					'error'       => __( 'Messaging is temporarily unavailable. Try again.', 'sports-player-platform' ),
					'sent'        => __( 'Message sent.', 'sports-player-platform' ),
					'open'        => __( 'Open conversation', 'sports-player-platform' ),
					'empty'       => __( 'No conversations yet.', 'sports-player-platform' ),
					'noNotices'   => __( 'You have no unread notifications.', 'sports-player-platform' ),
					'preferences' => __( 'Email preference saved.', 'sports-player-platform' ),
					'select'      => __( 'Select a contact', 'sports-player-platform' ),
					'noPlayers'   => __( 'No matching contacts found.', 'sports-player-platform' ),
				),
			)
		);
	}

	/**
	 * Register private inbox, notification and preference routes.
	 */
	public function register_rest_routes(): void {
		$routes = array(
			'/messages'                  => array(
				'GET'  => 'rest_get_conversations',
				'POST' => 'rest_send_message',
			),
			'/messages/(?P<id>\d+)'      => array( 'GET' => 'rest_get_thread' ),
			'/messages/(?P<id>\d+)/read' => array( 'POST' => 'rest_mark_thread_read' ),
			'/notifications'             => array( 'GET' => 'rest_get_notifications' ),
			'/notifications/read'        => array( 'POST' => 'rest_mark_notifications_read' ),
			'/messages/preferences'      => array(
				'GET'  => 'rest_get_preferences',
				'POST' => 'rest_update_preferences',
			),
		);

		foreach ( $routes as $path => $methods ) {
			$endpoints = array();
			foreach ( $methods as $method => $callback ) {
				$endpoints[] = array(
					'methods'             => $method,
					'callback'            => array( $this, $callback ),
					'permission_callback' => array( $this, 'rest_permission_check' ),
				);
			}
			register_rest_route( 'spp/v1', $path, $endpoints );
		}
	}

	/**
	 * Enforce cookie-session nonce and paid messaging capability.
	 *
	 * @param WP_REST_Request $request Request to authorize.
	 * @return bool
	 */
	public function rest_permission_check( WP_REST_Request $request ): bool {
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( ! $nonce ) {
			$value = $request->get_param( '_wpnonce' );
			$nonce = is_string( $value ) ? sanitize_text_field( $value ) : '';
		}
		$user_id = get_current_user_id();
		$related = SPP_Guardian::parent_has_approved_player( $user_id )
			|| SPP_Guardian::player_has_approved_parent( $user_id )
			|| SPP_Message_Store::conversation_count( $user_id ) > 0;
		return current_user_can( 'send_messages' ) && ( self::paid( $user_id ) || $related ) && (bool) wp_verify_nonce( $nonce, 'wp_rest' );
	}

	/**
	 * Report whether an account can send to the requested thread type.
	 *
	 * @param int  $user_id Account ID.
	 * @param bool $is_new_conversation Whether the account is composing a first message.
	 * @return true|WP_Error
	 */
	public function can_send_message( int $user_id, bool $is_new_conversation = false ): true|WP_Error {
		$membership = spp_get_user_membership( $user_id );
		$related = SPP_Guardian::parent_has_approved_player( $user_id ) || SPP_Guardian::player_has_approved_parent( $user_id );
		if ( ! self::paid( $user_id, $membership ) && ! $related && ! ( ! $is_new_conversation && SPP_Message_Store::conversation_count( $user_id ) > 0 ) ) {
			return SPP_Message_Store::error( 'spp_message_access', __( 'Use an eligible paid or approved family relationship to send messages.', 'sports-player-platform' ), 403 );
		}
		if ( self::paid( $user_id, $membership ) && 'monthly' === $membership['type'] && $this->get_monthly_sent_count( $user_id ) >= self::MONTHLY_PLAN_LIMIT ) {
			return SPP_Message_Store::error( 'spp_message_quota', __( 'You have sent 50 messages this month.', 'sports-player-platform' ), 429 );
		}
		return true;
	}

	/**
	 * Read the current calendar month's message usage.
	 *
	 * @param int $user_id Sending account ID.
	 * @return int
	 */
	public function get_monthly_sent_count( int $user_id ): int {
		$month = current_datetime()->modify( 'first day of this month' )->setTime( 0, 0 );
		return SPP_Message_Store::month_usage( $user_id, $month ) ?? 0;
	}

	/**
	 * Start a direct conversation through the legacy PHP entry point.
	 *
	 * @param int    $sender_id Sending account.
	 * @param array  $recipient_ids Single recipient.
	 * @param string $subject Conversation subject.
	 * @param string $message Message content.
	 * @return int Conversation ID or zero.
	 */
	public function send_message( int $sender_id, array $recipient_ids, string $subject, string $message ): int {
		if ( 1 !== count( $recipient_ids ) ) {
			return 0;
		}
		$result = $this->submit(
			$sender_id,
			array(
				'recipient_id' => reset( $recipient_ids ),
				'subject'      => $subject,
				'message'      => $message,
			)
		);
		return is_wp_error( $result ) ? 0 : $result['conversation_id'];
	}

	/**
	 * Reply through the legacy PHP entry point.
	 *
	 * @param int    $conversation_id Conversation ID.
	 * @param int    $sender_id Sending account.
	 * @param string $message Message content.
	 * @return int|WP_Error Message ID or error.
	 */
	public function reply_to_conversation( int $conversation_id, int $sender_id, string $message ): int|WP_Error {
		$result = $this->submit(
			$sender_id,
			array(
				'conversation_id' => $conversation_id,
				'message'         => $message,
			)
		);
		return is_wp_error( $result ) ? $result : $result['message_id'];
	}

	/**
	 * Return a paged inbox for an eligible participant.
	 *
	 * @param int $user_id Participant account.
	 * @param int $limit Maximum rows.
	 * @return array
	 */
	public function get_user_conversations( int $user_id, int $limit = SPP_Message_Store::PAGE_SIZE ): array {
		return self::paid( $user_id ) ? SPP_Message_Store::inbox( $user_id, $limit ) : array();
	}

	/**
	 * Read the most recent messages without altering their read status.
	 *
	 * @param int $conversation_id Conversation ID.
	 * @param int $user_id Participant account.
	 * @return array
	 */
	public function get_conversation_messages( int $conversation_id, int $user_id ): array {
		$thread = self::paid( $user_id ) ? SPP_Message_Store::conversation( $user_id, $conversation_id ) : null;
		return $thread ? SPP_Message_Store::history( $thread, $user_id )['messages'] : array();
	}

	/**
	 * Check eligibility and actual thread participation.
	 *
	 * @param int $user_id Participant account.
	 * @param int $conversation_id Conversation ID.
	 * @return bool
	 */
	public function can_user_access_conversation( int $user_id, int $conversation_id ): bool {
		return self::paid( $user_id ) && (bool) SPP_Message_Store::conversation( $user_id, $conversation_id );
	}

	/**
	 * Read the signed-in member's unread message count.
	 *
	 * @param int $user_id Account ID.
	 * @return int
	 */
	public function get_unread_count( int $user_id ): int {
		return self::paid( $user_id ) ? SPP_Message_Store::unread( $user_id ) : 0;
	}

	/**
	 * Read unread notices for an eligible member.
	 *
	 * @param int $user_id Account ID.
	 * @param int $limit Maximum notices.
	 * @return array
	 */
	public function get_unread_notifications( int $user_id, int $limit = 10 ): array {
		return self::paid( $user_id ) ? SPP_Message_Notifications::snapshot( $user_id, $limit )['items'] : array();
	}

	/**
	 * Mark the current snapshot as read through the legacy PHP entry point.
	 *
	 * @param int $user_id Account ID.
	 */
	public function mark_notifications_read( int $user_id ): void {
		if ( self::paid( $user_id ) ) {
			SPP_Message_Notifications::mark_read( $user_id, SPP_Message_Notifications::snapshot( $user_id )['through'] );
		}
	}

	/**
	 * Handle AJAX dispatch of a new message or reply.
	 */
	public function ajax_send_message(): void {
		$user = $this->verify_ajax( true );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked above and submit() validates each supported field.
		$this->ajax_result( $this->submit( $user, wp_unslash( $_POST ) ) );
	}

	/**
	 * Poll inbox state or fetch older messages without writing read state.
	 */
	public function ajax_fetch_messages(): void {
		$user   = $this->verify_ajax();
		$id     = self::id( self::request( 'conversation_id' ) );
		$after  = self::id( self::request( 'after_id' ) );
		$before = self::id( self::request( 'before_id' ) );
		$page   = max( 1, min( 10000, self::id( self::request( 'inbox_page' ) ) ) );

		$result = $id ? $this->thread_view( $user, $id, $after, $before ) : array();
		if ( is_wp_error( $result ) ) {
			$this->ajax_result( $result );
		}
		if ( ! $before ) {
			if ( '1' !== self::request( 'summary_only' ) ) {
				$result += $this->inbox_page( $user, $page );
			}
			$result['unread_total']  = SPP_Message_Store::unread( $user );
			$result['notifications'] = SPP_Message_Notifications::snapshot( $user );
		}
		$this->ajax_result( $result );
	}

	/**
	 * Acknowledge displayed incoming thread messages.
	 */
	public function ajax_mark_thread_read(): void {
		$user = $this->verify_ajax( true );
		$this->ajax_result( $this->acknowledge( $user, self::id( self::request( 'conversation_id' ) ), self::id( self::request( 'through' ) ) ) );
	}

	/**
	 * Mark an observed notification batch read.
	 */
	public function ajax_mark_notifications_read(): void {
		$user = $this->verify_ajax( true );
		$this->ajax_result( $this->acknowledge_notices( $user, self::id( self::request( 'through' ) ) ) );
	}

	/**
	 * Update the acting account's email preference.
	 */
	public function ajax_message_preferences(): void {
		$user = $this->verify_ajax( true );
		$this->ajax_result( $this->save_preference( $user, self::request( 'enabled' ) ) );
	}

	/**
	 * Search verified player names without returning account contact information.
	 */
	public function ajax_recipients(): void {
		$user = $this->verify_ajax();
		$text = wp_html_excerpt( sanitize_text_field( self::request( 'search' ) ), 80 );
		$recipients = $this->recipients( $text );
		$this->ajax_result( array( 'players' => $recipients, 'recipients' => $recipients ) );
	}

	/**
	 * List the actor's inbox through REST.
	 *
	 * @param WP_REST_Request $request Inbox page request.
	 * @return WP_REST_Response
	 */
	public function rest_get_conversations( WP_REST_Request $request ): WP_REST_Response {
		$page = max( 1, min( 10000, self::id( $request->get_param( 'page' ) ) ) );
		return new WP_REST_Response( $this->inbox_page( get_current_user_id(), $page )['conversations'] );
	}

	/**
	 * Read the actor's authorized thread without marking it read.
	 *
	 * @param WP_REST_Request $request Thread request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_get_thread( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$data = $this->thread_view( get_current_user_id(), self::id( $request['id'] ), self::id( $request['after_id'] ), self::id( $request['before_id'] ) );
		return is_wp_error( $data ) ? $data : new WP_REST_Response( $data['messages'], 200, array( 'X-SPP-Has-Older' => $data['older'] ? '1' : '0' ) );
	}

	/**
	 * Send a message through REST.
	 *
	 * @param WP_REST_Request $request Message request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_send_message( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$data = $this->submit( get_current_user_id(), $request->get_params() );
		return is_wp_error( $data ) ? $data : new WP_REST_Response( $data, $data['created'] ? 201 : 200 );
	}

	/**
	 * Mark the selected thread's displayed messages read through REST.
	 *
	 * @param WP_REST_Request $request Receipt request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_mark_thread_read( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$data = $this->acknowledge( get_current_user_id(), self::id( $request['id'] ), self::id( $request['through'] ) );
		return is_wp_error( $data ) ? $data : new WP_REST_Response( $data );
	}

	/**
	 * Fetch unread notices through REST.
	 *
	 * @return WP_REST_Response
	 */
	public function rest_get_notifications(): WP_REST_Response {
		return new WP_REST_Response( $this->get_unread_notifications( get_current_user_id() ) );
	}

	/**
	 * Acknowledge an observed batch of notices through REST.
	 *
	 * @param WP_REST_Request $request Receipt request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_mark_notifications_read( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$data = $this->acknowledge_notices( get_current_user_id(), self::id( $request['through'] ) );
		return is_wp_error( $data ) ? $data : new WP_REST_Response( $data );
	}

	/**
	 * Fetch the actor's email preference through REST.
	 *
	 * @return WP_REST_Response
	 */
	public function rest_get_preferences(): WP_REST_Response {
		return new WP_REST_Response( array( 'enabled' => SPP_Message_Notifications::email_enabled( get_current_user_id() ) ) );
	}

	/**
	 * Update the actor's email preference through REST.
	 *
	 * @param WP_REST_Request $request Preference request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function rest_update_preferences( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$data = $this->save_preference( get_current_user_id(), $request['enabled'] );
		return is_wp_error( $data ) ? $data : new WP_REST_Response( $data );
	}

	/**
	 * Render the paid inbox.
	 *
	 * @return string
	 */
	public function render_messages_page(): string {
		$user_id = get_current_user_id();
		$inbox   = $this->inbox_page( $user_id, 1 );
		$has_family = SPP_Guardian::parent_has_approved_player( $user_id ) || SPP_Guardian::player_has_approved_parent( $user_id );
		if ( ! self::paid( $user_id ) && empty( $inbox['conversations'] ) && ! $has_family ) {
			return self::access_notice();
		}
		$this->enqueue_view();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Navigation parameters only select read-only views.
		$page = isset( $_GET['inbox_page'] ) && is_string( $_GET['inbox_page'] ) ? max( 1, min( 10000, self::id( sanitize_text_field( wp_unslash( $_GET['inbox_page'] ) ) ) ) ) : 1;
		$id   = isset( $_GET['conversation'] ) && is_string( $_GET['conversation'] ) ? self::id( sanitize_text_field( wp_unslash( $_GET['conversation'] ) ) ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$inbox = $this->inbox_page( $user_id, $page );
		$id    = $id ? $id : ( $inbox['conversations'][0]['id'] ?? 0 );
		$open  = $id ? $this->thread_view( $user_id, $id ) : array();
		$view  = $inbox + array(
			'active_tab'    => 'messages',
			'user_id'       => $user_id,
			'page'          => $page,
			'thread'        => is_wp_error( $open ) ? array() : $open,
			'thread_error'  => is_wp_error( $open ) ? $open->get_error_message() : '',
			'compose'       => in_array( self::role( $user_id ), array( 'coach', 'parent', 'player' ), true ),
			'recipients'    => $this->recipients( '' ),
			'email_enabled' => SPP_Message_Notifications::email_enabled( $user_id ),
		);
		return self::template( 'dashboard/messages.php', $view );
	}

	/**
	 * Render a profile shortcut for a coach to message a specific player.
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render_message_form( $atts = array() ): string {
		$recipient = self::id( is_array( $atts ) ? ( $atts['recipient_id'] ?? null ) : null );
		$sender_role = self::role( get_current_user_id() );
		$recipient_role = self::role( $recipient );
		$pair = array( $sender_role, $recipient_role );
		$allowed = ( in_array( 'coach', $pair, true ) && in_array( 'player', $pair, true ) )
			|| ( in_array( 'coach', $pair, true ) && in_array( 'parent', $pair, true ) )
			|| ( in_array( 'parent', $pair, true ) && in_array( 'player', $pair, true ) );
		if ( ! $recipient || ! $allowed || ! SPP_Message_Store::relationship_allowed( get_current_user_id(), $recipient ) ) {
			return '';
		}
		$this->enqueue_view();
		return self::template(
			'dashboard/message-form.php',
			array(
				'recipient'  => $recipient,
				'recipients' => array(),
			)
		);
	}

	/**
	 * Render the messaging eligibility notice.
	 *
	 * @return string
	 */
	public static function access_notice(): string {
		$user  = wp_get_current_user();
		$label = in_array( 'spp_parent', $user->roles, true )
			? __( 'Parent/Guardian messaging becomes available after a player approves your relationship request.', 'sports-player-platform' )
			: __( 'Messaging is available to paid accounts and to Players replying to an existing coach conversation.', 'sports-player-platform' );
		return '<p>' . esc_html( $label ) . ' <a href="' . esc_url( spp_page_url( 'pricing' ) ) . '">' . esc_html__( 'Compare plans', 'sports-player-platform' ) . '</a></p>';
	}

	/**
	 * Validate a submission, persist it, and notify the recipient after commit.
	 *
	 * @param int   $user_id Sending account.
	 * @param array $input Unslashed request fields.
	 * @return array|WP_Error
	 */
	private function submit( int $user_id, array $input ): array|WP_Error {
		$conversation = self::id( $input['conversation_id'] ?? null );
		$recipient    = self::id( $input['recipient_id'] ?? null );
		$subject      = isset( $input['subject'] ) && is_string( $input['subject'] ) ? sanitize_text_field( $input['subject'] ) : __( 'New message', 'sports-player-platform' );
		$body         = isset( $input['message'] ) && is_string( $input['message'] ) ? sanitize_textarea_field( $input['message'] ) : '';
		$key          = $input['request_key'] ?? wp_generate_uuid4();

		if ( ! self::bounded_text( $body, self::MAX_MESSAGE_LENGTH ) || ( ! $conversation && ! self::bounded_text( $subject, self::MAX_SUBJECT_LENGTH ) ) ) {
			return SPP_Message_Store::error( 'spp_message_length', __( 'Enter a subject up to 120 characters and a message up to 2,000 characters.', 'sports-player-platform' ), 400 );
		}
		if ( ! is_string( $key ) || ! wp_is_uuid( $key, 4 ) || ( isset( $input['conversation_id'] ) && ! $conversation ) || ( ! $conversation && ! $recipient ) ) {
			return SPP_Message_Store::error( 'spp_message_input', __( 'Choose a valid conversation or player.', 'sports-player-platform' ), 400 );
		}

		$result = SPP_Message_Store::send( $user_id, $recipient, $conversation, $subject, $body, strtolower( $key ) );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( $result['created'] ) {
			SPP_Message_Notifications::email( $result['recipient_id'], $user_id, $result['conversation_id'] );
			$this->push_realtime_event(
				array(
					'event'    => 'message',
					'user_ids' => array( $user_id, $result['recipient_id'] ),
					'payload'  => array(),
				)
			);
		}
		unset( $result['recipient_id'] );
		$result['url'] = SPP_Message_Notifications::message_url( $result['conversation_id'] );
		return $result;
	}

	/**
	 * Read bounded history and determine whether this thread supports replies.
	 *
	 * @param int $user_id Participant account.
	 * @param int $id Conversation ID.
	 * @param int $after Poll cursor.
	 * @param int $before History cursor.
	 * @return array|WP_Error
	 */
	private function thread_view( int $user_id, int $id, int $after = 0, int $before = 0 ): array|WP_Error {
		$thread = SPP_Message_Store::conversation( $user_id, $id );
		if ( ! $thread ) {
			return SPP_Message_Store::error( 'spp_message_forbidden', __( 'This conversation is unavailable.', 'sports-player-platform' ), 403 );
		}
		$other = (int) $thread['user1_id'] === $user_id ? (int) $thread['user2_id'] : (int) $thread['user1_id'];
		return SPP_Message_Store::history( $thread, $user_id, $after, $before ) + array(
			'conversation_id' => $id,
			'subject'         => $thread['subject'],
			'can_reply'       => $other > 0 && SPP_Message_Store::pair_allowed( $thread, $user_id, $other ),
		);
	}

	/**
	 * Acknowledge incoming messages up to the specified position.
	 *
	 * @param int $user_id Acting participant.
	 * @param int $id Conversation ID.
	 * @param int $through Displayed message ID.
	 * @return array|WP_Error
	 */
	private function acknowledge( int $user_id, int $id, int $through ): array|WP_Error {
		$row = SPP_Message_Store::conversation( $user_id, $id );
		if ( ! $row || ! $through || ! SPP_Message_Store::mark_read( $row, $user_id, $through ) ) {
			return SPP_Message_Store::error( 'spp_message_receipt', __( 'The read receipt could not be saved.', 'sports-player-platform' ), 400 );
		}
		return array( 'unread_total' => SPP_Message_Store::unread( $user_id ) );
	}

	/**
	 * Acknowledge notices observed by the requesting account.
	 *
	 * @param int $user_id Acting account.
	 * @param int $through Notice cutoff.
	 * @return array|WP_Error
	 */
	private function acknowledge_notices( int $user_id, int $through ): array|WP_Error {
		if ( ! $through || ! SPP_Message_Notifications::mark_read( $user_id, $through ) ) {
			return SPP_Message_Store::error( 'spp_notice_receipt', __( 'Notifications could not be marked read.', 'sports-player-platform' ), 400 );
		}
		return array( 'notifications' => SPP_Message_Notifications::snapshot( $user_id ) );
	}

	/**
	 * Store a validated opt-in setting.
	 *
	 * @param int   $user_id Acting account.
	 * @param mixed $enabled Submitted preference.
	 * @return array|WP_Error
	 */
	private function save_preference( int $user_id, $enabled ): array|WP_Error {
		if ( ! in_array( $enabled, array( true, false, '1', '0' ), true ) || ! SPP_Message_Notifications::set_email( $user_id, (bool) $enabled ) ) {
			return SPP_Message_Store::error( 'spp_message_preference', __( 'The email preference could not be saved.', 'sports-player-platform' ), 400 );
		}
		return array( 'enabled' => (bool) $enabled );
	}

	/**
	 * List relation-eligible recipients for the active account.
	 *
	 * @param string $search Optional display-name lookup.
	 * @return array
	 */
	private function recipients( string $search ): array {
		$actor = self::role( get_current_user_id() );
		$args = array(
			'number'  => 30,
			'orderby' => 'display_name',
			'fields'  => array( 'ID', 'display_name' ),
		);
		if ( '' !== $search ) {
			$args['search']         = '*' . str_replace( '*', '', $search ) . '*';
			$args['search_columns'] = array( 'display_name' );
		}
		$roles = 'coach' === $actor
			? array( 'spp_player', 'spp_parent' )
			: ( 'parent' === $actor ? array( 'spp_player', 'spp_coach' ) : array( 'spp_parent' ) );
		$output = array();
		$args['role__in'] = $roles;
		foreach ( get_users( $args ) as $account ) {
			$id = (int) $account->ID;
			if ( '' !== self::role( $id ) && SPP_Message_Store::relationship_allowed( get_current_user_id(), $id ) ) {
				$output[] = array(
					'id'   => $id,
					'name' => sanitize_text_field( $account->display_name ),
				);
			}
		}
		return $output;
	}

	private function players( string $search ): array {
		return array_values(
			array_filter(
				$this->recipients( $search ),
				static fn( array $row ): bool => 'player' === self::role( (int) $row['id'] )
			)
		);
	}

	/**
	 * Build one inbox page and navigation links.
	 *
	 * @param int $user_id Viewer account.
	 * @param int $page Inbox page.
	 * @return array
	 */
	private function inbox_page( int $user_id, int $page ): array {
		$limit = SPP_Message_Store::PAGE_SIZE;
		$rows  = SPP_Message_Store::inbox( $user_id, $limit + 1, ( $page - 1 ) * $limit );
		$items = array_slice( $rows, 0, $limit );
		foreach ( $items as &$row ) {
			$row['url'] = add_query_arg( 'inbox_page', $page, SPP_Message_Notifications::message_url( $row['id'] ) );
		}
		unset( $row );
		return array(
			'conversations' => $items,
			'next_page'     => count( $rows ) > $limit ? add_query_arg( 'inbox_page', $page + 1, spp_page_url( 'dashboard/messages' ) ) : '',
			'previous_page' => $page > 1 ? add_query_arg( 'inbox_page', $page - 1, spp_page_url( 'dashboard/messages' ) ) : '',
		);
	}

	/**
	 * Check AJAX session and membership. Writes must use POST.
	 *
	 * @param bool $write Whether the request may change stored data.
	 * @return int
	 */
	private function verify_ajax( bool $write = false ): int {
		$user_id = get_current_user_id();
		$method  = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
		if ( $write && 'post' !== $method ) {
			$this->ajax_result( SPP_Message_Store::error( 'spp_message_method', __( 'Use POST to update messaging.', 'sports-player-platform' ), 405 ) );
		}
		$conversation_access = SPP_Message_Store::conversation_count( $user_id ) > 0;
		$relationship_access = SPP_Guardian::parent_has_approved_player( $user_id )
			|| SPP_Guardian::player_has_approved_parent( $user_id );
		if ( ! current_user_can( 'send_messages' ) || ( ! self::paid( $user_id ) && ! $conversation_access && ! $relationship_access ) || ! wp_verify_nonce( self::request( 'nonce' ), 'spp_messaging_nonce' ) ) {
			$this->ajax_result( SPP_Message_Store::error( 'spp_message_access', __( 'Sign in with an eligible account and reload the page.', 'sports-player-platform' ), 403 ) );
		}
		return $user_id;
	}

	/**
	 * Retrieve one scalar AJAX request field.
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private static function request( string $key ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Used to read the nonce and its verified actions. Scalars are sanitized below.
		$value = $_REQUEST[ $key ] ?? '';
		return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
	}

	/**
	 * Send a structured AJAX result.
	 *
	 * @param array|WP_Error $data Request outcome.
	 */
	private function ajax_result( array|WP_Error $data ): never {
		if ( is_wp_error( $data ) ) {
			wp_send_json_error( array( 'message' => $data->get_error_message() ), (int) ( $data->get_error_data()['status'] ?? 503 ) );
		}
		wp_send_json_success( $data );
		exit;
	}

	/**
	 * Parse a positive integer identifier.
	 *
	 * @param mixed $value Raw value.
	 * @return int
	 */
	private static function id( $value ): int {
		return is_int( $value ) || is_string( $value ) ? (int) filter_var( $value, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) ) : 0;
	}

	/**
	 * Validate required text and its character limit.
	 *
	 * @param string $value Sanitized text.
	 * @param int    $limit Maximum characters.
	 * @return bool
	 */
	private static function bounded_text( string $value, int $limit ): bool {
		return 1 === preg_match( '/\A.{1,' . $limit . '}\z/su', $value );
	}

	/**
	 * Render a messaging view.
	 *
	 * @param string $name Internal template path.
	 * @param array  $view Template data.
	 * @return string
	 */
	private static function template( string $name, array $view ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Included templates use this data.
		ob_start();
		require SPP_PLUGIN_DIR . 'templates/' . $name;
		return (string) ob_get_clean();
	}
}
