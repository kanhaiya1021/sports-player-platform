<?php
/**
 * One resumable hosted checkout per account.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Protect subscription creation from repeated submissions and ambiguous provider timeouts.
 */
final class SPP_Payment_Checkout {
	private const META = 'spp_checkout_attempt';

	/**
	 * Start or resume a checkout under the account's billing lock.
	 *
	 * @param int   $user_id Account ID.
	 * @param array $plan    Selected paid plan.
	 * @return string|WP_Error Hosted approval URL or an actionable error.
	 */
	public static function start( int $user_id, array $plan ): string|WP_Error {
		$result = SPP_Payment::provider_error();
		SPP_DB::with_lock(
			'billing-user-' . $user_id,
			static function () use ( $user_id, $plan, &$result ): bool {
				$result = self::open( $user_id, $plan );
				return ! is_wp_error( $result );
			}
		);
		return $result;
	}

	/**
	 * Read the pending plan for pricing controls.
	 *
	 * @param int $user_id Account ID.
	 * @return string Plan key.
	 */
	public static function pending_plan( int $user_id ): string {
		$attempt = get_user_meta( $user_id, self::META, true );
		return is_array( $attempt ) ? (string) ( $attempt['plan'] ?? '' ) : '';
	}

	/**
	 * Match new provider metadata to the local purchasing account and attempt.
	 *
	 * @param int    $user_id  Account ID.
	 * @param string $provider Gateway name.
	 * @param string $plan     Membership plan key.
	 * @param mixed  $token    Checkout token from verified provider metadata.
	 * @param string $plan_id  PayPal plan ID when available.
	 * @return bool
	 */
	public static function matches( int $user_id, string $provider, string $plan, $token, string $plan_id = '' ): bool {
		$attempt = get_user_meta( $user_id, self::META, true );
		return is_array( $attempt ) && $attempt['provider'] === $provider && $attempt['plan'] === $plan
			&& is_string( $token ) && hash_equals( $attempt['key'], $token )
			&& ( '' === $plan_id || ( $attempt['provider_plan'] ?? '' ) === $plan_id );
	}

	/**
	 * Release the reservation after a matching subscription is persisted.
	 *
	 * @param int    $user_id  Account ID.
	 * @param string $provider Gateway name.
	 * @param string $plan     Membership plan key.
	 * @param mixed  $token    Verified checkout token.
	 */
	public static function settle( int $user_id, string $provider, string $plan, $token ): void {
		if ( self::matches( $user_id, $provider, $plan, $token ) ) {
			delete_user_meta( $user_id, self::META );
		}
	}

	/**
	 * Reuse a previous attempt after checking its state.
	 *
	 * @param int   $user_id Account ID.
	 * @param array $plan    Selected paid plan.
	 * @return string|WP_Error
	 */
	private static function open( int $user_id, array $plan ): string|WP_Error {
		if ( SPP_Membership::get_instance()->has_recurring_subscription( $user_id ) ) {
			return new WP_Error( 'spp_existing_subscription', __( 'Manage your existing subscription before starting a new one.', 'sports-player-platform' ), 409 );
		}

		$settings = get_option( 'spp_settings', array() );
		$provider = SPP_Payment::active_gateway();
		$attempt  = get_user_meta( $user_id, self::META, true );
		if ( is_array( $attempt ) && self::scope( $attempt['provider'], $settings ) !== $attempt['scope'] ) {
			return new WP_Error( 'spp_checkout_gateway_changed', __( 'An earlier checkout used a different payment configuration. Contact support to resolve it before starting again.', 'sports-player-platform' ), 409 );
		}

		if ( ! empty( $attempt['remote_id'] ) ) {
			$gateway = SPP_Payment::get_instance()->get_gateway( $attempt['provider'] );
			$state   = $gateway->checkout_state( $attempt['remote_id'] );
			if ( is_wp_error( $state ) ) {
				return $state;
			}
			if ( 'closed' === $state ) {
				delete_user_meta( $user_id, self::META );
				$attempt = null;
			} elseif ( 'complete' === $state ) {
				return new WP_Error( 'spp_checkout_processing', __( 'The provider received your checkout. Check My Membership for payment confirmation.', 'sports-player-platform' ), 409 );
			} elseif ( $plan['id'] === $attempt['plan'] ) {
				return $attempt['url'];
			}
		}

		if ( is_array( $attempt ) && $plan['id'] !== $attempt['plan'] ) {
			return new WP_Error( 'spp_checkout_pending', __( 'You have a checkout in progress. Resume the original plan to continue.', 'sports-player-platform' ), 409 );
		}
		if ( is_array( $attempt ) && $attempt['time'] < time() - 20 * HOUR_IN_SECONDS ) {
			return new WP_Error( 'spp_checkout_unknown', __( 'Contact support to confirm your previous checkout before starting again.', 'sports-player-platform' ), 409 );
		}

		if ( ! is_array( $attempt ) ) {
			$attempt = array(
				'key'      => wp_generate_uuid4(),
				'provider' => $provider,
				'plan'     => $plan['id'],
				'scope'    => self::scope( $provider, $settings ),
				'time'     => time(),
			);
			if ( 'paypal' === $provider ) {
				$attempt['provider_plan'] = $settings[ 'spp_paypal_' . $plan['id'] . '_plan_id' ];
			}
			if ( ! update_user_meta( $user_id, self::META, $attempt ) ) {
				return SPP_Payment::provider_error();
			}
		}

		$gateway = SPP_Payment::get_instance()->get_gateway( $attempt['provider'] );
		$session = $gateway->create_session( $plan, $user_id, $attempt );
		if ( is_wp_error( $session ) ) {
			if ( 422 === $session->get_error_data() ) {
				delete_user_meta( $user_id, self::META );
			}
			return $session;
		}

		$attempt['remote_id'] = $session['id'];
		$attempt['url']       = $session['url'];
		if ( ! update_user_meta( $user_id, self::META, $attempt ) ) {
			return SPP_Payment::provider_error();
		}
		return $session['url'];
	}

	/**
	 * Fingerprint the merchant configuration tied to an attempt.
	 *
	 * @param string $provider Gateway name.
	 * @param array  $settings Gateway settings.
	 * @return string
	 */
	private static function scope( string $provider, array $settings ): string {
		$identifier = 'paypal' === $provider
			? (string) ( $settings['spp_paypal_client_id'] ?? '' ) . ':' . (int) ! empty( $settings['spp_paypal_sandbox'] )
			: (string) ( $settings['spp_stripe_secret_key'] ?? '' );
		return hash_hmac( 'sha256', $identifier, wp_salt( 'auth' ) );
	}
}
