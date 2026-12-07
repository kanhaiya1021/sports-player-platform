<?php
/** Tournament archive presentation and editable event information. */
defined( 'ABSPATH' ) || exit;

final class SPP_Tournaments {
	private const FIELDS = array(
		'location' => 'Venue / location',
		'fee' => 'Entry fee display',
		'registration_url' => 'Registration URL',
		'tags' => 'Event details (one per line)',
	);

	public static function register(): void {
		add_action( 'init', array( self::class, 'categories' ), 11 );
		add_action( 'pre_get_posts', array( self::class, 'filter_archive' ), 20 );
		add_filter( 'template_include', array( self::class, 'template' ), 20 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ) );
		add_action( 'add_meta_boxes_spp_event', array( self::class, 'add_fields' ) );
		add_action( 'save_post_spp_event', array( self::class, 'save_fields' ) );
	}

	public static function categories(): void {
		register_taxonomy( 'spp_event_category', 'spp_event', array(
			'labels' => array( 'name' => __( 'Tournament Categories', 'sports-player-platform' ), 'singular_name' => __( 'Tournament Category', 'sports-player-platform' ) ),
			'hierarchical' => true,
			'public' => false,
			'show_ui' => true,
			'show_in_rest' => true,
			'rewrite' => false,
		) );
	}

	public static function category(): int {
		$value = $_GET['tournament_category'] ?? '';
		return is_string( $value ) ? absint( $value ) : 0;
	}

	public static function filter_archive( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'spp_event' ) ) {
			return;
		}
		$query->set( 'posts_per_page', 6 );
		if ( self::category() ) {
			$query->set( 'tax_query', array( array( 'taxonomy' => 'spp_event_category', 'field' => 'term_id', 'terms' => self::category() ) ) );
		}
	}

	public static function template( string $template ): string {
		if ( is_post_type_archive( 'spp_event' ) ) {
			return SPP_PLUGIN_DIR . 'templates/tournament/archive-tournament.php';
		}
		return is_singular( 'spp_event' ) ? SPP_PLUGIN_DIR . 'templates/tournament/single-tournament.php' : $template;
	}

	public static function assets(): void {
		if ( ! is_post_type_archive( 'spp_event' ) && ! is_singular( 'spp_event' ) ) {
			return;
		}
		$dependencies = array();
		if ( function_exists( 'amelia_render_home_block' ) ) {
			wp_enqueue_style( 'amelia-home', get_theme_file_uri( 'assets/css/main.css' ), array(), (string) filemtime( get_theme_file_path( 'assets/css/main.css' ) ) );
			wp_enqueue_style( 'amelia-responsive', get_theme_file_uri( 'assets/css/responsive.css' ), array( 'amelia-home' ), wp_get_theme()->get( 'Version' ) );
			wp_enqueue_script( 'amelia-home', get_theme_file_uri( 'assets/js/main.js' ), array(), (string) filemtime( get_theme_file_path( 'assets/js/main.js' ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
			$dependencies[] = 'amelia-responsive';
		}
		if ( is_post_type_archive( 'spp_event' ) ) {
			wp_enqueue_style( 'spp-tournaments', SPP_PLUGIN_URL . 'assets/css/tournaments.css', $dependencies, (string) filemtime( SPP_PLUGIN_DIR . 'assets/css/tournaments.css' ) );
			wp_enqueue_script( 'spp-tournaments', SPP_PLUGIN_URL . 'assets/js/tournaments.js', array(), (string) filemtime( SPP_PLUGIN_DIR . 'assets/js/tournaments.js' ), true );
		} else {
			wp_enqueue_style( 'spp-tournament-single', SPP_PLUGIN_URL . 'assets/css/tournament-single.css', $dependencies, (string) filemtime( SPP_PLUGIN_DIR . 'assets/css/tournament-single.css' ) );
		}
	}

	public static function add_fields(): void {
		add_meta_box( 'spp-tournament-details', __( 'Tournament Details', 'sports-player-platform' ), array( self::class, 'render_fields' ), 'spp_event' );
	}

	public static function render_fields( WP_Post $post ): void {
		wp_nonce_field( 'spp_tournament_details', 'spp_tournament_nonce' );
		foreach ( self::FIELDS as $key => $label ) {
			$value = get_post_meta( $post->ID, '_spp_event_' . $key, true );
			?>
			<p><label for="spp-event-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( translate( $label, 'sports-player-platform' ) ); ?></label><br>
			<?php if ( 'tags' === $key ): ?>
				<textarea class="widefat" rows="4" id="spp-event-<?php echo esc_attr( $key ); ?>" name="spp_event_<?php echo esc_attr( $key ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
			<?php else: ?>
				<input class="widefat" type="<?php echo 'registration_url' === $key ? 'url' : 'text'; ?>" id="spp-event-<?php echo esc_attr( $key ); ?>" name="spp_event_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php endif; ?></p>
			<?php
		}
		echo '<p class="description">' . esc_html__( 'Use the featured image for event artwork, the excerpt for a summary, and Tournament Categories for the directory filters. The entry fee is display text. Registration links open the saved destination.', 'sports-player-platform' ) . '</p>';
	}

	public static function save_fields( int $post_id ): void {
		$nonce = $_POST['spp_tournament_nonce'] ?? '';
		if ( ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), 'spp_tournament_details' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		foreach ( self::FIELDS as $key => $label ) {
			$value = $_POST[ 'spp_event_' . $key ] ?? null;
			if ( ! is_string( $value ) ) {
				continue;
			}
			$value = wp_unslash( $value );
			if ( 'registration_url' === $key ) {
				$value = esc_url_raw( $value, array( 'http', 'https' ) );
			} elseif ( 'tags' === $key ) {
				$value = sanitize_textarea_field( $value );
			} else {
				$value = sanitize_text_field( $value );
			}
			update_post_meta( $post_id, '_spp_event_' . $key, $value );
		}
	}
}
