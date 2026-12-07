<?php
/**
 * Participant inbox and conversation view.
 *
 * @package Sports_Player_Platform
 *
 * @var array $view Inbox view data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$spp_open_thread = $view['thread'];
$spp_open_id     = $spp_open_thread['conversation_id'] ?? 0;
$spp_ajax_url    = admin_url( 'admin-ajax.php' );
?>
<div class="spp-dashboard-wrap spp-dashboard-messages">
	<?php require SPP_PLUGIN_DIR . 'templates/dashboard/nav.php'; ?>

	<div class="spp-messages-header">
		<div>
			<p class="spp-page-eyebrow"><?php esc_html_e( 'FAAST conversations', 'sports-player-platform' ); ?></p>
			<h2><?php esc_html_e( 'Messages', 'sports-player-platform' ); ?></h2>
			<p><?php esc_html_e( 'Connect with athletes, families, and coaches while keeping every recruiting conversation in one organized inbox.', 'sports-player-platform' ); ?></p>
		</div>
		<details class="spp-message-preferences">
			<summary><span aria-hidden="true">✉</span><?php esc_html_e( 'Email notifications', 'sports-player-platform' ); ?></summary>
			<form action="<?php echo esc_url( $spp_ajax_url ); ?>" method="post" data-spp-email-preference>
				<input type="hidden" name="action" value="spp_message_preferences">
				<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'spp_messaging_nonce' ) ); ?>">
				<label>
					<input type="checkbox" name="email_opt_in" <?php checked( $view['email_enabled'] ); ?>>
					<?php esc_html_e( 'Email me when I receive a new message', 'sports-player-platform' ); ?>
				</label>
				<button type="submit" class="spp-btn spp-btn-secondary"><?php esc_html_e( 'Save preference', 'sports-player-platform' ); ?></button>
				<p data-spp-feedback role="status" hidden></p>
			</form>
		</details>
	</div>

	<?php if ( $view['compose'] ) : ?>
		<details class="spp-message-compose spp-card">
			<summary><?php esc_html_e( 'New message', 'sports-player-platform' ); ?></summary>
			<?php require SPP_PLUGIN_DIR . 'templates/dashboard/message-form.php'; ?>
		</details>
	<?php endif; ?>

	<div class="spp-messaging-shell" data-spp-inbox data-thread="<?php echo esc_attr( $spp_open_id ); ?>" data-page="<?php echo esc_attr( $view['page'] ); ?>">
		<aside class="spp-conv-list" aria-label="<?php esc_attr_e( 'Conversations', 'sports-player-platform' ); ?>">
			<h3><?php esc_html_e( 'Conversations', 'sports-player-platform' ); ?></h3>
			<div data-spp-conversations>
				<?php if ( ! $view['conversations'] ) : ?>
					<div class="spp-conversation-empty">
						<span aria-hidden="true">01</span>
						<p><?php esc_html_e( 'No conversations yet.', 'sports-player-platform' ); ?></p>
						<small><?php esc_html_e( 'New recruiting conversations will appear here.', 'sports-player-platform' ); ?></small>
					</div>
				<?php endif; ?>
				<?php foreach ( $view['conversations'] as $spp_conversation ) : ?>
					<?php $spp_selected = $spp_open_id === $spp_conversation['id']; ?>
					<a href="<?php echo esc_url( $spp_conversation['url'] ); ?>"
						class="spp-conv-item<?php echo $spp_selected ? ' is-active' : ''; ?>"
						<?php if ( $spp_selected ) : ?>
							aria-current="page"
						<?php endif; ?>>
						<span class="spp-conv-title">
							<span><?php echo esc_html( $spp_conversation['subject'] ); ?></span>
							<?php if ( $spp_conversation['unread_count'] ) : ?>
								<span class="spp-unread-pill"><?php echo esc_html( number_format_i18n( $spp_conversation['unread_count'] ) ); ?></span>
							<?php endif; ?>
						</span>
						<span class="spp-conv-preview"><?php echo esc_html( $spp_conversation['last_message'] ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
			<nav class="spp-message-pages" aria-label="<?php esc_attr_e( 'Conversation pages', 'sports-player-platform' ); ?>">
				<a data-spp-inbox-prev href="<?php echo esc_url( $view['previous_page'] ); ?>" <?php echo '' === $view['previous_page'] ? 'hidden' : ''; ?>><?php esc_html_e( 'Newer', 'sports-player-platform' ); ?></a>
				<a data-spp-inbox-next href="<?php echo esc_url( $view['next_page'] ); ?>" <?php echo '' === $view['next_page'] ? 'hidden' : ''; ?>><?php esc_html_e( 'Older', 'sports-player-platform' ); ?></a>
			</nav>
		</aside>

		<section class="spp-thread-panel" aria-label="<?php esc_attr_e( 'Message thread', 'sports-player-platform' ); ?>">
			<?php if ( $spp_open_id ) : ?>
				<h3><?php echo esc_html( $spp_open_thread['subject'] ); ?></h3>
				<button type="button" class="spp-btn spp-btn-secondary" data-spp-older <?php echo $spp_open_thread['older'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Load older messages', 'sports-player-platform' ); ?></button>
				<div class="spp-thread-messages" data-spp-thread tabindex="0" role="log" aria-label="<?php esc_attr_e( 'Conversation history', 'sports-player-platform' ); ?>">
					<?php foreach ( $spp_open_thread['messages'] as $spp_message ) : ?>
						<article class="spp-bubble <?php echo $spp_message['sender_id'] === $view['user_id'] ? 'is-mine' : 'is-theirs'; ?>" data-message-id="<?php echo esc_attr( $spp_message['id'] ); ?>">
							<div class="spp-bubble-meta">
								<strong><?php echo esc_html( $spp_message['sender_name'] ); ?></strong>
								<span><?php echo esc_html( $spp_message['sent_at'] ); ?></span>
							</div>
							<div class="spp-bubble-body"><?php echo esc_html( $spp_message['message'] ); ?></div>
						</article>
					<?php endforeach; ?>
				</div>
				<?php if ( $spp_open_thread['can_reply'] ) : ?>
					<?php $spp_reply_id = wp_unique_id( 'spp-reply-' ); ?>
					<form class="spp-reply-form" action="<?php echo esc_url( $spp_ajax_url ); ?>" method="post" data-spp-message-form data-spp-reply>
						<input type="hidden" name="action" value="spp_send_message">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'spp_messaging_nonce' ) ); ?>">
						<input type="hidden" name="conversation_id" value="<?php echo esc_attr( $spp_open_id ); ?>">
						<input type="hidden" name="request_key" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
						<label class="screen-reader-text" for="<?php echo esc_attr( $spp_reply_id ); ?>"><?php esc_html_e( 'Write a reply', 'sports-player-platform' ); ?></label>
						<textarea name="message" id="<?php echo esc_attr( $spp_reply_id ); ?>" rows="2" maxlength="<?php echo esc_attr( SPP_Messaging::MAX_MESSAGE_LENGTH ); ?>" placeholder="<?php esc_attr_e( 'Write a reply…', 'sports-player-platform' ); ?>" required></textarea>
						<button type="submit" class="spp-btn spp-btn-primary"><?php esc_html_e( 'Send reply', 'sports-player-platform' ); ?></button>
						<p data-spp-feedback role="status" hidden></p>
					</form>
				<?php else : ?>
					<p><?php esc_html_e( 'This conversation is available as read-only history.', 'sports-player-platform' ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<div class="spp-thread-empty">
					<span aria-hidden="true">✉</span>
					<h3><?php esc_html_e( 'Choose a conversation', 'sports-player-platform' ); ?></h3>
					<p><?php echo esc_html( '' !== $view['thread_error'] ? $view['thread_error'] : __( 'Select a conversation from the inbox to read messages and reply.', 'sports-player-platform' ) ); ?></p>
				</div>
			<?php endif; ?>
			<p data-spp-thread-feedback role="status" hidden></p>
		</section>
	</div>
</div>
