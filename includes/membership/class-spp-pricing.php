<?php
/**
 * Public pricing shortcode and its assets.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Present the paid plans and safe checkout entry points.
 */
final class SPP_Pricing {
	/**
	 * Return the shared plan catalogue used by pricing views and checkout.
	 *
	 * Saved plan fields override the current defaults, so installs without the
	 * new option keep the existing plans and rates.
	 *
	 * @return array
	 */
	public static function get_plans(): array {
		$defaults = self::default_plans();
		$option   = get_option( 'spp_pricing', array() );
		$option   = is_array( $option ) ? $option : array();
		$stored   = isset( $option['plans'] ) && is_array( $option['plans'] ) ? $option['plans'] : $option;
		$featured = array_key_exists( 'featured', $option ) && is_string( $option['featured'] )
			? sanitize_key( $option['featured'] )
			: null;

		if ( null === $featured || ( '' !== $featured && ! isset( $defaults[ $featured ] ) ) ) {
			$featured = '';
			foreach ( $defaults as $default_id => $default_plan ) {
				if ( ! empty( $default_plan['popular'] ) ) {
					$featured = $default_id;
					break;
				}
			}
		}

		$plans = array();
		foreach ( $defaults as $plan_id => $default ) {
			$saved = isset( $stored[ $plan_id ] ) && is_array( $stored[ $plan_id ] ) ? $stored[ $plan_id ] : array();
			$plan  = $default;

			foreach ( array( 'name', 'price', 'interval_label', 'description', 'features', 'cta' ) as $key ) {
				if ( array_key_exists( $key, $saved ) ) {
					$plan[ $key ] = $saved[ $key ];
				}
			}

			$plan['id']             = $plan_id;
			$plan['name']           = is_string( $plan['name'] ) && '' !== trim( $plan['name'] ) ? $plan['name'] : $default['name'];
			$plan['price']          = is_numeric( $plan['price'] ) && is_finite( (float) $plan['price'] ) ? max( 0.0, (float) $plan['price'] ) : $default['price'];
			if ( 'free' === $plan_id ) {
				$plan['price'] = 0.0;
			}
			$plan['interval_label'] = is_string( $plan['interval_label'] ) && '' !== trim( $plan['interval_label'] ) ? $plan['interval_label'] : $default['interval_label'];
			$plan['description']    = is_string( $plan['description'] ) ? $plan['description'] : $default['description'];
			$plan['features']       = self::normalize_features( $plan['features'] );
			$plan['cta']            = is_string( $plan['cta'] ) && '' !== trim( $plan['cta'] ) ? $plan['cta'] : $default['cta'];
			$plan['popular']        = $featured === $plan_id;

			$plans[ $plan_id ] = $plan;
		}

		return $plans;
	}

	/**
	 * Return the built-in plan values used when the shared option is empty.
	 *
	 * Descriptions, features and calls to action migrate the values currently
	 * shown by the homepage and pricing page.
	 *
	 * @return array
	 */
	public static function default_plans(): array {
		$features = self::comparison_features();

		return array(
			'free'    => array(
				'id'             => 'free',
				'name'           => __( 'Free', 'sports-player-platform' ),
				'price'          => 0.00,
				'currency'       => 'USD',
				'interval'       => 'forever',
				'interval_label' => __( 'Forever', 'sports-player-platform' ),
				'description'    => __( 'Browse athletes and explore player rankings.', 'sports-player-platform' ),
				'features'       => $features['free'],
				'cta'            => __( 'Get started free', 'sports-player-platform' ),
				'popular'        => false,
			),
			'monthly' => array(
				'id'             => 'monthly',
				'name'           => __( 'Monthly', 'sports-player-platform' ),
				'price'          => 29.00,
				'currency'       => 'USD',
				'interval'       => 'month',
				'interval_label' => __( 'per month', 'sports-player-platform' ),
				'description'    => __( 'Get monthly access to recruiting features for eligible accounts.', 'sports-player-platform' ),
				'features'       => $features['monthly'],
				'cta'            => __( 'Continue to checkout', 'sports-player-platform' ),
				'popular'        => false,
			),
			'annual'  => array(
				'id'             => 'annual',
				'name'           => __( 'Annual', 'sports-player-platform' ),
				'price'          => 249.00,
				'currency'       => 'USD',
				'interval'       => 'year',
				'interval_label' => __( 'per year', 'sports-player-platform' ),
				'description'    => __( 'Get a full year of access to recruiting features for eligible accounts.', 'sports-player-platform' ),
				'features'       => $features['annual'],
				'cta'            => __( 'Continue to checkout', 'sports-player-platform' ),
				'popular'        => true,
			),
		);
	}

	/**
	 * Format a plan amount for the shared pricing displays.
	 *
	 * @param array $plan Plan data.
	 * @return string
	 */
	public static function format_price( array $plan ): string {
		$price    = (float) ( $plan['price'] ?? 0 );
		$decimals = fmod( $price, 1.0 ) ? 2 : 0;
		return '$' . number_format_i18n( $price, $decimals );
	}

	/**
	 * Enqueue assets early on pages that include the pricing shortcode.
	 */
	public static function maybe_enqueue(): void {
		if ( self::has_shortcode() ) {
			self::enqueue();
		}
		if ( self::is_pricing_page() ) {
			$dependencies = array( 'spp-pricing' );
			if ( function_exists( 'amelia_render_home_block' ) ) {
				wp_enqueue_style( 'amelia-home', get_theme_file_uri( 'assets/css/main.css' ), array(), (string) filemtime( get_theme_file_path( 'assets/css/main.css' ) ) );
				wp_enqueue_style( 'amelia-responsive', get_theme_file_uri( 'assets/css/responsive.css' ), array( 'amelia-home' ), wp_get_theme()->get( 'Version' ) );
				wp_enqueue_script( 'amelia-home', get_theme_file_uri( 'assets/js/main.js' ), array(), (string) filemtime( get_theme_file_path( 'assets/js/main.js' ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
				$dependencies[] = 'amelia-responsive';
			}
			wp_enqueue_style( 'spp-pricing-landing', SPP_PLUGIN_URL . 'assets/css/pricing-landing.css', $dependencies, (string) filemtime( SPP_PLUGIN_DIR . 'assets/css/pricing-landing.css' ) );
		}
	}

	private static function is_pricing_page(): bool {
		$page = spp_configured_page( 'pricing' ) ?? get_page_by_path( 'pricing' );
		return is_page() && $page instanceof WP_Post && $page->ID === get_queried_object_id() && self::has_shortcode() && ! post_password_required( $page );
	}

	public static function page_template( string $template ): string {
		return self::is_pricing_page() ? SPP_PLUGIN_DIR . 'templates/membership/pricing-page.php' : $template;
	}

	/**
	 * Keep account-specific pricing and member-only contact data out of shared caches.
	 */
	public static function protect_account_views(): void {
		if ( is_user_logged_in() && ( self::has_shortcode() || is_singular( 'player' ) ) ) {
			nocache_headers();
		}
	}

	/**
	 * Resolve a support destination configured by the site administrator.
	 *
	 * @return string
	 */
	public static function support_url(): string {
		$settings = get_option( 'spp_settings', array() );
		return esc_url_raw( $settings['spp_priority_support_url'] ?? '', array( 'http', 'https' ) );
	}

	/**
	 * Render pricing with viewer-specific checkout controls.
	 *
	 * @return string
	 */
	public static function render(): string {
		self::enqueue();
		$user_id      = get_current_user_id();
		$membership   = $user_id ? spp_get_user_membership( $user_id ) : null;
		$can_checkout = $user_id && current_user_can( 'read' ) && ! SPP_Auth_Verification::is_pending( $user_id );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only return notice.
		$returned = isset( $_GET['spp_payment'] ) && is_string( $_GET['spp_payment'] ) && 'cancelled' === sanitize_key( wp_unslash( $_GET['spp_payment'] ) );
		$view     = array(
			'plans'      => self::get_plans(),
			'current'    => ! $user_id ? '' : ( 'active' === ( $membership['status'] ?? '' ) ? $membership['type'] : 'free' ),
			'available'  => SPP_Payment::checkout_enabled(),
			'can_buy'    => $can_checkout,
			'is_member'  => $user_id > 0,
			'manage'     => $can_checkout && SPP_Membership::get_instance()->has_recurring_subscription( $user_id ),
			'pending'    => $can_checkout ? SPP_Payment_Checkout::pending_plan( $user_id ) : '',
			'cancelled'  => $returned,
			'comparison' => self::comparison(),
		);

		ob_start();
		require SPP_PLUGIN_DIR . 'templates/membership/pricing-table.php';
		return (string) ob_get_clean();
	}

	/**
	 * Build default plan feature lists from the existing comparison rows.
	 *
	 * @return array<string, string[]>
	 */
	private static function comparison_features(): array {
		$features = array(
			'free'    => array(),
			'monthly' => array(),
			'annual'  => array(),
		);
		$columns  = array_keys( $features );

		foreach ( self::comparison() as $row ) {
			foreach ( $columns as $index => $plan_id ) {
				$value = $row[ $index + 1 ] ?? '';
				if ( __( 'Unavailable', 'sports-player-platform' ) === $value ) {
					continue;
				}
				$features[ $plan_id ][] = __( 'Included', 'sports-player-platform' ) === $value ? $row[0] : $row[0] . ' · ' . $value;
			}
		}

		return $features;
	}

	/**
	 * Normalize stored features to a plain list of strings.
	 *
	 * @param mixed $features Saved feature values.
	 * @return string[]
	 */
	private static function normalize_features( $features ): array {
		if ( ! is_array( $features ) ) {
			return array();
		}

		$normalized = array();
		foreach ( $features as $feature ) {
			if ( is_array( $feature ) ) {
				$feature = $feature['text'] ?? '';
			}
			if ( is_string( $feature ) && '' !== trim( $feature ) ) {
				$normalized[] = $feature;
			}
		}
		return $normalized;
	}

	/**
	 * Return the plan comparison with the relevant account roles.
	 *
	 * @return array
	 */
	public static function comparison(): array {
		$yes = __( 'Included', 'sports-player-platform' );
		$no  = __( 'Unavailable', 'sports-player-platform' );
		$all = __( 'Unlimited', 'sports-player-platform' );

		$rows = array(
			array( __( 'Browse the player directory', 'sports-player-platform' ), $yes, $yes, $yes ),
			array( __( 'Recruiting contacts (Coach and Parent accounts)', 'sports-player-platform' ), $no, $yes, $yes ),
			array( __( 'Direct messages (Coach and Player accounts)', 'sports-player-platform' ), $no, __( '50 per month', 'sports-player-platform' ), $all ),
			array( __( 'Recruiting lists (Coach accounts)', 'sports-player-platform' ), $no, __( '5 active lists', 'sports-player-platform' ), $all ),
		);
		if ( '' !== self::support_url() ) {
			$rows[] = array( __( 'Priority support', 'sports-player-platform' ), $no, $no, $yes );
		}
		return $rows;
	}

	/**
	 * Check the queried post for a pricing shortcode.
	 *
	 * @return bool
	 */
	private static function has_shortcode(): bool {
		$post = get_queried_object();
		return $post instanceof WP_Post && has_shortcode( $post->post_content, 'spp_pricing_table' );
	}

	/**
	 * Load checkout assets only on pricing views.
	 */
	private static function enqueue(): void {
		wp_enqueue_style( 'spp-pricing', SPP_PLUGIN_URL . 'assets/css/pricing.css', array(), (string) filemtime( SPP_PLUGIN_DIR . 'assets/css/pricing.css' ) );
		wp_enqueue_script( 'spp-pricing', SPP_PLUGIN_URL . 'assets/js/pricing.js', array(), (string) filemtime( SPP_PLUGIN_DIR . 'assets/js/pricing.js' ), true );
	}
}
