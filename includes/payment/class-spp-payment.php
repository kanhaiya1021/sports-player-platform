<?php
/**
 * SPP checkout and verified payment events.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/interface-spp-payment-gateway.php';
require_once __DIR__ . '/class-spp-payment-checkout.php';
require_once __DIR__ . '/class-spp-stripe.php';
require_once __DIR__ . '/class-spp-paypal.php';

/**
 * Coordinates WordPress checkout, membership plans, and payment event persistence.
 */
final class SPP_Payment {
	/**
	 * Registered payment service.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Get the registered payment service.
	 *
	 * @return self
	 */
	public static function get_instance(): self {
		return self::$instance ??= new self();
	}

	/**
	 * Register the provider routes and hosted checkout entry point.
	 */
	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_webhook_routes' ) );
		add_action( 'wp_ajax_spp_create_checkout', array( $this, 'ajax_create_checkout' ) );
	}

	/**
	 * Register public provider endpoints. Permission checks verify the provider's signature.
	 */
	public function register_webhook_routes(): void {
		foreach ( array( 'stripe', 'paypal' ) as $name ) {
			$gateway = $this->get_gateway( $name );
			register_rest_route(
				'spp/v1',
				'/' . $name . '-webhook',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $gateway, 'handle_webhook' ),
					'permission_callback' => array( $gateway, 'authorize_webhook' ),
				)
			);
		}
	}

	/**
	 * Return the membership catalogue.
	 *
	 * @return array
	 */
	public static function get_plans(): array {
		return array(
			'free'    => array(
				'id'             => 'free',
				'name'           => __( 'Free', 'sports-player-platform' ),
				'price'          => 0.00,
				'currency'       => 'USD',
				'interval'       => 'forever',
				'interval_label' => __( 'Forever', 'sports-player-platform' ),
			),
			'monthly' => array(
				'id'             => 'monthly',
				'name'           => __( 'Monthly', 'sports-player-platform' ),
				'price'          => 29.00,
				'currency'       => 'USD',
				'interval'       => 'month',
				'interval_label' => __( 'per month', 'sports-player-platform' ),
			),
			'annual'  => array(
				'id'             => 'annual',
				'name'           => __( 'Annual', 'sports-player-platform' ),
				'price'          => 249.00,
				'currency'       => 'USD',
				'interval'       => 'year',
				'interval_label' => __( 'per year', 'sports-player-platform' ),
				'popular'        => true,
			),
		);
	}

	/**
	 * Get the gateway selected for new checkouts.
	 *
	 * @return string
	 */
	public static function active_gateway(): string {
		$settings = get_option( 'spp_settings', array() );
		return 'paypal' === ( $settings['spp_active_gateway'] ?? '' ) ? 'paypal' : 'stripe';
	}

	/**
	 * Build a provider using the site's stored configuration.
	 *
	 * @param string|null $preferred Subscription's provider, or null for new checkouts.
	 * @return SPP_Payment_Gateway
	 */
	public function get_gateway( ?string $preferred = null ): SPP_Payment_Gateway {
		return 'paypal' === ( $preferred ?? self::active_gateway() ) ? new SPP_PayPal() : new SPP_Stripe();
	}

	/**
	 * Check minimum paid amount and currency for a plan.
	 *
	 * @param string $plan_id  Paid plan key.
	 * @param float  $amount   Amount in major currency units.
	 * @param string $currency ISO currency.
	 * @return bool
	 */
	public static function matches_payment_plan( string $plan_id, float $amount, string $currency ): bool {
		$plan = self::get_plans()[ $plan_id ] ?? null;
		return $plan && $plan['price'] > 0 && strtoupper( $currency ) === $plan['currency'] && $amount >= $plan['price'];
	}

	/**
	 * Check whether the selected gateway has the settings needed to sell.
	 *
	 * @return bool
	 */
	public static function checkout_enabled(): bool {
		$settings = get_option( 'spp_settings', array() );
		if ( empty( $settings['spp_payments_enabled'] ) || SPP_DB::get_instance()->needs_update() || ! self::transactional_tables() ) {
			return false;
		}
		if ( 'paypal' === self::active_gateway() ) {
			return ! empty( $settings['spp_paypal_client_id'] ) && ! empty( $settings['spp_paypal_secret'] ) && ! empty( $settings['spp_paypal_webhook_id'] )
				&& self::valid_id( $settings['spp_paypal_monthly_plan_id'] ?? null, 'P-' )
				&& self::valid_id( $settings['spp_paypal_annual_plan_id'] ?? null, 'P-' )
				&& $settings['spp_paypal_monthly_plan_id'] !== $settings['spp_paypal_annual_plan_id'];
		}
		return 1 === preg_match( '/^(?:sk|rk)_(?:test|live)_[A-Za-z0-9_]+$/D', (string) ( $settings['spp_stripe_secret_key'] ?? '' ) )
			&& str_starts_with( (string) ( $settings['spp_stripe_webhook_secret'] ?? '' ), 'whsec_' );
	}

	/**
	 * Require a verified account, a plan choice, and a checkout nonce.
	 */
	public function ajax_create_checkout(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read the nonce for validation.
		$nonce = isset( $_POST['nonce'] ) && is_string( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		$id    = get_current_user_id();
		if ( ! $id || ! current_user_can( 'read' ) || SPP_Auth_Verification::is_pending( $id ) || ! wp_verify_nonce( $nonce, 'spp_pricing_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Sign in and reload Pricing to start checkout.', 'sports-player-platform' ) ), 403 );
		}
		if ( ! self::checkout_enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Paid checkout is currently unavailable.', 'sports-player-platform' ) ), 503 );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Validated above.
		$key  = isset( $_POST['plan'] ) && is_string( $_POST['plan'] ) ? sanitize_key( wp_unslash( $_POST['plan'] ) ) : '';
		$plan = self::get_plans()[ $key ] ?? null;
		if ( ! $plan || 'free' === $key ) {
			wp_send_json_error( array( 'message' => __( 'Choose a paid membership plan.', 'sports-player-platform' ) ), 400 );
		}

		$url = SPP_Payment_Checkout::start( $id, $plan );
		if ( is_wp_error( $url ) ) {
			$data = $url->get_error_data();
			wp_send_json_error( array( 'message' => $url->get_error_message() ), (int) ( $data['status'] ?? $data ?? 503 ) );
		}
		wp_send_json_success( array( 'checkout_url' => $url ) );
	}

	/**
	 * Store a verified event and its subscription update as one database operation.
	 *
	 * @param array $event Normalized event fields.
	 * @return WP_REST_Response
	 */
	public static function record_event( array $event ): WP_REST_Response {
		if ( ! self::transactional_tables() ) {
			return self::webhook_response( false );
		}
		$saved = SPP_DB::with_lock(
			'billing-user-' . $event['user_id'],
			static function () use ( $event ): bool {
				global $wpdb;
				$memberships = SPP_Membership::get_instance();
				$known       = $memberships->get_subscription( $event['gateway'], $event['subscription_id'] );
				if ( $known && ( (int) $known['user_id'] !== $event['user_id'] || $known['type'] !== $event['plan'] ) ) {
					return false;
				}
				$token = $event['checkout_token'] ?? null;
				if ( ! $known && null !== $token && ! SPP_Payment_Checkout::matches( $event['user_id'], $event['gateway'], $event['plan'], $token ) ) {
					return true;
				}
				if ( ! $known && null === $token && $memberships->has_recurring_subscription( $event['user_id'] ) ) {
					$effective = $memberships->get_user_membership( $event['user_id'] );
					$reference = $effective ? SPP_Membership::provider_reference( $effective ) : null;
					if ( array( $event['gateway'], $event['subscription_id'] ) !== $reference ) {
						// Preserve statements from older checkouts without replacing a newer subscription.
						$event['history_only'] = true;
					}
				}

				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Membership changes and their ledger entries share this database connection.
				$table   = $wpdb->prefix . 'spp_payment_logs';
				$already = $wpdb->get_var(
					$wpdb->prepare(
						'SELECT id, status FROM %i WHERE user_id = %d AND gateway = %s AND (event_id = %s OR (status = %s AND status = %s AND transaction_id = %s)) LIMIT 1',
						$table,
						$event['user_id'],
						$event['gateway'],
						$event['id'],
						'completed',
						$event['log_status'],
						$event['transaction_id']
					)
				);
				if ( $already ) {
					if ( $known ) {
						SPP_Payment_Checkout::settle( $event['user_id'], $event['gateway'], $event['plan'], $token );
					}
					return true;
				}
				if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
					return false;
				}
				try {
					$updated = ! empty( $event['history_only'] ) || $memberships->record_subscription(
						$event['user_id'],
						$event['plan'],
						$event['gateway'],
						$event['subscription_id'],
						$event['time'],
						$event['status'],
						$event['period_end']
					);
					$logged  = $updated && false !== $wpdb->query(
						$wpdb->prepare(
							'INSERT INTO %i (user_id, gateway, transaction_id, amount, currency, status, event_id) VALUES (%d, %s, %s, %f, %s, %s, %s)',
							$table,
							$event['user_id'],
							$event['gateway'],
							$event['transaction_id'],
							$event['amount'],
							strtoupper( $event['currency'] ),
							$event['log_status'],
							$event['id']
						)
					);
					if ( $logged && false !== $wpdb->query( 'COMMIT' ) ) {
						if ( empty( $event['history_only'] ) ) {
							SPP_Payment_Checkout::settle( $event['user_id'], $event['gateway'], $event['plan'], $token );
						}
						return true;
					}
				} catch ( Throwable $exception ) {
					spp_log( 'Billing event persistence failed.', 'error' );
				}
				$wpdb->query( 'ROLLBACK' );
				// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				return false;
			}
		);
		return self::webhook_response( $saved );
	}

	/**
	 * Check that both tables can commit billing state atomically.
	 *
	 * @return bool
	 */
	private static function transactional_tables(): bool {
		global $wpdb;
		static $ready = array();
		if ( ! isset( $ready[ $wpdb->prefix ] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Cache the storage engine check within this request.
			$count                  = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (%s, %s) AND ENGINE = %s',
					$wpdb->prefix . 'spp_memberships',
					$wpdb->prefix . 'spp_payment_logs',
					'InnoDB'
				)
			);
			$ready[ $wpdb->prefix ] = 2 === (int) $count;
		}
		return $ready[ $wpdb->prefix ];
	}

	/**
	 * Validate a provider identifier stored in a billing key.
	 *
	 * @param mixed  $value  Candidate ID.
	 * @param string $prefix Provider prefix when required.
	 * @return bool
	 */
	public static function valid_id( $value, string $prefix = '' ): bool {
		return is_string( $value ) && str_starts_with( $value, $prefix ) && 1 === preg_match( '/^[A-Za-z0-9_-]{1,140}$/D', $value );
	}

	/**
	 * Check that an approval URL goes to an expected HTTPS host.
	 *
	 * @param mixed    $url   Provider approval URL.
	 * @param string[] $hosts Exact permitted hosts.
	 * @return bool
	 */
	public static function valid_url( $url, array $hosts ): bool {
		if ( ! is_string( $url ) || preg_match( '/[\\\\\x00-\x20\x7f]/', $url ) ) {
			return false;
		}
		$parts = wp_parse_url( $url );
		return 'https' === ( $parts['scheme'] ?? '' ) && in_array( strtolower( $parts['host'] ?? '' ), $hosts, true )
			&& ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) && ! isset( $parts['port'] );
	}

	/**
	 * Confirm receipt or request provider re-delivery after an operational failure.
	 *
	 * @param bool $saved Storage or provider lookup succeeded.
	 * @return WP_REST_Response
	 */
	public static function webhook_response( bool $saved = true ): WP_REST_Response {
		return $saved
			? new WP_REST_Response( array( 'received' => true ), 200 )
			: new WP_REST_Response( array( 'error' => 'Payment event could not be processed' ), 503 );
	}

	/**
	 * Return a safe error when a provider request can be retried.
	 *
	 * @return WP_Error
	 */
	public static function provider_error(): WP_Error {
		return new WP_Error( 'spp_provider_unavailable', __( 'The payment provider could not confirm the request. Try again shortly.', 'sports-player-platform' ), array( 'status' => 503 ) );
	}
}
