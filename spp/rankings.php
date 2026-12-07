<?php
/**
 * Public rankings page.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$amelia_shell = function_exists( 'amelia_render_home_block' ) && wp_is_block_theme();
if ( ! $amelia_shell ) {
	get_header();
}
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
<div class="wp-site-blocks"><div class="amelia-site spp-rankings-site">
	<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></header>
<?php endif; ?>
<main class="spp-rankings-page">
	<section class="spp-rankings-hero">
		<div class="spp-rankings-hero-inner">
			<p class="spp-rankings-eyebrow"><?php esc_html_e( 'Player performance', 'sports-player-platform' ); ?></p>
			<h1><?php esc_html_e( 'Player Rankings', 'sports-player-platform' ); ?></h1>
			<p><?php esc_html_e( 'Explore active athlete standings by category, position, school, and graduation year.', 'sports-player-platform' ); ?></p>
		</div>
	</section>
	<section class="spp-rankings-content">
		<div class="spp-rankings-container">
			<?php echo do_shortcode( '[spp_rankings]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	</section>
</main>
<?php
if ( $amelia_shell ) {
	block_footer_area();
	echo '</div></div>';
	wp_footer();
	echo '</body></html>';
} else {
	get_footer();
}
