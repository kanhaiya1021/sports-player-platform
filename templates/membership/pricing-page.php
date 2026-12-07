<?php
/** Pricing landing page with the shared, editable plan catalogue. */
defined( 'ABSPATH' ) || exit;
$amelia_shell = function_exists( 'amelia_render_home_block' ) && wp_is_block_theme();
if ( ! $amelia_shell ) {
	get_header();
}
?>
<?php if ( $amelia_shell ): ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks"><div class="amelia-site spp-pricing-site">
	<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); ?></header>
<?php endif; ?>
<main class="spp-pricing-page">
	<header class="spp-pricing-intro">
		<h1><?php esc_html_e( 'Invest in your game. Choose your plan.', 'sports-player-platform' ); ?></h1>
		<p><?php esc_html_e( 'Find the right fit for your sporting journey.', 'sports-player-platform' ); ?></p>
	</header>
	<div class="spp-pricing-content">
		<?php while ( have_posts() ): the_post(); ?>
			<?php the_content(); ?>
		<?php endwhile; ?>
	</div>
	<p class="spp-pricing-note"><?php esc_html_e( 'Prices in USD. Tournament entry and coaching sessions are separate.', 'sports-player-platform' ); ?></p>
</main>
<?php
if ( function_exists( 'amelia_render_home_block' ) ) {
	echo amelia_render_home_block( 'game-cta' );
}
if ( $amelia_shell ) {
	block_footer_area();
	echo '</div></div>';
	wp_footer();
	echo '</body></html>';
} else {
	get_footer();
}
