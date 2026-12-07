<?php
/**
 * Faast landing layout for registration and login pages.
 *
 * @package Sports_Player_Platform
 */

defined( 'ABSPATH' ) || exit;

$page = get_queried_object();
$is_registration = has_shortcode( $page->post_content, 'spp_register_form' );
$heading = $is_registration ? __( 'Create your account', 'sports-player-platform' ) : __( 'Welcome back', 'sports-player-platform' );
$intro = $is_registration
	? __( 'Build your player profile, find talent, or support your athlete.', 'sports-player-platform' )
	: __( 'Log in to pick up where you left off.', 'sports-player-platform' );
$header = amelia_render_home_block( 'header' );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'spp-auth-landing' ); ?>>
<?php wp_body_open(); ?>
<div class="amelia-site spp-auth-page">
	<a class="spp-auth-skip" href="#spp-auth-main"><?php esc_html_e( 'Skip to content', 'sports-player-platform' ); ?></a>
	<?php if ( trim( $header ) !== '' ) : ?>
		<header class="amelia-header-part"><?php echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by Amelia. ?></header>
	<?php else : ?>
		<header class="amelia-container spp-auth-fallback-header"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a></header>
	<?php endif; ?>
	<main id="spp-auth-main" class="spp-auth-layout">
		<div class="spp-auth-intro">
			<img src="<?php echo esc_url( get_theme_file_uri( 'assets/images/program-elite.webp' ) ); ?>" width="1200" height="800" alt="" fetchpriority="high">
			<div class="spp-auth-intro-copy">
				<h1><?php echo esc_html( $heading ); ?></h1>
				<p><?php echo esc_html( $intro ); ?></p>
			</div>
		</div>
		<div class="spp-auth-content">
			<?php while ( have_posts() ) : the_post(); the_content(); endwhile; ?>
		</div>
	</main>
	<?php block_footer_area(); ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
