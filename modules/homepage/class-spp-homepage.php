<?php
/**
 * Public catalogue data for the Faast homepage.
 *
 * @package Sports_Player_Platform
 */

defined( 'ABSPATH' ) || exit;

final class SPP_Homepage {
	private const START = '_spp_event_start';
	private const REGISTRATION = '_spp_event_registration_deadline';

	public static function register_content(): void {
		register_post_type(
			'spp_event',
			array(
				'labels' => array(
					'name'          => __( 'Events', 'sports-player-platform' ),
					'singular_name' => __( 'Event', 'sports-player-platform' ),
				),
				'public'          => true,
				'has_archive'     => true,
				'rewrite'         => array( 'slug' => 'tournaments', 'with_front' => false ),
				'show_in_menu'    => false,
				'show_in_rest'    => true,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
			)
		);
		register_post_type(
			'spp_coach_profile',
			array(
				'labels' => array(
					'name'          => __( 'Coach Profiles', 'sports-player-platform' ),
					'singular_name' => __( 'Coach Profile', 'sports-player-platform' ),
				),
				'public'          => true,
				'has_archive'     => true,
				'rewrite'         => array( 'slug' => 'coach-profiles', 'with_front' => false ),
				'show_in_menu'    => false,
				'show_in_rest'    => true,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'supports'        => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
			)
		);
	}

	public static function register_rewrites(): void {
		global $wp_rewrite;
		if ( ! $wp_rewrite->using_permalinks() ) {
			return;
		}
		$rules = get_option( 'rewrite_rules', array() );
		if ( ! isset( $rules[ $wp_rewrite->root . 'tournaments/?$' ], $rules[ $wp_rewrite->root . 'coach-profiles/?$' ] ) ) {
			flush_rewrite_rules( false );
		}
	}

	public static function add_event_settings(): void {
		add_meta_box( 'spp-event-settings', __( 'Event Schedule', 'sports-player-platform' ), array( self::class, 'render_event_settings' ), 'spp_event' );
	}

	public static function render_event_settings( WP_Post $event ): void {
		wp_nonce_field( 'spp_event_schedule', 'spp_event_nonce' );
		foreach ( array(
			'spp_event_start'    => array( self::START, __( 'Event start', 'sports-player-platform' ) ),
			'spp_event_deadline' => array( self::REGISTRATION, __( 'Registration deadline (optional)', 'sports-player-platform' ) ),
		) as $field => list( $key, $label ) ) {
			$time = (int) get_post_meta( $event->ID, $key, true );
			?>
			<p>
				<label for="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $label ); ?></label><br>
				<input type="datetime-local" name="<?php echo esc_attr( $field ); ?>" id="<?php echo esc_attr( $field ); ?>"
					value="<?php echo esc_attr( $time ? wp_date( 'Y-m-d\\TH:i', $time ) : '' ); ?>">
			</p>
			<?php
		}
		printf(
			'<p>%s</p>',
			esc_html( sprintf( __( 'Dates use the WordPress site time zone (%s). Without a deadline, the countdown uses the event start.', 'sports-player-platform' ), wp_timezone_string() ) )
		);
	}

	public static function save_event_settings( int $post_id ): void {
		$nonce = $_POST['spp_event_nonce'] ?? '';
		if ( ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), 'spp_event_schedule' )
			|| ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$start = self::posted_event_date( 'spp_event_start' );
		$deadline = self::posted_event_date( 'spp_event_deadline' );
		if ( false === $start || false === $deadline || ( $deadline && ( ! $start || $deadline > $start ) ) ) {
			add_filter( 'redirect_post_location', static fn ( $url ) => add_query_arg( 'spp_event_schedule_error', '1', $url ) );
			return;
		}
		foreach ( array( self::START => $start, self::REGISTRATION => $deadline ) as $key => $time ) {
			if ( $time ) {
				update_post_meta( $post_id, $key, $time );
			} else {
				delete_post_meta( $post_id, $key );
			}
		}
	}

	private static function posted_event_date( string $field ): int|false {
		$value = $_POST[ $field ] ?? '';
		if ( ! is_string( $value ) ) {
			return false;
		}
		if ( '' === $value ) {
			return 0;
		}
		$value = wp_unslash( $value );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D', $value ) ) {
			return false;
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d\\TH:i', $value, wp_timezone() );
		return $date && $date->format( 'Y-m-d\\TH:i' ) === $value ? $date->getTimestamp() : false;
	}

	public static function event_notice(): void {
		$screen = get_current_screen();
		if ( $screen && 'spp_event' === $screen->post_type && '1' === ( $_GET['spp_event_schedule_error'] ?? '' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The event schedule was kept. Enter a valid start time and a registration deadline at or before the event start.', 'sports-player-platform' ) . '</p></div>';
		}
	}

	private static function event_query(): array {
		return array(
			'post_type'    => 'spp_event',
			'post_status'  => 'publish',
			'has_password' => false,
			'meta_query'   => array(
				'event_start' => array( 'key' => self::START, 'value' => time(), 'compare' => '>=', 'type' => 'UNSIGNED' ),
			),
			'orderby' => array( 'event_start' => 'ASC', 'ID' => 'ASC' ),
		);
	}

	public static function filter_event_archive( WP_Query $query ): void {
		if ( ! is_admin() && $query->is_main_query() && $query->is_post_type_archive( 'spp_event' ) ) {
			foreach ( self::event_query() as $key => $value ) {
				$query->set( $key, $value );
			}
		}
	}

	public static function upcoming_event(): ?array {
		$posts = get_posts( self::event_query() + array( 'posts_per_page' => 1 ) );
		if ( ! $posts ) {
			return null;
		}
		$event = $posts[0];
		$start = (int) get_post_meta( $event->ID, self::START, true );
		$deadline = (int) get_post_meta( $event->ID, self::REGISTRATION, true );
		$registration_open = $deadline > time() && $deadline <= $start;
		return array(
			'title'          => get_the_title( $event ),
			'url'            => get_permalink( $event ),
			'image'          => get_post_thumbnail_id( $event ),
			'deadline'       => $registration_open ? $deadline : $start,
			'countdown_label' => $registration_open
				? __( 'Time until registration closes', 'sports-player-platform' )
				: __( 'Time until the event starts', 'sports-player-platform' ),
		);
	}

	public static function event_details( $content ) {
		if ( ! is_string( $content ) || ! is_singular( 'spp_event' ) || (int) get_the_ID() !== get_queried_object_id() || post_password_required() ) {
			return $content;
		}
		$start = (int) get_post_meta( get_the_ID(), self::START, true );
		$deadline = (int) get_post_meta( get_the_ID(), self::REGISTRATION, true );
		$format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		$details = $start ? sprintf( '<p>%s</p>', esc_html( sprintf( __( 'Event starts %s.', 'sports-player-platform' ), wp_date( $format, $start ) ) ) ) : '';
		if ( $deadline && $start && $deadline <= $start ) {
			$details .= sprintf( '<p>%s</p>', esc_html( sprintf( __( 'Registration closes %s.', 'sports-player-platform' ), wp_date( $format, $deadline ) ) ) );
		}
		return $details . $content;
	}

	public static function coaches(): array {
		return get_posts(
			array(
				'post_type'      => 'spp_coach_profile',
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => 12,
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC' ),
			)
		);
	}

	public static function rankings(): array {
		global $wpdb;
		$categories = $wpdb->get_results( "SELECT id, name FROM {$wpdb->prefix}spp_ranking_categories WHERE is_active = 1 ORDER BY name, id" );
		$rankings = array();
		$ids = array();
		foreach ( $categories as $category ) {
			$rows = $wpdb->get_results( $wpdb->prepare(
				"SELECT p.ID AS player_id, MIN(r.ranking_position) AS rank_position
				FROM {$wpdb->prefix}spp_rankings r INNER JOIN {$wpdb->posts} p ON p.ID = r.player_id
				WHERE r.ranking_category_id = %d AND p.post_type = 'player' AND p.post_status = 'publish' AND p.post_password = ''
				GROUP BY p.ID ORDER BY rank_position, p.ID LIMIT 5",
				$category->id
			) );
			if ( $rows ) {
				$rankings[] = array( 'id' => (int) $category->id, 'name' => $category->name, 'players' => $rows );
				array_push( $ids, ...array_column( $rows, 'player_id' ) );
			}
		}
		if ( $ids ) {
			_prime_post_caches( $ids, false, true );
		}
		return $rankings;
	}
}
