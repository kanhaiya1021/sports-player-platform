<?php
/**
 * Email for opted-in message recipients.
 *
 * @package Sports_Player_Platform
 *
 * @var array $data Message notification data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h2><?php esc_html_e( 'New message', 'sports-player-platform' ); ?></h2>
<p>
	<?php
	printf(
		/* translators: %s: recipient name. */
		esc_html__( 'Hello %s,', 'sports-player-platform' ),
		esc_html( $data['name'] ?? '' )
	);
	?>
</p>
<p>
	<?php
	printf(
		/* translators: %s: sender name. */
		esc_html__( 'You have a new message from %s.', 'sports-player-platform' ),
		esc_html( $data['sender_name'] ?? '' )
	);
	?>
</p>
<?php if ( ! empty( $data['url'] ) ) : ?>
	<p><a href="<?php echo esc_url( $data['url'] ); ?>"><?php esc_html_e( 'Open Messages', 'sports-player-platform' ); ?></a></p>
<?php endif; ?>
