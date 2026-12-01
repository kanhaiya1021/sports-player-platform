<?php
/**
 * PayPal hosted subscription checkout and verified callbacks.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PayPal Subscriptions gateway using the WordPress HTTP API.
 */
final class SPP_PayPal implements SPP_Payment_Gateway {
	/**
	 * Event authenticated by the PayPal verification endpoint.
	 *
	 * @var array
	 */
	private array $event = array();

	/**
	 * Request carrying the verified event.
	 *
	 * @var WP_REST_Request|null
	 */
	private ?WP_REST_Request $verified_request = null;

	/**
	 * OAuth token for this provider object.
	 *
	 * @var string
	 */
	private string $token = '';

	/**
	 * Create a recurring subscription using a stable request ID.
	 *
	 * @param array $plan    Paid membership plan.
	 * @param int   $user_id Account ID.
	 * @param array $attempt Local reservation.
	 * @return array|WP_Error
	 */
	public function create_session( array $plan, int $user_id, array $attempt ): array|WP_Error {
		$settings    = get_option( 'spp_settings', array() );
		$provider_id = $attempt['provider_plan'];
		$remote      = $this->billing_resource( 'plans', $provider_id );
		if ( ! $remote ) {
			return SPP_Payment::provider_error();
		}
		$cycles = $remote['billing_cycles'] ?? array();
		$cycle  = $cycles[0] ?? array();
		$price  = $cycle['pricing_scheme']['fixed_price'] ?? array();

		if ( 'ACTIVE' !== ( $remote['status'] ?? '' ) || ! is_array( $cycles ) || 1 !== count( $cycles )
			|| 'REGULAR' !== ( $cycle['tenure_type'] ?? '' ) || 0 !== (int) ( $cycle['total_cycles'] ?? -1 )
			|| strtoupper( $plan['interval'] ) !== ( $cycle['frequency']['interval_unit'] ?? '' ) || 1 !== (int) ( $cycle['frequency']['interval_count'] ?? 0 )
			|| ( $price['currency_code'] ?? '' ) !== $plan['currency'] || (float) ( $price['value'] ?? 0 ) !== $plan['price']
			|| 0.0 !== (float) ( $remote['payment_preferences']['setup_fee']['value'] ?? 0 ) ) {
			return new WP_Error( 'spp_paypal_plan_mismatch', __( 'The selected PayPal plan does not match its advertised billing cycle and price.', 'sports-player-platform' ), 422 );
		}

		$response = $this->api(
			'POST',
			'/v1/billing/subscriptions',
			wp_json_encode(
				array(
					'plan_id'             => $provider_id,
					'custom_id'           => $user_id . ':' . $plan['id'] . ':' . $attempt['key'],
					'application_context' => array(
						'shipping_preference' => 'NO_SHIPPING',
						'return_url'          => add_query_arg( 'spp_payment', 'success', spp_page_url( 'dashboard/membership' ) ),
						'cancel_url'          => add_query_arg( 'spp_payment', 'cancelled', spp_page_url( 'pricing' ) ),
					),
				)
			),
			$attempt['key']
		);

		$data = $this->decode( $response, array( 200, 201 ) );
		if ( SPP_Payment::valid_id( $data['id'] ?? null, 'I-' ) ) {
			foreach ( (array) ( $data['links'] ?? array() ) as $link ) {
				$host = ! empty( $settings['spp_paypal_sandbox'] ) ? 'www.sandbox.paypal.com' : 'www.paypal.com';
				if ( 'approve' === ( $link['rel'] ?? '' ) && SPP_Payment::valid_url( $link['href'] ?? null, array( $host ) ) ) {
					return array(
						'id'  => $data['id'],
						'url' => $link['href'],
					);
				}
			}
		}
		return SPP_Payment::provider_error();
	}

	/**
	 * Read the provider status of a previous checkout.
	 *
	 * @param string $id Subscription ID.
	 * @return string|WP_Error
	 */
	public function checkout_state( string $id ): string|WP_Error {
		$subscription = $this->billing_resource( 'subscriptions', $id );
		return match ( $subscription['status'] ?? '' ) {
			'APPROVAL_PENDING'      => 'open',
			'APPROVED', 'ACTIVE', 'SUSPENDED' => 'complete',
			'CANCELLED', 'EXPIRED'  => 'closed',
			default                => SPP_Payment::provider_error(),
		};
	}

	/**
	 * Verify a webhook against the configured PayPal app.
	 *
	 * @param WP_REST_Request $request Provider request.
	 * @return bool|WP_Error
	 */
	public function authorize_webhook( WP_REST_Request $request ): bool|WP_Error {
		if ( $this->verified_request === $request ) {
			return true;
		}

		$body  = $request->get_body();
		$event = strlen( $body ) <= 1024 * 1024 ? json_decode( $body, true ) : null;
		if ( ! SPP_Payment::valid_id( $event['id'] ?? null, 'WH-' ) || ! is_string( $event['event_type'] ?? null ) || ! self::timestamp( $event['create_time'] ?? null ) ) {
			return new WP_Error( 'spp_paypal_payload', __( 'Invalid PayPal event.', 'sports-player-platform' ), array( 'status' => 400 ) );
		}

		$settings     = get_option( 'spp_settings', array() );
		$verification = array( 'webhook_id' => $settings['spp_paypal_webhook_id'] ?? '' );
		if ( '' === $verification['webhook_id'] ) {
			return SPP_Payment::provider_error();
		}
		foreach ( array( 'auth_algo', 'cert_url', 'transmission_id', 'transmission_sig', 'transmission_time' ) as $header ) {
			$value = $request->get_header( 'paypal-' . str_replace( '_', '-', $header ) );
			if ( ! is_string( $value ) || '' === $value || strlen( $value ) > 2048 ) {
				return new WP_Error( 'spp_paypal_headers', __( 'Missing or invalid PayPal signature headers.', 'sports-player-platform' ), array( 'status' => 400 ) );
			}
			$verification[ $header ] = $value;
		}
		$certificate = $verification['cert_url'];
		if ( 'SHA256withRSA' !== $verification['auth_algo'] || ! self::timestamp( $verification['transmission_time'] )
			|| ! SPP_Payment::valid_url( $certificate, array( 'api.paypal.com', 'api-m.paypal.com', 'api.sandbox.paypal.com', 'api-m.sandbox.paypal.com' ) )
			|| ! str_starts_with( (string) wp_parse_url( $certificate, PHP_URL_PATH ), '/v1/notifications/certs/' ) ) {
			return new WP_Error( 'spp_paypal_certificate', __( 'Invalid PayPal verification information.', 'sports-player-platform' ), array( 'status' => 400 ) );
		}

		// The body has already been parsed and validated as an event object. Preserve its original JSON bytes in the verification payload.
		$payload = substr( wp_json_encode( $verification ), 0, -1 ) . ',"webhook_event":' . $body . '}';
		$result  = $this->decode( $this->api( 'POST', '/v1/notifications/verify-webhook-signature', $payload ), array( 200 ) );
		if ( ! $result ) {
			return SPP_Payment::provider_error();
		}
		if ( 'SUCCESS' !== ( $result['verification_status'] ?? '' ) ) {
			return new WP_Error( 'spp_paypal_signature', __( 'PayPal signature verification failed.', 'sports-player-platform' ), array( 'status' => 400 ) );
		}
		$this->event            = $event;
		$this->verified_request = $request;
		return true;
	}

	/**
	 * Apply verified subscription payment and lifecycle events.
	 *
	 * @param WP_REST_Request $request Provider request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_webhook( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$authorized = $this->authorize_webhook( $request );
		if ( is_wp_error( $authorized ) ) {
			return $authorized;
		}

		$event    = $this->event;
		$type     = $event['event_type'];
		$statuses = array(
			'PAYMENT.SALE.COMPLETED'              => array( SPP_Membership::STATUS_ACTIVE, 'completed' ),
			'BILLING.SUBSCRIPTION.PAYMENT.FAILED' => array( SPP_Membership::STATUS_PAUSED, 'failed' ),
			'BILLING.SUBSCRIPTION.SUSPENDED'      => array( SPP_Membership::STATUS_PAUSED, 'paused' ),
			'BILLING.SUBSCRIPTION.CANCELLED'      => array( SPP_Membership::STATUS_CANCELLED, 'cancelled' ),
			'BILLING.SUBSCRIPTION.EXPIRED'        => array( SPP_Membership::STATUS_EXPIRED, 'expired' ),
		);
		if ( ! isset( $statuses[ $type ] ) ) {
			return SPP_Payment::webhook_response();
		}

		$resource = $event['resource'] ?? array();
		$is_sale  = 'PAYMENT.SALE.COMPLETED' === $type;
		$sub_id   = $is_sale ? ( $resource['billing_agreement_id'] ?? null ) : ( $resource['id'] ?? $resource['billing_agreement_id'] ?? null );
		$sale_id  = $is_sale ? ( $resource['id'] ?? null ) : $sub_id;
		if ( ! SPP_Payment::valid_id( $sub_id, 'I-' ) || ! SPP_Payment::valid_id( $sale_id ) ) {
			return SPP_Payment::webhook_response();
		}

		$known        = SPP_Membership::get_instance()->get_subscription( 'paypal', $sub_id );
		$subscription = $resource;
		if ( $is_sale || ( ! $known && empty( $resource['custom_id'] ) ) ) {
			$subscription = $this->billing_resource( 'subscriptions', $sub_id );
			if ( ! $subscription ) {
				return SPP_Payment::webhook_response( false );
			}
		}

		$settings = get_option( 'spp_settings', array() );
		$identity = explode( ':', (string) ( $subscription['custom_id'] ?? '' ), 3 );
		$user_id  = (int) ( $known['user_id'] ?? $identity[0] ?? 0 );
		$plan     = $known['type'] ?? $identity[1] ?? '';
		$token    = $identity[2] ?? null;
		if ( ! $user_id || ! get_userdata( $user_id ) || ! in_array( $plan, array( 'monthly', 'annual' ), true ) ) {
			return SPP_Payment::webhook_response();
		}
		$configured    = $settings[ 'spp_paypal_' . $plan . '_plan_id' ] ?? '';
		$provider_plan = (string) ( $subscription['plan_id'] ?? '' );
		$matches_plan  = null === $token
			? '' !== $configured && $provider_plan === $configured
			: '' !== $provider_plan && SPP_Payment_Checkout::matches( $user_id, 'paypal', $plan, $token, $provider_plan );
		if ( ! $known && ! $matches_plan ) {
			return SPP_Payment::webhook_response();
		}

		$event_time   = self::timestamp( $event['create_time'] );
		$period_end   = 0;
		$amount       = 0.0;
		$currency     = 'USD';
		$history_only = false;
		if ( $is_sale ) {
			$amount   = (float) ( $resource['amount']['total'] ?? 0 );
			$currency = (string) ( $resource['amount']['currency'] ?? '' );
			if ( ! SPP_Payment::matches_payment_plan( $plan, $amount, $currency ) ) {
				return SPP_Payment::webhook_response();
			}
			$billing      = $subscription['billing_info'] ?? array();
			$period_end   = self::timestamp( $billing['next_billing_time'] ?? null );
			$last_payment = self::timestamp( $billing['last_payment']['time'] ?? null );
			$remote_state = $subscription['status'] ?? '';
			$history_only = in_array( $remote_state, array( 'SUSPENDED', 'CANCELLED', 'EXPIRED' ), true ) || $last_payment > $event_time;
			if ( ! $history_only && ( 'ACTIVE' !== $remote_state || ! $period_end ) ) {
				return SPP_Payment::webhook_response( false );
			}
		}

		[$status, $log_status] = $statuses[ $type ];
		return SPP_Payment::record_event(
			array(
				'id'              => $event['id'],
				'time'            => $event_time,
				'user_id'         => $user_id,
				'gateway'         => 'paypal',
				'plan'            => $plan,
				'checkout_token'  => $token,
				'subscription_id' => $sub_id,
				'transaction_id'  => $sale_id,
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
	 * Cancel at PayPal, including a retry following a lost response.
	 *
	 * @param string $sub_id PayPal subscription ID.
	 * @return bool
	 */
	public function cancel_subscription( string $sub_id ): bool {
		$response = $this->api( 'POST', '/v1/billing/subscriptions/' . rawurlencode( $sub_id ) . '/cancel', '{"reason":"Membership cancellation requested"}' );
		if ( 204 === wp_remote_retrieve_response_code( $response ) ) {
			return true;
		}
		$subscription = $this->billing_resource( 'subscriptions', $sub_id );
		return in_array( $subscription['status'] ?? '', array( 'CANCELLED', 'EXPIRED' ), true );
	}

	/**
	 * Read a provider billing object by its exact ID.
	 *
	 * @param string $collection Provider billing resource type.
	 * @param string $id         Provider resource ID.
	 * @return array
	 */
	private function billing_resource( string $collection, string $id ): array {
		$result = $this->decode( $this->api( 'GET', '/v1/billing/' . $collection . '/' . rawurlencode( $id ) ), array( 200 ) );
		return ( $result['id'] ?? null ) === $id ? $result : array();
	}

	/**
	 * Request an OAuth access token once per provider object.
	 *
	 * @return string
	 */
	private function access_token(): string {
		if ( '' !== $this->token ) {
			return $this->token;
		}
		$settings = get_option( 'spp_settings', array() );
		if ( empty( $settings['spp_paypal_client_id'] ) || empty( $settings['spp_paypal_secret'] ) ) {
			return '';
		}

		$response    = wp_remote_post(
			$this->base_url() . '/v1/oauth2/token',
			array(
				'headers'     => array(
					'Authorization' => 'Basic ' . base64_encode( $settings['spp_paypal_client_id'] . ':' . $settings['spp_paypal_secret'] ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic authentication.
					'Content-Type'  => 'application/x-www-form-urlencoded',
				),
				'body'        => array( 'grant_type' => 'client_credentials' ),
				'timeout'     => 12,
				'redirection' => 0,
			)
		);
		$data        = $this->decode( $response, array( 200 ) );
		$this->token = is_string( $data['access_token'] ?? null ) ? $data['access_token'] : '';
		return $this->token;
	}

	/**
	 * Request a resource on the configured, fixed PayPal API origin.
	 *
	 * @param string $method HTTP method.
	 * @param string $path   PayPal API path.
	 * @param string $body   JSON request body.
	 * @param string $key    Optional idempotency key.
	 * @return array|WP_Error
	 */
	private function api( string $method, string $path, string $body = '', string $key = '' ): array|WP_Error {
		$token = $this->access_token();
		if ( '' === $token ) {
			return SPP_Payment::provider_error();
		}

		$headers = array(
			'Authorization' => 'Bearer ' . $token,
			'Content-Type'  => 'application/json',
		);
		if ( '' !== $key ) {
			$headers['PayPal-Request-Id'] = $key;
		}
		return wp_remote_request(
			$this->base_url() . $path,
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
	 * Resolve the PayPal environment from admin settings.
	 *
	 * @return string
	 */
	private function base_url(): string {
		$settings = get_option( 'spp_settings', array() );
		return empty( $settings['spp_paypal_sandbox'] ) ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
	}

	/**
	 * Decode a successful JSON object response.
	 *
	 * @param array|WP_Error $response HTTP response.
	 * @param int[]          $codes    Expected status codes.
	 * @return array
	 */
	private function decode( array|WP_Error $response, array $codes ): array {
		$data = in_array( wp_remote_retrieve_response_code( $response ), $codes, true ) ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Parse a provider timestamp with an explicit timezone.
	 *
	 * @param mixed $value Provider timestamp.
	 * @return int Timestamp or zero.
	 */
	private static function timestamp( $value ): int {
		if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?(?:Z|[+-]\d\d:\d\d)$/D', $value ) ) {
			return 0;
		}
		return (int) strtotime( $value );
	}
}
