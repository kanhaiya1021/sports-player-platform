<?php
/** Dynamic public Tournament detail page. */
defined( 'ABSPATH' ) || exit;

$amelia_shell = function_exists( 'amelia_render_home_block' ) && wp_is_block_theme();
if ( ! $amelia_shell ) {
	get_header();
}
remove_filter( 'the_content', array( SPP_Homepage::class, 'event_details' ) );
?>
<?php if ( $amelia_shell ) : ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks"><div class="amelia-site spp-tournament-single-site">
	<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></header>
<?php endif; ?>

<main class="spp-event-single">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php
		$id = get_the_ID();
		$start = (int) get_post_meta( $id, '_spp_event_start', true );
		$deadline = (int) get_post_meta( $id, '_spp_event_registration_deadline', true );
		$location = trim( (string) get_post_meta( $id, '_spp_event_location', true ) );
		$fee = trim( (string) get_post_meta( $id, '_spp_event_fee', true ) );
		$registration = esc_url_raw( (string) get_post_meta( $id, '_spp_event_registration_url', true ), array( 'http', 'https' ) );
		$registration_open = $registration && ( ! $deadline || $deadline > time() );
		$tags = preg_split( '/\R/', (string) get_post_meta( $id, '_spp_event_tags', true ), -1, PREG_SPLIT_NO_EMPTY );
		$categories = get_the_terms( $id, 'spp_event_category' );
		$date_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		?>
		<section class="spp-event-hero">
			<?php if ( has_post_thumbnail() ) : ?><div class="spp-event-hero-media"><?php the_post_thumbnail( 'full', array( 'fetchpriority' => 'high', 'alt' => '' ) ); ?></div><?php endif; ?>
			<div class="spp-event-hero-shade"></div>
			<div class="spp-event-container spp-event-hero-copy">
				<a class="spp-event-back" href="<?php echo esc_url( get_post_type_archive_link( 'spp_event' ) ); ?>">&larr; <?php esc_html_e( 'All tournaments', 'sports-player-platform' ); ?></a>
				<p class="spp-event-eyebrow"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
				<h1><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?><p class="spp-event-summary"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p><?php endif; ?>
				<div class="spp-event-primary-actions">
					<?php if ( $registration_open ) : ?><a class="spp-event-button" href="<?php echo esc_url( $registration ); ?>" rel="noopener noreferrer"><?php esc_html_e( 'Register now', 'sports-player-platform' ); ?></a><?php endif; ?>
					<?php if ( '' !== $fee ) : ?><span class="spp-event-fee"><?php echo esc_html( $fee ); ?></span><?php endif; ?>
				</div>
			</div>
		</section>

		<div class="spp-event-container spp-event-layout">
			<article class="spp-event-panel spp-event-description">
				<h2><?php esc_html_e( 'Tournament details', 'sports-player-platform' ); ?></h2>
				<?php if ( trim( (string) get_the_content() ) ) : ?>
					<div class="spp-event-content"><?php the_content(); ?></div>
				<?php elseif ( has_excerpt() ) : ?>
					<p><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'More tournament information will be added soon.', 'sports-player-platform' ); ?></p>
				<?php endif; ?>

				<?php if ( $tags ) : ?>
					<h2><?php esc_html_e( 'Event highlights', 'sports-player-platform' ); ?></h2>
					<ul class="spp-event-tags"><?php foreach ( $tags as $tag ) : ?><li><?php echo esc_html( trim( $tag ) ); ?></li><?php endforeach; ?></ul>
				<?php endif; ?>
			</article>

			<aside class="spp-event-panel spp-event-facts" aria-label="<?php esc_attr_e( 'Tournament schedule and location', 'sports-player-platform' ); ?>">
				<h2><?php esc_html_e( 'At a glance', 'sports-player-platform' ); ?></h2>
				<?php if ( $start ) : ?><div><span><?php esc_html_e( 'Starts', 'sports-player-platform' ); ?></span><time datetime="<?php echo esc_attr( wp_date( DATE_W3C, $start ) ); ?>"><?php echo esc_html( wp_date( $date_format, $start ) ); ?></time></div><?php endif; ?>
				<?php if ( $deadline ) : ?><div><span><?php esc_html_e( 'Registration deadline', 'sports-player-platform' ); ?></span><time datetime="<?php echo esc_attr( wp_date( DATE_W3C, $deadline ) ); ?>"><?php echo esc_html( wp_date( $date_format, $deadline ) ); ?></time></div><?php endif; ?>
				<?php if ( $location ) : ?><div><span><?php esc_html_e( 'Venue', 'sports-player-platform' ); ?></span><strong><?php echo esc_html( $location ); ?></strong></div><?php endif; ?>
				<?php if ( $fee ) : ?><div><span><?php esc_html_e( 'Entry fee', 'sports-player-platform' ); ?></span><strong><?php echo esc_html( $fee ); ?></strong></div><?php endif; ?>
				<?php if ( $categories && ! is_wp_error( $categories ) ) : ?><div><span><?php esc_html_e( 'Category', 'sports-player-platform' ); ?></span><strong><?php echo esc_html( implode( ', ', wp_list_pluck( $categories, 'name' ) ) ); ?></strong></div><?php endif; ?>
				<?php if ( $registration_open ) : ?><a class="spp-event-button spp-event-button-wide" href="<?php echo esc_url( $registration ); ?>" rel="noopener noreferrer"><?php esc_html_e( 'Complete registration', 'sports-player-platform' ); ?></a><?php elseif ( $deadline && $deadline <= time() ) : ?><p class="spp-event-closed"><?php esc_html_e( 'Registration has closed.', 'sports-player-platform' ); ?></p><?php endif; ?>
			</aside>
		</div>
	<?php endwhile; ?>
</main>

<?php
if ( function_exists( 'amelia_render_home_block' ) ) {
	echo amelia_render_home_block( 'game-cta' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
if ( $amelia_shell ) {
	block_footer_area();
	echo '</div></div>';
	wp_footer();
	echo '</body></html>';
} else {
	get_footer();
}
