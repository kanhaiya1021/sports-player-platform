<?php
/**
 * Membership records and paid access.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/class-spp-pricing.php';

/**
 * Store local plans, reconcile subscriptions, and evaluate account access.
 */
final class SPP_Membership {
	const TYPE_FREE    = 'free';
	const TYPE_MONTHLY = 'monthly';
	const TYPE_ANNUAL  = 'annual';

	const STATUS_ACTIVE    = 'active';
	const STATUS_EXPIRED   = 'expired';
	const STATUS_CANCELLED = 'cancelled';
	const STATUS_PAUSED    = 'paused';

	/**
	 * Registered membership service.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Get the registered service.
	 *
	 * @return self
	 */
	public static function get_instance(): self {
		return self::$instance ??= new self();
	}

	/**
	 * Register membership hooks.
	 */
	private function __construct() {
		add_action( 'user_register', array( $this, 'create_default_membership' ) );
		add_shortcode( 'spp_membership_status', array( $this, 'render_membership_status' ) );
		add_shortcode( 'spp_pricing_table', array( 'SPP_Pricing', 'render' ) );
		add_action( 'wp_enqueue_scripts', array( 'SPP_Pricing', 'maybe_enqueue' ) );
		add_filter( 'template_include', array( 'SPP_Pricing', 'page_template' ), 25 );
		add_action( 'template_redirect', array( 'SPP_Pricing', 'protect_account_views' ) );
	}

	/**
	 * Install or upgrade plugin tables.
	 */
	public function create_membership_tables(): void {
		SPP_DB::get_instance()->create_tables();
	}

	/**
	 * Give a new account a Free plan.
	 *
	 * @param int $user_id Account ID.
	 */
	public function create_default_membership( int $user_id ): void {
		$this->upgrade_membership( $user_id, self::TYPE_FREE );
	}

	/**
	 * Return the most recent membership with an effective expiry status.
	 *
	 * @param int $user_id Account ID.
	 * @return array|null
	 */
	public function get_user_membership( int $user_id ): ?array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Entitlement must follow the latest provider updates.
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE user_id = %d ORDER BY id DESC LIMIT 1', $wpdb->prefix . 'spp_memberships', $user_id ),
			ARRAY_A
		);
		if ( $row && self::STATUS_ACTIVE === $row['status'] && ! empty( $row['expires_at'] ) && $row['expires_at'] <= gmdate( 'Y-m-d H:i:s' ) ) {
			$row['status'] = self::STATUS_EXPIRED;
		}
		return $row;
	}

	/**
	 * Create an account's initial or manually granted membership.
	 *
	 * @param int         $user_id        Account ID.
	 * @param string      $type           Plan key.
	 * @param string|null $payment_method Legacy manual payment type.
	 * @return bool
	 */
	public function upgrade_membership( int $user_id, string $type, ?string $payment_method = null ): bool {
		global $wpdb;
		$plans = SPP_Payment::get_plans();
		if ( ! isset( $plans[ $type ] ) ) {
			return false;
		}

		$expires = self::TYPE_FREE === $type ? null : gmdate( 'Y-m-d H:i:s', strtotime( '+1 ' . $plans[ $type ]['interval'] ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Insert a new local membership into the plugin table.
		return false !== $wpdb->insert(
			$wpdb->prefix . 'spp_memberships',
			array(
				'user_id'        => $user_id,
				'type'           => $type,
				'status'         => self::STATUS_ACTIVE,
				'started_at'     => current_time( 'mysql' ),
				'expires_at'     => $expires,
				'payment_method' => $payment_method,
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Resolve a recurring provider reference, including historical Stripe records.
	 *
	 * @param array $row Membership record.
	 * @return array|null Provider name and subscription ID.
	 */
	public static function provider_reference( array $row ): ?array {
		$gateway = $row['payment_method'] ?? '';
		$id      = $row['transaction_id'] ?? '';
		if ( 'paypal' === $gateway && SPP_Payment::valid_id( $id, 'I-' ) ) {
			return array( $gateway, $id );
		}
		if ( 'stripe' === $gateway && SPP_Payment::valid_id( $id, 'sub_' ) ) {
			return array( $gateway, $id );
		}
		if ( '' === $id && in_array( $gateway, array( '', 'stripe' ), true ) && self::TYPE_FREE !== $row['type'] ) {
			$legacy = get_user_meta( (int) $row['user_id'], 'spp_stripe_subscription_id', true );
			if ( SPP_Payment::valid_id( $legacy, 'sub_' ) ) {
				return array( 'stripe', $legacy );
			}
		}
		return null;
	}

	/**
	 * Check for recurring billing that still needs a provider cancellation.
	 *
	 * @param int $user_id Account ID.
	 * @return bool
	 */
	public function has_recurring_subscription( int $user_id ): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Include provider subscriptions that predate the most recent manual row.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE user_id = %d AND type <> %s AND status NOT IN (%s, %s) AND (payment_method IN (%s, %s) OR payment_method IS NULL OR payment_method = %s)',
				$wpdb->prefix . 'spp_memberships',
				$user_id,
				self::TYPE_FREE,
				self::STATUS_CANCELLED,
				self::STATUS_EXPIRED,
				'stripe',
				'paypal',
				''
			),
			ARRAY_A
		);
		if ( ! is_array( $rows ) ) {
			return true;
		}
		foreach ( $rows as $row ) {
			$reference = self::provider_reference( $row );
			if ( $reference ) {
				$canonical = $this->get_subscription( ...$reference );
				if ( ! $canonical || ! in_array( $canonical['status'], array( self::STATUS_CANCELLED, self::STATUS_EXPIRED ), true ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Cancel the provider subscription before recording the local cancellation.
	 *
	 * @param int        $user_id  Account ID.
	 * @param array|null $expected Subscription displayed to the actor.
	 * @return bool
	 */
	public function cancel_membership( int $user_id, ?array $expected = null ): bool {
		return SPP_DB::with_lock(
			'billing-user-' . $user_id,
			function () use ( $user_id, $expected ): bool {
				$row = $this->get_user_membership( $user_id );
				if ( ! $row || ( $expected && ( $expected['id'] !== $row['id'] || self::provider_reference( $expected ) !== self::provider_reference( $row ) ) ) ) {
					return false;
				}
				$reference = self::provider_reference( $row );
				if ( ! $reference ) {
					return false;
				}
				[$gateway, $provider_id] = $reference;
				$canonical               = $this->get_subscription( $gateway, $provider_id );
				if ( $canonical && (int) $canonical['user_id'] !== $user_id ) {
					return false;
				}
				if ( $canonical && in_array( $canonical['status'], array( self::STATUS_CANCELLED, self::STATUS_EXPIRED ), true ) ) {
					return true;
				}
				if ( ! SPP_Payment::get_instance()->get_gateway( $gateway )->cancel_subscription( $provider_id ) ) {
					return false;
				}
				return $this->record_subscription( $user_id, $row['type'], $gateway, $provider_id, time(), self::STATUS_CANCELLED );
			}
		);
	}

	/**
	 * Look up the authoritative row for a provider subscription.
	 *
	 * @param string $gateway         Gateway name.
	 * @param string $subscription_id Provider ID.
	 * @return array|null
	 */
	public function get_subscription( string $gateway, string $subscription_id ): ?array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the canonical subscription row.
		return $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE payment_method = %s AND transaction_id = %s',
				$wpdb->prefix . 'spp_memberships',
				$gateway,
				$subscription_id
			),
			ARRAY_A
		);
	}

	/**
	 * Apply an administrative change to the current membership of the selected user.
	 *
	 * @param int    $user_id Account ID.
	 * @param int    $row_id  Selected membership ID.
	 * @param string $action  Administrative billing action.
	 * @param string $plan    Requested local plan.
	 * @return string Notice key.
	 */
	public function admin_update( int $user_id, int $row_id, string $action, string $plan ): string {
		$current = $user_id ? $this->get_user_membership( $user_id ) : null;
		if ( ! current_user_can( 'manage_options' ) || ! $current || (int) $current['id'] !== $row_id ) {
			return 'error';
		}
		if ( self::provider_reference( $current ) ) {
			return 'cancel' === $action && $this->cancel_membership( $user_id, $current ) ? 'cancelled' : 'error';
		}
		$notice = 'error';
		SPP_DB::with_lock(
			'billing-user-' . $user_id,
			function () use ( $user_id, $row_id, $action, $plan, &$notice ): bool {
				global $wpdb;
				$row = $this->get_user_membership( $user_id );
				if ( ! $row || (int) $row['id'] !== $row_id || self::provider_reference( $row ) ) {
					return false;
				}

				if ( 'change_plan' === $action && isset( SPP_Payment::get_plans()[ $plan ] ) ) {
					$notice = $this->upgrade_membership( $user_id, $plan, self::TYPE_FREE === $plan ? null : 'manual' ) ? 'updated' : 'error';
					return 'updated' === $notice;
				}
				if ( self::TYPE_FREE === $row['type'] || ! in_array( $action, array( 'cancel', 'extend_expiry' ), true ) ) {
					return false;
				}

				$changes = array( 'status' => self::STATUS_CANCELLED );
				if ( 'extend_expiry' === $action ) {
					$expires = empty( $row['expires_at'] ) ? 0 : strtotime( $row['expires_at'] . ' UTC' );
					$changes = array(
						'status'     => self::STATUS_ACTIVE,
						'expires_at' => gmdate( 'Y-m-d H:i:s', max( $expires, time() ) + 30 * DAY_IN_SECONDS ),
					);
				}
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Update the specific manual membership owned by this account.
				$saved = $wpdb->update(
					$wpdb->prefix . 'spp_memberships',
					$changes,
					array(
						'id'      => $row_id,
						'user_id' => $user_id,
					)
				);
				if ( false !== $saved ) {
					$notice = 'cancel' === $action ? 'cancelled' : 'extended';
				}
				return false !== $saved;
			}
		);
		return $notice;
	}

	/**
	 * Apply an idempotent provider state transition.
	 *
	 * @param int    $user_id         Account ID.
	 * @param string $plan            Paid plan.
	 * @param string $gateway         Provider name.
	 * @param string $subscription_id Provider subscription ID.
	 * @param int    $event_time      Provider UTC event time.
	 * @param string $status          New state.
	 * @param int    $period_end      Paid or attempted period end in UTC.
	 * @return bool
	 */
	public function record_subscription( int $user_id, string $plan, string $gateway, string $subscription_id, int $event_time, string $status, int $period_end = 0 ): bool {
		global $wpdb;
		$end = $period_end > 0 ? gmdate( 'Y-m-d H:i:s', $period_end ) : '';
		if ( ! in_array( $plan, array( self::TYPE_MONTHLY, self::TYPE_ANNUAL ), true ) || ! SPP_Payment::valid_id( $subscription_id ) || $event_time < 1
			|| ! in_array( $status, array( self::STATUS_ACTIVE, self::STATUS_PAUSED, self::STATUS_EXPIRED, self::STATUS_CANCELLED ), true )
			|| ( self::STATUS_ACTIVE === $status && '' === $end ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Atomically protect owner, terminal states and ordering for this provider key.
		$saved = $wpdb->query(
			$wpdb->prepare(
				"INSERT INTO %i (user_id, type, payment_method, transaction_id, started_at, expires_at, billing_event_at, status)
				VALUES (%d, %s, %s, %s, %s, IF(%s = 'active', NULLIF(%s, ''), NULL), %d, %s)
				ON DUPLICATE KEY UPDATE
				expires_at = IF(user_id = VALUES(user_id) AND type = VALUES(type) AND transaction_id = VALUES(transaction_id)
					AND status NOT IN ('cancelled','expired') AND VALUES(status) = 'active'
					AND (VALUES(billing_event_at) >= billing_event_at OR (status = 'active' AND VALUES(expires_at) > expires_at)),
					GREATEST(COALESCE(expires_at, VALUES(expires_at)), VALUES(expires_at)), expires_at),
				status = IF(user_id <> VALUES(user_id) OR type <> VALUES(type) OR transaction_id <> VALUES(transaction_id)
					OR status IN ('cancelled','expired'), status,
					IF(VALUES(status) IN ('cancelled','expired'), VALUES(status),
						IF((VALUES(billing_event_at) > billing_event_at OR (VALUES(billing_event_at) = billing_event_at AND VALUES(status) = 'active'))
						AND NOT (VALUES(status) = 'paused' AND status = 'active' AND NULLIF(%s, '') IS NOT NULL AND expires_at >= NULLIF(%s, '')), VALUES(status), status))),
				billing_event_at = IF(user_id = VALUES(user_id) AND type = VALUES(type) AND transaction_id = VALUES(transaction_id)
					AND NOT (VALUES(status) = 'paused' AND status = 'active' AND NULLIF(%s, '') IS NOT NULL AND expires_at >= NULLIF(%s, '')),
					GREATEST(billing_event_at, VALUES(billing_event_at)), billing_event_at)",
				$wpdb->prefix . 'spp_memberships',
				$user_id,
				$plan,
				$gateway,
				$subscription_id,
				current_time( 'mysql' ),
				$status,
				$end,
				$event_time,
				$status,
				$end,
				$end,
				$end,
				$end
			)
		);
		$row   = false === $saved ? null : $this->get_subscription( $gateway, $subscription_id );
		return $row && (int) $row['user_id'] === $user_id && $row['type'] === $plan && $row['transaction_id'] === $subscription_id;
	}

	/**
	 * Evaluate active access.
	 *
	 * @param int         $user_id       Account ID.
	 * @param string|null $required_type Plan key or paid.
	 * @return bool
	 */
	public function is_member( int $user_id, ?string $required_type = null ): bool {
		$row = $this->get_user_membership( $user_id );
		if ( ! $row || self::STATUS_ACTIVE !== $row['status'] ) {
			return false;
		}
		if ( 'paid' === $required_type ) {
			return in_array( $row['type'], array( self::TYPE_MONTHLY, self::TYPE_ANNUAL ), true );
		}
		return null === $required_type || $required_type === $row['type'];
	}

	/**
	 * Link the membership-status shortcode to the member's account data.
	 *
	 * @return string
	 */
	public function render_membership_status(): string {
		if ( ! is_user_logged_in() ) {
			return '<p>' . esc_html__( 'Sign in to view your membership.', 'sports-player-platform' ) . '</p>';
		}
		return SPP_Dashboard::get_instance()->render_membership();
	}

	/**
	 * Render the public pricing shortcode.
	 *
	 * @return string
	 */
	public function render_pricing_table(): string {
		return SPP_Pricing::render();
	}
}
