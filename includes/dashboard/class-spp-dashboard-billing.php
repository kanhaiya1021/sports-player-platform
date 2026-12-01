<?php
/**
 * Membership display, payment history, and subscription actions.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read and manage the signed-in member's billing information.
 */
final class SPP_Dashboard_Billing {
	/**
	 * Get the effective plan and translated subscription status.
	 *
	 * @param array|null $record Current membership record.
	 * @return array
	 */
	public static function plan( ?array $record ): array {
		$type   = $record['type'] ?? 'free';
		$status = $record['status'] ?? 'active';
		$plans  = array(
			'free'    => __( 'Free', 'sports-player-platform' ),
			'monthly' => __( 'Monthly', 'sports-player-platform' ),
			'annual'  => __( 'Annual', 'sports-player-platform' ),
		);
		$labels = array(
			'active'    => __( 'Active', 'sports-player-platform' ),
			'paused'    => __( 'Payment paused', 'sports-player-platform' ),
			'expired'   => __( 'Expired', 'sports-player-platform' ),
			'cancelled' => __( 'Cancelled', 'sports-player-platform' ),
		);
		return array(
			'type'         => 'active' === $status ? $type : 'free',
			'label'        => 'active' === $status ? ( $plans[ $type ] ?? $plans['free'] ) : $plans['free'],
			'record_label' => $plans[ $type ] ?? $plans['free'],
			'status'       => $status,
			'status_label' => $labels[ $status ] ?? __( 'Unavailable', 'sports-player-platform' ),
		);
	}

	/**
	 * Query an account's payment history and prepare membership actions.
	 *
	 * @param int $user_id Current account ID.
	 * @return array
	 */
	public static function view( int $user_id ): array {
		global $wpdb;

		$record   = spp_get_user_membership( $user_id );
		$can_end  = self::can_cancel( $record );
		$per_page = 20;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- These read-only arguments paginate the ledger and display a gateway return notice.
		$page     = isset( $_GET['spp_payment_page'] ) && is_string( $_GET['spp_payment_page'] ) ? max( 1, min( 1000000, (int) sanitize_text_field( wp_unslash( $_GET['spp_payment_page'] ) ) ) ) : 1;
		$returned = isset( $_GET['spp_payment'] ) && is_string( $_GET['spp_payment'] ) && 'success' === sanitize_key( wp_unslash( $_GET['spp_payment'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read this account's current payment ledger.
		$logs = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT created_at, gateway, transaction_id, amount, currency, status FROM %i
				WHERE user_id = %d ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d',
				$wpdb->prefix . 'spp_payment_logs',
				$user_id,
				$per_page + 1,
				( $page - 1 ) * $per_page
			),
			ARRAY_A
		);
		$logs = $logs ?? array();

		return array(
			'active_tab'   => 'membership',
			'plan'         => self::plan( $record ),
			'record'       => $record ?? array(),
			'subscription' => $can_end ? self::revision( $user_id, $record ) : '',
			'checkout'     => SPP_Payment::checkout_enabled(),
			'returned'     => $returned,
			'payment_logs' => array_slice( $logs, 0, $per_page ),
			'has_next'     => count( $logs ) > $per_page,
			'page'         => $page,
			'priority_url' => spp_user_has_membership( $user_id, 'annual' ) ? SPP_Pricing::support_url() : '',
		);
	}

	/**
	 * Request cancellation for the subscription shown on the account page.
	 */
	public static function cancel(): void {
		SPP_Dashboard::verify_request( 'spp_cancel_membership', 'read' );

		$user_id  = get_current_user_id();
		$revision = SPP_Dashboard::request_value( 'spp_subscription' );
		$reason   = 409;
		$ok       = SPP_DB::with_lock(
			'dashboard-cancel-' . $user_id,
			static function () use ( $user_id, $revision, &$reason ): bool {
				$current = spp_get_user_membership( $user_id );
				if ( ! $current || ! hash_equals( self::revision( $user_id, $current ), $revision ) ) {
					return false;
				}
				if ( 'cancelled' === $current['status'] ) {
					return true;
				}
				if ( ! self::can_cancel( $current ) ) {
					return false;
				}
				$reason = 502;
				return SPP_Membership::get_instance()->cancel_membership( $user_id, $current );
			}
		);

		if ( ! $ok ) {
			$message = 502 === $reason
				? __( 'The payment provider could not confirm cancellation. Try again or contact support.', 'sports-player-platform' )
				: __( 'The subscription details changed. Reload My Membership before trying again.', 'sports-player-platform' );
			wp_send_json_error( array( 'message' => $message ), $reason );
		}

		wp_send_json_success( array( 'message' => __( 'Your subscription has been cancelled.', 'sports-player-platform' ) ) );
	}

	/**
	 * Check whether the current paid plan has a supported subscription.
	 *
	 * @param array|null $record  Membership record.
	 * @return bool
	 */
	private static function can_cancel( ?array $record ): bool {
		if ( ! $record || 'cancelled' === $record['status'] ) {
			return false;
		}
		$reference = SPP_Membership::provider_reference( $record );
		if ( ! $reference ) {
			return false;
		}
		$canonical = SPP_Membership::get_instance()->get_subscription( ...$reference );
		return 'expired' !== ( $canonical['status'] ?? '' );
	}

	/**
	 * Bind the form to the actual subscription displayed on the page.
	 *
	 * @param int   $user_id Account ID.
	 * @param array $record  Membership record.
	 * @return string
	 */
	private static function revision( int $user_id, array $record ): string {
		$provider_id = ! empty( $record['transaction_id'] ) ? $record['transaction_id'] : (string) get_user_meta( $user_id, 'spp_stripe_subscription_id', true );
		return hash_hmac( 'sha256', $user_id . ':' . $record['id'] . ':' . $provider_id, wp_salt( 'nonce' ) );
	}
}
