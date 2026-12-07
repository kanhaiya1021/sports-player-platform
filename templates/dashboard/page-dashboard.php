<?php
/**
 * FAAST inner-page shell for member dashboard pages.
 *
 * @package Sports_Player_Platform
 */

defined( 'ABSPATH' ) || exit;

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
<div class="wp-site-blocks"><div class="amelia-site spp-dashboard-site">
	<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></header>
<?php endif; ?>
<main class="spp-dashboard-page">
	<div class="spp-dashboard-page-glow" aria-hidden="true"></div>
	<div class="spp-dashboard-container">
		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>
			<?php the_content(); ?>
		<?php endwhile; ?>
	</div>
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
