<?php
/**
 * Subscription payment gateway contract.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hosted subscription checkout and verified provider event processing.
 */
interface SPP_Payment_Gateway {
	/**
	 * Start a hosted session using a persistent request ID.
	 *
	 * @param array $plan    Membership plan.
	 * @param int   $user_id Purchasing account ID.
	 * @param array $attempt Local checkout reservation.
	 * @return array|WP_Error Provider checkout ID and redirect URL.
	 */
	public function create_session( array $plan, int $user_id, array $attempt ): array|WP_Error;

	/**
	 * Read the provider's status for a previously created checkout.
	 *
	 * @param string $id Provider checkout ID.
	 * @return string|WP_Error One of open, complete, or closed.
	 */
	public function checkout_state( string $id ): string|WP_Error;

	/**
	 * Authenticate a provider request.
	 *
	 * @param WP_REST_Request $request Callback request.
	 * @return bool|WP_Error
	 */
	public function authorize_webhook( WP_REST_Request $request ): bool|WP_Error;

	/**
	 * Process an authenticated provider request.
	 *
	 * @param WP_REST_Request $request Callback request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_webhook( WP_REST_Request $request ): WP_REST_Response|WP_Error;

	/**
	 * Cancel a recurring subscription.
	 *
	 * @param string $sub_id Provider subscription ID.
	 * @return bool
	 */
	public function cancel_subscription( string $sub_id ): bool;
}
