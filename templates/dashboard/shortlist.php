<?php
/**
 * Coach and parent shortlist.
 *
 * @package Sports_Player_Platform
 *
 * @var array $view Dashboard view data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="spp-dashboard-wrap" data-spp-shortlist>
	<?php require SPP_PLUGIN_DIR . 'templates/dashboard/nav.php'; ?>

	<h2><?php esc_html_e( 'Saved Players', 'sports-player-platform' ); ?></h2>
	<p class="spp-notice" data-spp-feedback role="status" tabindex="-1" hidden></p>
	<p data-spp-empty <?php echo $view['saved_players'] ? 'hidden' : ''; ?>>
		<?php esc_html_e( 'Your shortlist has no published players.', 'sports-player-platform' ); ?>
		<a href="<?php echo esc_url( get_post_type_archive_link( 'player' ) ); ?>"><?php esc_html_e( 'Browse Players', 'sports-player-platform' ); ?></a>
	</p>

	<?php if ( $view['saved_players'] ) : ?>
		<div class="spp-table-scroll" data-spp-shortlist-table role="region" aria-label="<?php esc_attr_e( 'Saved players', 'sports-player-platform' ); ?>" tabindex="0">
			<table class="spp-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Player', 'sports-player-platform' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Saved on', 'sports-player-platform' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Notes', 'sports-player-platform' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Actions', 'sports-player-platform' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $view['saved_players'] as $item ) : ?>
						<?php
						$remove_label = sprintf(
							/* translators: %s: player name. */
							__( 'Remove %s from shortlist', 'sports-player-platform' ),
							$item['player_name']
						);
						?>
						<tr>
							<td>
								<a href="<?php echo esc_url( get_permalink( (int) $item['player_id'] ) ); ?>"><?php echo esc_html( $item['player_name'] ); ?></a>
							</td>
							<td><?php echo esc_html( spp_format_date( $item['saved_at'] ) ); ?></td>
							<td><?php echo esc_html( $item['notes'] ?? '' ); ?></td>
							<td>
								<form data-spp-action method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
									data-spp-confirm="<?php esc_attr_e( 'Remove this player from your shortlist?', 'sports-player-platform' ); ?>">
									<input type="hidden" name="action" value="spp_remove_saved_player">
									<input type="hidden" name="player_id" value="<?php echo esc_attr( $item['player_id'] ); ?>">
									<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'spp_remove_saved_player' ) ); ?>">
									<button type="submit" class="spp-btn spp-btn-danger" aria-label="<?php echo esc_attr( $remove_label ); ?>">
										<?php esc_html_e( 'Remove', 'sports-player-platform' ); ?>
									</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
