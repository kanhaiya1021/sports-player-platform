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
	 * Enqueue assets early on pages that include the pricing shortcode.
	 */
	public static function maybe_enqueue(): void {
		if ( self::has_shortcode() ) {
			self::enqueue();
		}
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
			'plans'      => SPP_Payment::get_plans(),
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
	 * Return the plan comparison with the relevant account roles.
	 *
	 * @return array
	 */
	private static function comparison(): array {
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
