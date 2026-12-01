<?php
/**
 * Message notices, read state, and optional email delivery.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manage each account's in-app and email notification preferences.
 */
final class SPP_Message_Notifications {
	public const EMAIL_OPTION = 'spp_email_message_notifications';

	/**
	 * Insert a notice alongside the new message in its database transaction.
	 *
	 * @param int $recipient Recipient account.
	 * @param int $sender Sender account.
	 * @param int $conversation Conversation ID.
	 * @return bool
	 */
	public static function insert( int $recipient, int $sender, int $conversation ): bool {
		global $wpdb;
		$account = get_userdata( $sender );
		$name    = $account ? sanitize_text_field( $account->display_name ) : __( 'a member', 'sports-player-platform' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Part of the original message's transaction.
		return 1 === $wpdb->insert(
			$wpdb->prefix . 'spp_notifications',
			array(
				'user_id' => $recipient,
				'type'    => 'message',
				'title'   => sprintf(
					/* translators: %s: name of the sending member. */
					__( 'New message from %s', 'sports-player-platform' ),
					wp_html_excerpt( $name, 150, '…' )
				),
				'message' => '',
				'link'    => self::message_url( $conversation ),
			),
			array( '%d', '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Send a notification after commit if the recipient opted in.
	 *
	 * @param int $recipient Recipient account.
	 * @param int $sender Sending account.
	 * @param int $conversation Conversation ID.
	 */
	public static function email( int $recipient, int $sender, int $conversation ): void {
		if ( ! self::email_enabled( $recipient ) || ! SPP_Messaging::paid( $recipient ) ) {
			return;
		}
		$account = get_userdata( $recipient );
		$author  = get_userdata( $sender );
		if ( $account && is_email( $account->user_email ) ) {
			SPP_Email::send(
				$account->user_email,
				'new-message',
				array(
					'name'        => $account->display_name,
					'sender_name' => $author ? $author->display_name : __( 'a member', 'sports-player-platform' ),
					'url'         => self::message_url( $conversation ),
				)
			);
		}
	}

	/**
	 * Read a member's email preference.
	 *
	 * @param int $user_id Account ID.
	 * @return bool
	 */
	public static function email_enabled( int $user_id ): bool {
		return '1' === get_user_meta( $user_id, self::EMAIL_OPTION, true );
	}

	/**
	 * Save the acting member's opt-in.
	 *
	 * @param int  $user_id Account ID.
	 * @param bool $enabled New preference.
	 * @return bool
	 */
	public static function set_email( int $user_id, bool $enabled ): bool {
		if ( self::email_enabled( $user_id ) === $enabled ) {
			return true;
		}
		return false !== update_user_meta( $user_id, self::EMAIL_OPTION, $enabled ? '1' : '0' );
	}

	/**
	 * Read the actor's newest unread notices and total count.
	 *
	 * @param int $user_id Account ID.
	 * @param int $limit Max rows.
	 * @return array
	 */
	public static function snapshot( int $user_id, int $limit = 10 ): array {
		global $wpdb;
		$table = $wpdb->prefix . 'spp_notifications';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the live account notice stream.
		$rows  = $wpdb->get_results(
			$wpdb->prepare( 'SELECT id,title,link FROM %i WHERE user_id = %d AND is_read = 0 ORDER BY id DESC LIMIT %d', $table, $user_id, max( 1, min( $limit, 30 ) ) ),
			ARRAY_A
		) ?? array();
		$total = $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE user_id = %d AND is_read = 0', $table, $user_id ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( $rows as &$row ) {
			$row['id']    = (int) $row['id'];
			$row['title'] = sanitize_text_field( $row['title'] );
			$row['link']  = $row['link'] ? wp_validate_redirect( $row['link'], spp_page_url( 'dashboard/messages' ) ) : '';
		}
		unset( $row );

		return array(
			'items'   => $rows,
			'total'   => (int) $total,
			'through' => $rows[0]['id'] ?? 0,
		);
	}

	/**
	 * Mark the acting member's notices through the snapshot cutoff.
	 *
	 * @param int $user_id Account ID.
	 * @param int $through Last observed notice.
	 * @return bool
	 */
	public static function mark_read( int $user_id, int $through ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Limit the acknowledgement by owner and cutoff.
		return false !== $wpdb->query(
			$wpdb->prepare(
				'UPDATE %i AS n INNER JOIN %i AS cutoff ON cutoff.id = %d AND cutoff.user_id = n.user_id
				SET n.is_read = 1 WHERE n.user_id = %d AND n.is_read = 0 AND n.id <= cutoff.id',
				$wpdb->prefix . 'spp_notifications',
				$wpdb->prefix . 'spp_notifications',
				$through,
				$user_id
			)
		);
	}

	/**
	 * Resolve a conversation URL in either permalink mode.
	 *
	 * @param int $conversation Conversation ID.
	 * @return string
	 */
	public static function message_url( int $conversation ): string {
		return add_query_arg( 'conversation', $conversation, spp_page_url( 'dashboard/messages' ) );
	}
}
