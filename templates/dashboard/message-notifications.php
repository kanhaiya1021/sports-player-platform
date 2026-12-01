<?php
/**
 * Dashboard notification bell.
 *
 * @package Sports_Player_Platform
 *
 * @var array $spp_notices Unread notices for the actor.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<details class="spp-notif-wrap" data-spp-notifications>
	<summary class="spp-nav-item">
		<span aria-hidden="true">🔔</span>
		<?php esc_html_e( 'Notifications', 'sports-player-platform' ); ?>
		<span class="spp-unread-pill" data-spp-notice-count <?php echo $spp_notices['total'] ? '' : 'hidden'; ?>><?php echo esc_html( number_format_i18n( $spp_notices['total'] ) ); ?></span>
	</summary>
	<div class="spp-notif-dropdown">
		<div data-spp-notice-items>
			<?php if ( ! $spp_notices['items'] ) : ?>
				<p><?php esc_html_e( 'You have no unread notifications.', 'sports-player-platform' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $spp_notices['items'] as $spp_item ) : ?>
				<?php if ( '' !== $spp_item['link'] ) : ?>
					<a class="spp-notif-item" href="<?php echo esc_url( $spp_item['link'] ); ?>"><?php echo esc_html( $spp_item['title'] ); ?></a>
				<?php else : ?>
					<p class="spp-notif-item"><?php echo esc_html( $spp_item['title'] ); ?></p>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<button type="button" class="spp-btn spp-btn-secondary" data-spp-notice-read data-through="<?php echo esc_attr( $spp_notices['through'] ); ?>" <?php echo $spp_notices['total'] ? '' : 'hidden'; ?>>
			<?php esc_html_e( 'Mark all read', 'sports-player-platform' ); ?>
		</button>
		<p data-spp-notice-feedback role="status" hidden></p>
	</div>
</details>
