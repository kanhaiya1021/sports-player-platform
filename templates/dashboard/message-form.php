<?php
/**
 * Compose a new message from the inbox or a player profile.
 *
 * @package Sports_Player_Platform
 *
 * @var array $view Composer fields.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$spp_compose_id     = wp_unique_id( 'spp-compose-' );
$spp_compose_target = $view['recipient'] ?? 0;
?>
<form class="spp-form spp-compose-form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-spp-message-form>
	<input type="hidden" name="action" value="spp_send_message">
	<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'spp_messaging_nonce' ) ); ?>">
	<input type="hidden" name="request_key" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>">
	<?php if ( $spp_compose_target ) : ?>
		<input type="hidden" name="recipient_id" value="<?php echo esc_attr( $spp_compose_target ); ?>">
	<?php else : ?>
		<div class="spp-form-field">
			<label for="<?php echo esc_attr( $spp_compose_id . '-search' ); ?>"><?php esc_html_e( 'Find a contact by name', 'sports-player-platform' ); ?></label>
			<div class="spp-player-picker">
				<input type="search" id="<?php echo esc_attr( $spp_compose_id . '-search' ); ?>" maxlength="80" data-spp-player-search>
				<button type="button" class="spp-btn spp-btn-secondary" data-spp-player-find><?php esc_html_e( 'Find', 'sports-player-platform' ); ?></button>
			</div>
		</div>
		<p class="spp-form-field">
			<label for="<?php echo esc_attr( $spp_compose_id . '-player' ); ?>"><?php esc_html_e( 'Contact', 'sports-player-platform' ); ?></label>
			<select id="<?php echo esc_attr( $spp_compose_id . '-player' ); ?>" name="recipient_id" required>
				<option value=""><?php esc_html_e( 'Select a contact', 'sports-player-platform' ); ?></option>
				<?php foreach ( $view['recipients'] as $spp_player ) : ?>
					<option value="<?php echo esc_attr( $spp_player['id'] ); ?>"><?php echo esc_html( $spp_player['name'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
	<?php endif; ?>
	<p class="spp-form-field">
		<label for="<?php echo esc_attr( $spp_compose_id . '-subject' ); ?>"><?php esc_html_e( 'Subject', 'sports-player-platform' ); ?></label>
		<input type="text" id="<?php echo esc_attr( $spp_compose_id . '-subject' ); ?>" name="subject" maxlength="<?php echo esc_attr( SPP_Messaging::MAX_SUBJECT_LENGTH ); ?>" required>
	</p>
	<p class="spp-form-field">
		<label for="<?php echo esc_attr( $spp_compose_id . '-body' ); ?>"><?php esc_html_e( 'Message', 'sports-player-platform' ); ?></label>
		<textarea name="message" id="<?php echo esc_attr( $spp_compose_id . '-body' ); ?>" rows="3" maxlength="<?php echo esc_attr( SPP_Messaging::MAX_MESSAGE_LENGTH ); ?>" required></textarea>
	</p>
	<button type="submit" class="spp-btn spp-btn-primary"><?php esc_html_e( 'Send message', 'sports-player-platform' ); ?></button>
	<p data-spp-feedback role="status" hidden></p>
</form>
