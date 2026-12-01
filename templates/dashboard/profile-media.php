<?php
/**
 * Existing gallery photos and highlight video previews.
 *
 * @package Sports_Player_Platform
 *
 * @var array $view Dashboard data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$profile = $view['profile'];
?>
<?php if ( $profile['gallery'] ) : ?>
	<h4><?php esc_html_e( 'Saved gallery photos', 'sports-player-platform' ); ?></h4>
	<div class="spp-dashboard-gallery">
		<?php foreach ( $profile['gallery'] as $key => $url ) : ?>
			<label class="spp-card">
				<img src="<?php echo esc_url( $url ); ?>" alt="" loading="lazy" referrerpolicy="no-referrer">
				<span><input type="checkbox" name="spp_remove_gallery[]" value="<?php echo esc_attr( $key ); ?>"> <?php esc_html_e( 'Remove photo', 'sports-player-platform' ); ?></span>
			</label>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
<?php if ( '' !== $profile['videos_highlights'] ) : ?>
	<h4><?php esc_html_e( 'Saved highlight videos', 'sports-player-platform' ); ?></h4>
	<div class="spp-dashboard-videos">
		<?php foreach ( array_filter( SPP_Player_Profile::urls( $profile['videos_highlights'] ) ) as $url ) : ?>
			<?php $embed = SPP_Dashboard_Media::embed_url( $url ); ?>
			<?php if ( '' !== $embed ) : ?>
				<iframe src="<?php echo esc_url( $embed ); ?>" title="<?php esc_attr_e( 'Highlight video', 'sports-player-platform' ); ?>" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
			<?php else : ?>
				<a href="<?php echo esc_url( $url ); ?>" rel="noreferrer"><?php echo esc_html( $url ); ?></a>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
