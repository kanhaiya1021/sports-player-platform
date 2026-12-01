<?php
/**
 * Stripe hosted checkout and signed subscription events.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stripe gateway using the WordPress HTTP API.
 */
final class SPP_Stripe implements SPP_Payment_Gateway {
	private const API = 'https://api.stripe.com/v1';

	/**
	 * Signed payload authenticated for this request.
	 *
	 * @var array
	 */
	private array $event = array();

	/**
	 * Request that supplied the authenticated event.
	 *
	 * @var WP_REST_Request|null
	 */
	private ?WP_REST_Request $verified_request = null;

	/**
	 * Create one hosted checkout per idempotency key.
	 *
	 * @param array $plan    Paid plan.
	 * @param int   $user_id Account ID.
	 * @param array $attempt Local reservation.
	 * @return array|WP_Error
	 */
	public function create_session( array $plan, int $user_id, array $attempt ): array|WP_Error {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return SPP_Payment::provider_error();
		}

		$response = $this->api(
			'POST',
			'/checkout/sessions',
			array(
				'mode'                                     => 'subscription',
				'expires_at'                               => $attempt['time'] + HOUR_IN_SECONDS,
				'client_reference_id'                      => (string) $user_id,
				'customer_email'                           => $user->user_email,
				'success_url'                              => add_query_arg( 'spp_payment', 'success', spp_page_url( 'dashboard/membership' ) ),
				'cancel_url'                               => add_query_arg( 'spp_payment', 'cancelled', spp_page_url( 'pricing' ) ),
				'subscription_data[metadata][spp_user_id]' => (string) $user_id,
				'subscription_data[metadata][spp_plan_id]' => $plan['id'],
				'subscription_data[metadata][spp_checkout]' => $attempt['key'],
				'line_items[0][quantity]'                  => 1,
				'line_items[0][price_data][currency]'      => strtolower( $plan['currency'] ),
				'line_items[0][price_data][unit_amount]'   => (int) round( $plan['price'] * 100 ),
				'line_items[0][price_data][product_data][name]' => 'Sports Player Platform ' . ucfirst( $plan['id'] ),
				'line_items[0][price_data][recurring][interval]' => $plan['interval'],
			),
			$attempt['key']
		);

		if ( 400 === wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'spp_stripe_checkout_rejected', __( 'Stripe rejected the checkout request. Try again or contact support.', 'sports-player-platform' ), 422 );
		}
		$data = $this->decode( $response );
		if ( ! SPP_Payment::valid_id( $data['id'] ?? null, 'cs_' ) || ! SPP_Payment::valid_url( $data['url'] ?? null, array( 'checkout.stripe.com' ) ) ) {
			return SPP_Payment::provider_error();
		}
		return array(
			'id'  => $data['id'],
			'url' => $data['url'],
		);
	}

	/**
	 * Look up an earlier session before allowing a replacement.
	 *
	 * @param string $id Session ID.
	 * @return string|WP_Error
	 */
	public function checkout_state( string $id ): string|WP_Error {
		$data  = $this->decode( $this->api( 'GET', '/checkout/sessions/' . rawurlencode( $id ) ) );
		$state = ( $data['id'] ?? null ) === $id ? ( $data['status'] ?? '' ) : '';
		return match ( $state ) {
			'open', 'complete' => $state,
			'expired'          => 'closed',
			default            => SPP_Payment::provider_error(),
		};
	}

	/**
	 * Validate the raw body using Stripe's timestamped HMAC.
	 *
	 * @param WP_REST_Request $request Webhook request.
	 * @return bool|WP_Error
	 */
	public function authorize_webhook( WP_REST_Request $request ): bool|WP_Error {
		if ( $this->verified_request === $request ) {
			return true;
		}

		$settings = get_option( 'spp_settings', array() );
		$secret   = (string) ( $settings['spp_stripe_webhook_secret'] ?? '' );
		$body     = $request->get_body();
		$header   = (string) $request->get_header( 'stripe-signature' );
		if ( '' === $secret ) {
			return SPP_Payment::provider_error();
		}
		if ( strlen( $body ) > 1024 * 1024 || ! $this->verify_signature( $body, $header, $secret ) ) {
			return new WP_Error( 'spp_stripe_signature', __( 'Stripe signature verification failed.', 'sports-player-platform' ), array( 'status' => 400 ) );
		}

		$event = json_decode( $body, true );
		if ( ! SPP_Payment::valid_id( $event['id'] ?? null, 'evt_' ) || ! is_string( $event['type'] ?? null ) || ! is_int( $event['created'] ?? null ) || $event['created'] < 1 ) {
			return new WP_Error( 'spp_stripe_payload', __( 'Invalid Stripe event.', 'sports-player-platform' ), array( 'status' => 400 ) );
		}

		$key = (string) ( $settings['spp_stripe_secret_key'] ?? '' );
		if ( '' !== $key && ( $event['livemode'] ?? null ) !== str_contains( $key, '_live_' ) ) {
			return new WP_Error( 'spp_stripe_mode', __( 'Stripe event does not match the configured environment.', 'sports-player-platform' ), array( 'status' => 400 ) );
		}
		$this->event            = $event;
		$this->verified_request = $request;
		return true;
	}

	/**
	 * Apply paid invoices, payment failures and provider cancellations.
	 *
	 * @param WP_REST_Request $request Authenticated provider request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_webhook( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$authorized = $this->authorize_webhook( $request );
		if ( is_wp_error( $authorized ) ) {
			return $authorized;
		}

		$event   = $this->event;
		$type    = $event['type'];
		$deleted = 'customer.subscription.deleted' === $type;
		if ( ! in_array( $type, array( 'invoice.paid', 'invoice.payment_failed', 'customer.subscription.deleted' ), true ) ) {
			return SPP_Payment::webhook_response();
		}
		$object  = $event['data']['object'] ?? array();
		$details = $object['parent']['subscription_details'] ?? $object['subscription_details'] ?? array();
		$sub_id  = $deleted ? ( $object['id'] ?? null ) : ( $details['subscription'] ?? $object['subscription'] ?? null );
		if ( ! SPP_Payment::valid_id( $sub_id, 'sub_' ) || ( ! $deleted && ! SPP_Payment::valid_id( $object['id'] ?? null, 'in_' ) ) ) {
			return SPP_Payment::webhook_response();
		}

		$membership = SPP_Membership::get_instance();
		$known      = $membership->get_subscription( 'stripe', $sub_id );
		$metadata   = $deleted ? ( $object['metadata'] ?? array() ) : ( $details['metadata'] ?? array() );
		$user_id    = (int) ( $known['user_id'] ?? $metadata['spp_user_id'] ?? $this->legacy_user( $sub_id ) );
		$plan       = $known['type'] ?? $metadata['spp_plan_id'] ?? '';
		$token      = $metadata['spp_checkout'] ?? null;
		if ( $user_id && '' === $plan ) {
			$legacy = $membership->get_user_membership( $user_id );
			if ( $legacy && array( 'stripe', $sub_id ) === SPP_Membership::provider_reference( $legacy ) ) {
				$plan = $legacy['type'];
			}
		}

		if ( ! $user_id || ! get_userdata( $user_id ) || ! in_array( $plan, array( 'monthly', 'annual' ), true )
			|| ( ! $known && null !== $token && ! SPP_Payment_Checkout::matches( $user_id, 'stripe', $plan, $token ) ) ) {
			return SPP_Payment::webhook_response();
		}

		$period_end   = 0;
		$amount       = 0.0;
		$currency     = 'USD';
		$status       = SPP_Membership::STATUS_CANCELLED;
		$log_status   = 'cancelled';
		$history_only = false;
		if ( ! $deleted ) {
			if ( ! in_array( $object['billing_reason'] ?? '', array( 'subscription_create', 'subscription_cycle' ), true ) ) {
				return SPP_Payment::webhook_response();
			}
			$amount   = (float) ( $object['amount_paid'] ?? 0 ) / 100;
			$currency = (string) ( $object['currency'] ?? '' );
			foreach ( (array) ( $object['lines']['data'] ?? array() ) as $line ) {
				$item = $line['parent']['subscription_item_details'] ?? array();
				if ( ( $item || 'subscription' === ( $line['type'] ?? '' ) )
					&& ( $item['subscription'] ?? $line['subscription'] ?? $sub_id ) === $sub_id
					&& empty( $item['proration'] ?? $line['proration'] ?? false ) && (int) ( $line['amount'] ?? 0 ) > 0 ) {
					$period_end = max( $period_end, (int) ( $line['period']['end'] ?? 0 ) );
				}
			}

			$status     = SPP_Membership::STATUS_PAUSED;
			$log_status = 'failed';
			if ( 'invoice.paid' === $type ) {
				if ( 'paid' !== ( $object['status'] ?? '' ) || ! SPP_Payment::matches_payment_plan( $plan, $amount, $currency ) ) {
					return SPP_Payment::webhook_response();
				}
				if ( ! $period_end ) {
					return SPP_Payment::webhook_response( false );
				}
				if ( in_array( $known['status'] ?? '', array( 'cancelled', 'expired' ), true ) ) {
					$history_only = true;
				} else {
					$subscription  = $this->decode( $this->api( 'GET', '/subscriptions/' . rawurlencode( $sub_id ) ) );
					$remote_status = ( $subscription['id'] ?? null ) === $sub_id ? ( $subscription['status'] ?? '' ) : '';
					$history_only  = in_array( $remote_status, array( 'canceled', 'incomplete_expired', 'paused', 'past_due', 'unpaid' ), true );
					if ( ! $history_only && 'active' !== $remote_status ) {
						return SPP_Payment::webhook_response( false );
					}
				}
				$status     = SPP_Membership::STATUS_ACTIVE;
				$log_status = 'completed';
			}
		}

		return SPP_Payment::record_event(
			array(
				'id'              => $event['id'],
				'time'            => $event['created'],
				'user_id'         => $user_id,
				'gateway'         => 'stripe',
				'plan'            => $plan,
				'checkout_token'  => $token,
				'subscription_id' => $sub_id,
				'transaction_id'  => $object['id'],
				'period_end'      => $period_end,
				'amount'          => $amount,
				'currency'        => $currency,
				'status'          => $status,
				'log_status'      => $log_status,
				'history_only'    => $history_only,
			)
		);
	}

	/**
	 * Cancel at Stripe and reconcile an already-cancelled subscription after a retry.
	 *
	 * @param string $sub_id Stripe subscription ID.
	 * @return bool
	 */
	public function cancel_subscription( string $sub_id ): bool {
		$path = '/subscriptions/' . rawurlencode( $sub_id );
		$data = $this->decode( $this->api( 'DELETE', $path ) );
		if ( ( $data['id'] ?? null ) === $sub_id && 'canceled' === ( $data['status'] ?? null ) ) {
			return true;
		}
		$data = $this->decode( $this->api( 'GET', $path ) );
		return ( $data['id'] ?? null ) === $sub_id && 'canceled' === ( $data['status'] ?? null );
	}

	/**
	 * Send an API request to the fixed Stripe API host.
	 *
	 * @param string $method HTTP method.
	 * @param string $path   Stripe API path.
	 * @param array  $body   Form fields.
	 * @param string $key    Optional idempotency key.
	 * @return array|WP_Error
	 */
	private function api( string $method, string $path, array $body = array(), string $key = '' ): array|WP_Error {
		$settings = get_option( 'spp_settings', array() );
		if ( empty( $settings['spp_stripe_secret_key'] ) ) {
			return SPP_Payment::provider_error();
		}

		$headers = array(
			'Authorization' => 'Bearer ' . $settings['spp_stripe_secret_key'],
			'Content-Type'  => 'application/x-www-form-urlencoded',
		);
		if ( '' !== $key ) {
			$headers['Idempotency-Key'] = $key;
		}
		return wp_remote_request(
			self::API . $path,
			array(
				'method'      => $method,
				'headers'     => $headers,
				'body'        => $body,
				'timeout'     => 12,
				'redirection' => 0,
			)
		);
	}

	/**
	 * Decode a successful Stripe object response.
	 *
	 * @param array|WP_Error $response HTTP response.
	 * @return array
	 */
	private function decode( array|WP_Error $response ): array {
		$data = 200 === wp_remote_retrieve_response_code( $response ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Verify the Stripe signing header over the unmodified request body.
	 *
	 * @param string $body   Raw JSON.
	 * @param string $header Stripe-Signature header.
	 * @param string $secret Endpoint signing secret.
	 * @return bool
	 */
	private function verify_signature( string $body, string $header, #[\SensitiveParameter] string $secret ): bool {
		$timestamp  = '';
		$signatures = array();
		foreach ( explode( ',', $header ) as $component ) {
			[$name, $value] = array_pad( explode( '=', trim( $component ), 2 ), 2, '' );
			if ( 't' === $name ) {
				if ( '' !== $timestamp ) {
					return false;
				}
				$timestamp = $value;
			} elseif ( 'v1' === $name ) {
				$signatures[] = $value;
			}
		}
		if ( ! ctype_digit( $timestamp ) || abs( time() - (int) $timestamp ) > 5 * MINUTE_IN_SECONDS ) {
			return false;
		}
		$expected = hash_hmac( 'sha256', $timestamp . '.' . $body, $secret );
		foreach ( $signatures as $signature ) {
			if ( hash_equals( $expected, $signature ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Find an account linked using historical Stripe user metadata.
	 *
	 * @param string $sub_id Stripe subscription ID.
	 * @return int
	 */
	private function legacy_user( string $sub_id ): int {
		$accounts = get_users(
			array(
				'meta_key'   => 'spp_stripe_subscription_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Legacy subscription migration lookup only.
				'meta_value' => $sub_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Legacy subscription migration lookup only.
				'fields'     => 'ID',
				'number'     => 2,
			)
		);
		return 1 === count( $accounts ) ? (int) $accounts[0] : 0;
	}
}
