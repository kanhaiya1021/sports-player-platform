<?php
/**
 * Compatibility for the optional SPP WebSocket relay.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sign account-scoped relay signals and short-lived access tokens.
 */
trait SPP_Message_Relay {
	const WS_TOKEN_TTL  = 60;
	const WS_TOKEN_ALGO = 'sha256';

	/**
	 * Read and validate the configured relay endpoint.
	 *
	 * @return array
	 */
	public function get_ws_settings(): array {
		$settings = get_option( 'spp_settings', array() );
		$url      = esc_url_raw( $settings['spp_ws_url'] ?? '', array( 'ws', 'wss' ) );
		$secret   = (string) ( $settings['spp_ws_secret'] ?? '' );
		$parts    = wp_parse_url( $url );
		return array(
			'enabled' => ! empty( $settings['spp_ws_enabled'] ) && ! empty( $parts['host'] ) && '' !== $secret
				&& ! isset( $parts['user'] ) && ! isset( $parts['pass'] ) && ! isset( $parts['query'] ) && ! isset( $parts['fragment'] ),
			'url'     => $url,
			'secret'  => $secret,
		);
	}

	/**
	 * Make a short-lived token for an eligible messaging account.
	 *
	 * @param int $user_id Account ID.
	 * @return string
	 */
	public function generate_ws_token( int $user_id ): string {
		$settings = $this->get_ws_settings();
		if ( ! $settings['enabled'] || ! self::paid( $user_id ) ) {
			return '';
		}
		$data = $this->base64url(
			(string) wp_json_encode(
				array(
					'uid' => $user_id,
					'exp' => time() + self::WS_TOKEN_TTL,
				)
			)
		);
		return $data . '.' . $this->base64url( hash_hmac( self::WS_TOKEN_ALGO, $data, $settings['secret'], true ) );
	}

	/**
	 * Verify a previously signed relay token.
	 *
	 * @param string $token Relay token.
	 * @return int|null
	 */
	public function verify_ws_token( string $token ): ?int {
		$settings = $this->get_ws_settings();
		if ( ! $settings['enabled'] || ! preg_match( '/^([A-Za-z0-9_-]{1,100})\.([A-Za-z0-9_-]{43})$/D', $token, $match ) ) {
			return null;
		}
		$expected = $this->base64url( hash_hmac( self::WS_TOKEN_ALGO, $match[1], $settings['secret'], true ) );
		if ( ! hash_equals( $expected, $match[2] ) ) {
			return null;
		}
		$decoded = base64_decode( strtr( $match[1], '-_', '+/' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decode a verified base64url token.
		$data    = $decoded ? json_decode( $decoded, true ) : null;
		return is_int( $data['exp'] ?? null ) && $data['exp'] >= time()
			&& is_int( $data['uid'] ?? null ) && self::paid( $data['uid'] ) ? $data['uid'] : null;
	}

	/**
	 * Publish a signed message-change signal to the configured relay.
	 *
	 * @param array $event Signal and recipient accounts.
	 * @return bool
	 */
	public function push_realtime_event( array $event ): bool {
		$settings = $this->get_ws_settings();
		$body     = wp_json_encode( $event );
		if ( ! $settings['enabled'] || false === $body ) {
			return false;
		}
		$url      = preg_replace( '/^ws(s?):/i', 'http$1:', $settings['url'] );
		$response = wp_remote_post(
			rtrim( (string) $url, '/' ) . '/publish',
			array(
				'timeout'     => 2,
				'blocking'    => false,
				'redirection' => 0,
				'headers'     => array(
					'Content-Type'    => 'application/json',
					'X-SPP-Signature' => $this->base64url( hash_hmac( self::WS_TOKEN_ALGO, $body, $settings['secret'], true ) ),
				),
				'body'        => $body,
			)
		);
		return ! is_wp_error( $response );
	}

	/**
	 * Issue a relay token after verifying the paid account and nonce.
	 */
	public function ajax_ws_token(): void {
		check_ajax_referer( 'spp_ws_token_nonce', 'nonce' );
		$token = $this->generate_ws_token( get_current_user_id() );
		if ( '' === $token ) {
			wp_send_json_error( array( 'message' => __( 'A relay token is unavailable for your account.', 'sports-player-platform' ) ), 403 );
		}
		wp_send_json_success( array( 'token' => $token ) );
	}

	/**
	 * Encode data for the portable relay token.
	 *
	 * @param string $data Raw bytes.
	 * @return string
	 */
	private function base64url( string $data ): string {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HMAC transport encoding.
	}
}
