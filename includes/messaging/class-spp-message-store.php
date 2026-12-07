<?php
/**
 * Transactional messaging storage and compatibility with existing conversations.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Store direct messages and read only the requesting participant's visible history.
 */
final class SPP_Message_Store {
	public const PAGE_SIZE = 50;

	/**
	 * Store a message under the sender's billing lock.
	 *
	 * @param int    $sender       Sending account.
	 * @param int    $recipient    Selected recipient for a new conversation.
	 * @param int    $conversation Existing conversation ID for a reply.
	 * @param string $subject      Initial conversation title.
	 * @param string $body         Plain-text message.
	 * @param string $key          Request UUID.
	 * @return array|WP_Error Message and conversation identifiers.
	 */
	public static function send( int $sender, int $recipient, int $conversation, string $subject, string $body, string $key ): array|WP_Error {
		$result = self::error( 'spp_message_busy', __( 'Messaging is temporarily busy. Try sending again.', 'sports-player-platform' ), 503 );
		SPP_DB::with_lock(
			'billing-user-' . $sender,
			static function () use ( $sender, $recipient, $conversation, $subject, $body, $key, &$result ): bool {
				global $wpdb;
				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- All message writes share this transaction and connection.
				if ( ! self::transactional_tables() || false === $wpdb->query( 'START TRANSACTION' ) ) {
					return false;
				}

				$committed = false;
				try {
					$result    = self::persist( $sender, $recipient, $conversation, $subject, $body, $key );
					$committed = ! is_wp_error( $result ) && false !== $wpdb->query( 'COMMIT' );
					if ( ! $committed && ! is_wp_error( $result ) ) {
						$result = self::storage_error();
					}
					return $committed;
				} finally {
					if ( ! $committed ) {
						$wpdb->query( 'ROLLBACK' );
					}
				}
				// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			}
		);
		return $result;
	}

	/**
	 * Fetch an available conversation for a participant.
	 *
	 * @param int  $user_id      Acting member.
	 * @param int  $conversation Public conversation identifier.
	 * @param bool $lock         Lock the row during a write.
	 * @return array|null
	 */
	public static function conversation( int $user_id, int $conversation, bool $lock = false ): ?array {
		global $wpdb;
		if ( $user_id < 1 || $conversation < 1 ) {
			return null;
		}

		$locking = $lock ? ' FOR UPDATE' : '';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The optional suffix is a fixed SQL literal.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT c.id, c.subject, c.sender_id, c.is_archived, t.thread_id, t.user1_id, t.user2_id
				FROM %i AS c LEFT JOIN %i AS t ON t.legacy_conversation_id = c.id
				WHERE c.id = %d AND c.is_archived = 0
				AND ((t.thread_id IS NOT NULL AND (t.user1_id = %d OR t.user2_id = %d))
				OR (t.thread_id IS NULL AND (c.sender_id = %d OR FIND_IN_SET(%d, c.participant_ids)))){$locking}",
				$wpdb->prefix . 'spp_conversations',
				$wpdb->prefix . 'spp_message_threads',
				$conversation,
				$user_id,
				$user_id,
				$user_id,
				$user_id
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row;
	}

	/**
	 * Return visible conversations and participant-scoped previews.
	 *
	 * @param int $user_id Acting member.
	 * @param int $limit   Maximum conversations.
	 * @param int $offset  Number of conversations to skip.
	 * @return array
	 */
	public static function inbox( int $user_id, int $limit = self::PAGE_SIZE, int $offset = 0 ): array {
		global $wpdb;
		$messages = $wpdb->prefix . 'spp_messages';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read the current participant's inbox.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT c.id, c.subject, c.sender_id, t.thread_id, t.user1_id, t.user2_id,
				(SELECT m.message FROM %i AS m WHERE m.conversation_id = c.id
					AND (m.thread_id IS NULL OR m.thread_id = t.thread_id) AND m.is_deleted = 0
					AND ((m.sender_id = %d AND m.deleted_by_sender = 0) OR (COALESCE(m.receiver_id,m.recipient_id) = %d AND m.deleted_by_receiver = 0))
					ORDER BY m.sent_at DESC, m.id DESC LIMIT 1) AS last_message,
				(SELECT COUNT(*) FROM %i AS m WHERE m.conversation_id = c.id AND (m.thread_id IS NULL OR m.thread_id = t.thread_id)
					AND COALESCE(m.receiver_id,m.recipient_id) = %d AND m.is_read = 0 AND m.is_deleted = 0 AND m.deleted_by_receiver = 0) AS unread_count,
				(SELECT MAX(m.sent_at) FROM %i AS m WHERE m.conversation_id = c.id
					AND (m.thread_id IS NULL OR m.thread_id = t.thread_id) AND m.is_deleted = 0
					AND ((m.sender_id = %d AND m.deleted_by_sender = 0) OR (COALESCE(m.receiver_id,m.recipient_id) = %d AND m.deleted_by_receiver = 0))) AS visible_activity
				FROM %i AS c LEFT JOIN %i AS t ON t.legacy_conversation_id = c.id
				WHERE c.is_archived = 0
					AND ((t.thread_id IS NOT NULL AND (t.user1_id = %d OR t.user2_id = %d))
					OR (t.thread_id IS NULL AND (c.sender_id = %d OR FIND_IN_SET(%d,c.participant_ids))))
				ORDER BY COALESCE(visible_activity,c.created_at) DESC,c.id DESC LIMIT %d OFFSET %d',
				$messages,
				$user_id,
				$user_id,
				$messages,
				$user_id,
				$messages,
				$user_id,
				$user_id,
				$wpdb->prefix . 'spp_conversations',
				$wpdb->prefix . 'spp_message_threads',
				$user_id,
				$user_id,
				$user_id,
				$user_id,
				max( 1, min( $limit, self::PAGE_SIZE + 1 ) ),
				max( 0, $offset )
			),
			ARRAY_A
		) ?? array();
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( $rows as &$row ) {
			$row['id']           = (int) $row['id'];
			$row['subject']      = sanitize_text_field( $row['subject'] );
			$row['last_message'] = wp_trim_words( self::plain_text( $row['last_message'] ?? '' ), 12 );
			$row['unread_count'] = (int) $row['unread_count'];
		}
		unset( $row );
		return $rows;
	}

	/**
	 * Fetch a bounded page of messages without changing read state.
	 *
	 * @param array $thread  Authorized conversation.
	 * @param int   $user_id Acting member.
	 * @param int   $after   Lower cursor for polling.
	 * @param int   $before  Upper cursor for browsing older messages.
	 * @return array
	 */
	public static function history( array $thread, int $user_id, int $after = 0, int $before = 0 ): array {
		global $wpdb;
		$order = $after ? 'ASC' : 'DESC';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- The sort direction is a fixed SQL literal.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT m.id, m.sender_id, COALESCE(m.receiver_id,m.recipient_id) AS recipient_id, m.message,
				UNIX_TIMESTAMP(m.sent_at) AS sent_epoch,u.display_name AS sender_name
				FROM %i AS m LEFT JOIN %i AS u ON m.sender_id = u.ID INNER JOIN %i AS c ON c.id = m.conversation_id
				WHERE m.conversation_id = %d AND c.is_archived = 0 AND (m.thread_id IS NULL OR m.thread_id = %d) AND m.is_deleted = 0
					AND ((m.sender_id = %d AND m.deleted_by_sender = 0) OR (COALESCE(m.receiver_id,m.recipient_id) = %d AND m.deleted_by_receiver = 0))
					AND m.id > %d AND (%d = 0 OR m.id < %d) ORDER BY m.id {$order} LIMIT %d",
				$wpdb->prefix . 'spp_messages',
				$wpdb->users,
				$wpdb->prefix . 'spp_conversations',
				$thread['id'],
				(int) $thread['thread_id'],
				$user_id,
				$user_id,
				$after,
				$before,
				$before,
				self::PAGE_SIZE + 1
			),
			ARRAY_A
		) ?? array();
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$page = array_slice( $rows, 0, self::PAGE_SIZE );
		if ( ! $after ) {
			$page = array_reverse( $page );
		}
		foreach ( $page as &$row ) {
			$row['id']          = (int) $row['id'];
			$row['sender_id']   = (int) $row['sender_id'];
			$row['sent_at']     = wp_date( 'M j, g:i a', (int) $row['sent_epoch'] );
			$row['sender_name'] = sanitize_text_field( $row['sender_name'] ?? '' );
			$row['message']     = self::plain_text( $row['message'] );
			unset( $row['sent_epoch'] );
		}
		unset( $row );
		return array(
			'messages' => $page,
			'older'    => ! $after && count( $rows ) > self::PAGE_SIZE,
		);
	}

	/**
	 * Acknowledge only received messages through a displayed message.
	 *
	 * @param array $thread  Authorized conversation.
	 * @param int   $user_id Acting member.
	 * @param int   $through Last rendered message ID.
	 * @return bool
	 */
	public static function mark_read( array $thread, int $user_id, int $through ): bool {
		global $wpdb;
		$messages = $wpdb->prefix . 'spp_messages';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Update only rows displayed to the recipient.
		return false !== $wpdb->query(
			$wpdb->prepare(
				'UPDATE %i AS m INNER JOIN %i AS c ON c.id = m.conversation_id
				INNER JOIN %i AS shown ON shown.id = %d AND shown.conversation_id = m.conversation_id
					AND (shown.thread_id IS NULL OR shown.thread_id = %d) AND shown.is_deleted = 0
					AND ((shown.sender_id = %d AND shown.deleted_by_sender = 0) OR (COALESCE(shown.receiver_id,shown.recipient_id) = %d AND shown.deleted_by_receiver = 0))
				SET m.is_read = 1 WHERE m.conversation_id = %d AND c.is_archived = 0
				AND (m.thread_id IS NULL OR m.thread_id = %d)
				AND COALESCE(m.receiver_id,m.recipient_id) = %d AND m.is_deleted = 0 AND m.deleted_by_receiver = 0 AND m.is_read = 0 AND m.id <= shown.id',
				$messages,
				$wpdb->prefix . 'spp_conversations',
				$messages,
				$through,
				(int) $thread['thread_id'],
				$user_id,
				$user_id,
				$thread['id'],
				(int) $thread['thread_id'],
				$user_id
			)
		);
	}

	/**
	 * Delete a conversation and its owned records from the moderation screen.
	 *
	 * @param int $conversation Conversation ID.
	 * @return bool
	 */
	public static function delete_moderated( int $conversation ): bool {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) || ! self::transactional_tables() ) {
			return false;
		}
		$conversations = $wpdb->prefix . 'spp_conversations';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Moderation removes a thread and its dependent rows atomically.
		if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
			return false;
		}
		$committed = false;
		try {
			$found = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i WHERE id = %d FOR UPDATE', $conversations, $conversation ) );
			if ( ! $found || false === $wpdb->delete( $wpdb->prefix . 'spp_messages', array( 'conversation_id' => $conversation ), array( '%d' ) )
				|| false === $wpdb->delete( $wpdb->prefix . 'spp_message_threads', array( 'legacy_conversation_id' => $conversation ), array( '%d' ) )
				|| false === $wpdb->delete(
					$wpdb->prefix . 'spp_notifications',
					array(
						'type' => 'message',
						'link' => SPP_Message_Notifications::message_url( $conversation ),
					),
					array( '%s', '%s' )
				)
				|| 1 !== $wpdb->delete( $conversations, array( 'id' => $conversation ), array( '%d' ) ) ) {
				return false;
			}
			$committed = false !== $wpdb->query( 'COMMIT' );
			return $committed;
		} finally {
			if ( ! $committed ) {
				$wpdb->query( 'ROLLBACK' );
			}
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Count unread messages in accessible conversations.
	 *
	 * @param int $user_id Acting member.
	 * @return int
	 */
	public static function unread( int $user_id ): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Count current unread messages scoped to this recipient.
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i AS m INNER JOIN %i AS c ON c.id = m.conversation_id
				LEFT JOIN %i AS t ON t.legacy_conversation_id = c.id
				WHERE COALESCE(m.receiver_id,m.recipient_id) = %d AND m.is_read = 0 AND m.is_deleted = 0
					AND m.deleted_by_receiver = 0 AND c.is_archived = 0 AND (m.thread_id IS NULL OR m.thread_id = t.thread_id)
					AND ((t.thread_id IS NOT NULL AND (t.user1_id = %d OR t.user2_id = %d))
					OR (t.thread_id IS NULL AND (c.sender_id = %d OR FIND_IN_SET(%d,c.participant_ids))))',
				$wpdb->prefix . 'spp_messages',
				$wpdb->prefix . 'spp_conversations',
				$wpdb->prefix . 'spp_message_threads',
				$user_id,
				$user_id,
				$user_id,
				$user_id,
				$user_id
			)
		);
	}

	public static function conversation_count( int $user_id ): int {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(DISTINCT c.id) FROM %i c LEFT JOIN %i t ON t.legacy_conversation_id=c.id
				WHERE c.is_archived=0 AND ((t.thread_id IS NOT NULL AND (t.user1_id=%d OR t.user2_id=%d))
				OR (t.thread_id IS NULL AND (c.sender_id=%d OR FIND_IN_SET(%d,c.participant_ids))))',
				$wpdb->prefix . 'spp_conversations',
				$wpdb->prefix . 'spp_message_threads',
				$user_id,
				$user_id,
				$user_id,
				$user_id
			)
		);
	}

	/**
	 * Calculate the current month's usage, preserving previously counted sends.
	 *
	 * @param int               $sender Account ID.
	 * @param DateTimeImmutable $month  Calendar-month start in the site timezone.
	 * @return int|null
	 */
	public static function month_usage( int $sender, DateTimeImmutable $month ): ?int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Combine historical sends with the persisted account counter.
		$value = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT GREATEST(
					(SELECT COUNT(*) FROM %i WHERE sender_id = %d AND sent_at >= FROM_UNIXTIME(%d) AND sent_at < FROM_UNIXTIME(%d)),
					(SELECT COALESCE(MAX(messages_sent_month),0) FROM %i WHERE user_id = %d AND messages_month = %s)
				)',
				$wpdb->prefix . 'spp_messages',
				$sender,
				$month->getTimestamp(),
				$month->modify( '+1 month' )->getTimestamp(),
				$wpdb->prefix . 'spp_memberships',
				$sender,
				$month->format( 'Y-m' )
			)
		);
		return null === $value ? null : (int) $value;
	}

	/**
	 * Create or reuse the pair's conversation and store one message.
	 *
	 * @param int    $sender       Sending account.
	 * @param int    $recipient    Selected recipient on compose.
	 * @param int    $conversation Conversation ID on reply.
	 * @param string $subject      Initial conversation title.
	 * @param string $body         Plain-text message.
	 * @param string $key          Request UUID.
	 * @return array|WP_Error
	 */
	private static function persist( int $sender, int $recipient, int $conversation, string $subject, string $body, string $key ): array|WP_Error {
		global $wpdb;
		$membership = spp_get_user_membership( $sender );
		$role       = SPP_Messaging::role( $sender );
		$paid_sender = SPP_Messaging::paid( $sender, $membership );
		$coach_reply = (bool) $conversation && in_array( $role, array( 'player', 'parent' ), true );
		$relationship_write = self::relationship_allowed( $sender, $recipient );
		if ( ! $paid_sender && ! $coach_reply && ! $relationship_write ) {
			return self::error( 'spp_message_membership', __( 'An active paid Coach or Player account is required to send messages.', 'sports-player-platform' ), 403 );
		}
		if ( ! $conversation && ! in_array( $role, array( 'coach', 'parent', 'player' ), true ) ) {
			return self::error( 'spp_message_reply_only', __( 'Choose an eligible contact to start a conversation.', 'sports-player-platform' ), 403 );
		}

		$messages = $wpdb->prefix . 'spp_messages';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Match a prior submission and update the thread and member atomically.
		$previous = $wpdb->get_row(
			$wpdb->prepare( 'SELECT id,conversation_id,recipient_id,message FROM %i WHERE sender_id = %d AND request_key = %s', $messages, $sender, $key ),
			ARRAY_A
		);
		if ( '' !== $wpdb->last_error ) {
			return self::storage_error();
		}
		if ( $previous ) {
			$same_target = $conversation ? (int) $previous['conversation_id'] === $conversation : (int) $previous['recipient_id'] === $recipient;
			if ( $same_target && $previous['message'] === $body && self::conversation( $sender, (int) $previous['conversation_id'] ) ) {
				return array(
					'conversation_id' => (int) $previous['conversation_id'],
					'message_id'      => (int) $previous['id'],
					'created'         => false,
				);
			}
			return self::error( 'spp_message_request_reused', __( 'This send request has already been used. Refresh the conversation before retrying.', 'sports-player-platform' ), 409 );
		}

		$sent  = current_datetime();
		$month = $sent->modify( 'first day of this month' )->setTime( 0, 0 );
		$usage = self::month_usage( $sender, $month );
		if ( null === $usage ) {
			return self::storage_error();
		}
		if ( $paid_sender && 'monthly' === $membership['type'] && $usage >= SPP_Messaging::MONTHLY_PLAN_LIMIT ) {
			return self::error( 'spp_message_quota', __( 'You have sent 50 messages this month. Your allowance resets next month.', 'sports-player-platform' ), 429 );
		}

		$thread = $conversation
			? self::conversation( $sender, $conversation, true )
			: self::open_pair( $sender, $recipient, $subject );
		if ( is_wp_error( $thread ) ) {
			return $thread;
		}
		if ( ! $thread || ! $thread['thread_id'] ) {
			return self::error( 'spp_message_thread_unavailable', __( 'This conversation is unavailable for replies.', 'sports-player-platform' ), 403 );
		}
		$recipient = (int) $thread['user1_id'] === $sender ? (int) $thread['user2_id'] : (int) $thread['user1_id'];
		if ( $recipient === $sender || ! self::pair_allowed( $thread, $sender, $recipient ) ) {
			return self::error( 'spp_message_roles', __( 'Messages are available between a verified coach and player.', 'sports-player-platform' ), 403 );
		}

		$conversation = (int) $thread['id'];
		$thread_id    = (int) $thread['thread_id'];
		$created      = $wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (conversation_id,thread_id,sender_id,recipient_id,receiver_id,message,request_key,sent_at,created_at)
				VALUES (%d,%d,%d,%d,%d,%s,%s,FROM_UNIXTIME(%d),FROM_UNIXTIME(%d))',
				$messages,
				$conversation,
				$thread_id,
				$sender,
				$recipient,
				$recipient,
				$body,
				$key,
				$sent->getTimestamp(),
				$sent->getTimestamp()
			)
		);
		$message_id   = (int) $wpdb->insert_id;
		if ( ! $created || ! $message_id ) {
			return self::storage_error();
		}
		if ( false === $wpdb->query( $wpdb->prepare( 'UPDATE %i SET last_message_at = CURRENT_TIMESTAMP WHERE thread_id = %d', $wpdb->prefix . 'spp_message_threads', $thread_id ) )
			|| false === $wpdb->query( $wpdb->prepare( 'UPDATE %i SET updated_at = CURRENT_TIMESTAMP WHERE id = %d', $wpdb->prefix . 'spp_conversations', $conversation ) )
			|| ( $paid_sender && 1 !== $wpdb->update(
				$wpdb->prefix . 'spp_memberships',
				array(
					'messages_month'      => $month->format( 'Y-m' ),
					'messages_sent_month' => $usage + 1,
				),
				array(
					'id'      => (int) $membership['id'],
					'user_id' => $sender,
				),
				array( '%s', '%d' ),
				array( '%d', '%d' )
			) )
			|| ! SPP_Message_Notifications::insert( $recipient, $sender, $conversation ) ) {
			return self::storage_error();
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return array(
			'conversation_id' => $conversation,
			'message_id'      => $message_id,
			'recipient_id'    => $recipient,
			'created'         => true,
		);
	}

	/**
	 * Find a direct thread or create one for a coach and eligible player.
	 *
	 * @param int    $coach   Coach account.
	 * @param int    $player  Player account.
	 * @param string $subject First message subject.
	 * @return array|WP_Error
	 */
	private static function open_pair( int $coach, int $player, string $subject ): array|WP_Error {
		global $wpdb;
		if ( $coach === $player || ! self::relationship_allowed( $coach, $player ) ) {
			return self::error( 'spp_message_recipient', __( 'Choose a verified, relationship-eligible contact.', 'sports-player-platform' ), 400 );
		}

		$first         = min( $coach, $player );
		$second        = max( $coach, $player );
		$conversations = $wpdb->prefix . 'spp_conversations';
		$threads       = $wpdb->prefix . 'spp_message_threads';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Locate and lock the latest direct conversation or create it.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT c.id,c.sender_id,c.is_archived,t.thread_id,t.user1_id,t.user2_id
				FROM %i AS t INNER JOIN %i AS c ON c.id = t.legacy_conversation_id
				WHERE t.user1_id = %d AND t.user2_id = %d ORDER BY c.is_archived ASC,t.last_message_at DESC,t.thread_id DESC LIMIT 1 FOR UPDATE',
				$threads,
				$conversations,
				$first,
				$second
			),
			ARRAY_A
		);
		if ( '' !== $wpdb->last_error ) {
			return self::storage_error();
		}
		if ( $row ) {
			return empty( $row['is_archived'] ) ? $row : self::error( 'spp_message_archived', __( 'This conversation is archived.', 'sports-player-platform' ), 403 );
		}

		if ( ! $wpdb->insert(
			$conversations,
			array(
				'subject'         => $subject,
				'sender_id'       => $coach,
				'participant_ids' => (string) $player,
			),
			array( '%s', '%d', '%s' )
		) ) {
			return self::storage_error();
		}

		$id = (int) $wpdb->insert_id;
		if ( ! $wpdb->insert(
			$threads,
			array(
				'user1_id'               => $first,
				'user2_id'               => $second,
				'legacy_conversation_id' => $id,
			),
			array( '%d', '%d', '%d' )
		) ) {
			return self::storage_error();
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return array(
			'id'        => $id,
			'sender_id' => $coach,
			'thread_id' => (int) $wpdb->insert_id,
			'user1_id'  => $first,
			'user2_id'  => $second,
		);
	}

	/**
	 * Verify a reply still matches an eligible original coach and player.
	 *
	 * @param array $thread    Thread information.
	 * @param int   $sender    Acting account.
	 * @param int   $recipient Other participant.
	 * @return bool
	 */
	public static function pair_allowed( array $thread, int $sender, int $recipient ): bool {
		return in_array( (int) $thread['sender_id'], array( $sender, $recipient ), true )
			&& self::relationship_allowed( $sender, $recipient );
	}

	/**
	 * Validate a direct relationship before showing recipients or creating a thread.
	 */
	public static function relationship_allowed( int $first, int $second ): bool {
		if ( $first === $second ) {
			return false;
		}
		$first_role  = SPP_Messaging::role( $first );
		$second_role = SPP_Messaging::role( $second );
		$roles       = array( $first_role, $second_role );
		if ( in_array( 'coach', $roles, true ) && in_array( 'player', $roles, true ) ) {
			$player_id = 'player' === $first_role ? $first : $second;
			$profile = SPP_Player_Profile::account_profile( $player_id );
			$coach_id = 'coach' === $first_role ? $first : $second;
			$coach_profile = SPP_Coach_Directory::account_profile( $coach_id );
			return $profile && SPP_Recruiting::can_add_player( $profile->ID )
				&& $coach_profile && 'publish' === $coach_profile->post_status && '' === $coach_profile->post_password;
		}
		if ( in_array( 'parent', $roles, true ) && in_array( 'player', $roles, true ) ) {
			$parent_id = 'parent' === $first_role ? $first : $second;
			$player_user_id = 'player' === $first_role ? $first : $second;
			$profile = SPP_Player_Profile::account_profile( $player_user_id );
			return $profile && SPP_Guardian::approved( $parent_id, $profile->ID );
		}
		if ( in_array( 'parent', $roles, true ) && in_array( 'coach', $roles, true ) ) {
			$parent_id = 'parent' === $first_role ? $first : $second;
			$coach_id = 'coach' === $first_role ? $first : $second;
			$coach_profile = SPP_Coach_Directory::account_profile( $coach_id );
			return SPP_Guardian::parent_has_approved_player( $parent_id )
				&& $coach_profile && 'publish' === $coach_profile->post_status && '' === $coach_profile->post_password;
		}
		return false;
	}

	/**
	 * Check that writes across messaging and membership tables can roll back.
	 *
	 * @return bool
	 */
	private static function transactional_tables(): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Check the actual storage engines before sending.
		return 5 === (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND ENGINE = %s AND TABLE_NAME IN (%s,%s,%s,%s,%s)',
				'InnoDB',
				$wpdb->prefix . 'spp_messages',
				$wpdb->prefix . 'spp_message_threads',
				$wpdb->prefix . 'spp_conversations',
				$wpdb->prefix . 'spp_memberships',
				$wpdb->prefix . 'spp_notifications'
			)
		);
	}

	/**
	 * Convert old rich-text messages to plain text for safe display.
	 *
	 * @param string $body Stored message.
	 * @return string
	 */
	private static function plain_text( string $body ): string {
		return wp_strip_all_tags( preg_replace( '~<br\s*/?>|</p>~i', "\n", $body ) ?? $body );
	}

	/**
	 * Build an API error.
	 *
	 * @param string $code    Error code.
	 * @param string $message User-facing message.
	 * @param int    $status  HTTP status.
	 * @return WP_Error
	 */
	public static function error( string $code, string $message, int $status ): WP_Error {
		return new WP_Error( $code, $message, array( 'status' => $status ) );
	}

	/**
	 * Return a generic storage error so a failed send can be retried.
	 *
	 * @return WP_Error
	 */
	private static function storage_error(): WP_Error {
		return self::error( 'spp_message_storage', __( 'The message could not be saved. Try sending again.', 'sports-player-platform' ), 503 );
	}
}
