<?php
/** Dynamic FAAST Article detail. */
defined( 'ABSPATH' ) || exit;
$amelia_shell = function_exists( 'amelia_render_home_block' ) && wp_is_block_theme();
if ( ! $amelia_shell ) { get_header(); }
?>
<?php if ( $amelia_shell ) : ?>
<!DOCTYPE html><html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head><body <?php body_class(); ?>><?php wp_body_open(); ?><div class="wp-site-blocks"><div class="amelia-site spp-article-site"><header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></header>
<?php endif; ?>
<main class="spp-article-single"><?php while ( have_posts() ) : the_post(); ?>
	<?php if ( post_password_required() ) : ?>
		<div class="spp-article-reading spp-article-content">
			<h1><?php the_title(); ?></h1>
			<?php the_content(); ?>
		</div>
		<?php continue; ?>
	<?php endif; ?>
	<header class="spp-article-single-header"><div class="spp-article-reading"><a href="<?php echo esc_url( home_url( '/blog/' ) ); ?>">&larr; <?php esc_html_e( 'All articles', 'sports-player-platform' ); ?></a><p class="spp-article-eyebrow"><?php esc_html_e( 'FAAST Insights', 'sports-player-platform' ); ?></p><h1><?php the_title(); ?></h1><?php if ( has_excerpt() ) : ?><p class="spp-article-deck"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p><?php endif; ?><div class="spp-article-byline"><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time><span aria-hidden="true">•</span><span><?php printf( esc_html__( '%s min read', 'sports-player-platform' ), esc_html( max( 1, (int) ceil( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 220 ) ) ) ); ?></span></div></div></header>
	<?php if ( has_post_thumbnail() ) : ?><div class="spp-article-container"><figure class="spp-article-featured"><?php the_post_thumbnail( 'full', array( 'fetchpriority' => 'high', 'alt' => '' ) ); ?></figure></div><?php endif; ?>
	<div class="spp-article-reading spp-article-content"><?php the_content(); ?></div>
	<nav class="spp-article-post-nav" aria-label="<?php esc_attr_e( 'More articles', 'sports-player-platform' ); ?>"><div class="spp-article-container"><?php previous_post_link( '<div><span>' . esc_html__( 'Previous', 'sports-player-platform' ) . '</span>%link</div>', '%title' ); ?><?php next_post_link( '<div><span>' . esc_html__( 'Next', 'sports-player-platform' ) . '</span>%link</div>', '%title' ); ?></div></nav>
<?php endwhile; ?></main>
<?php if ( function_exists( 'amelia_render_home_block' ) ) { echo amelia_render_home_block( 'game-cta' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php if ( $amelia_shell ) { block_footer_area(); echo '</div></div>'; wp_footer(); echo '</body></html>'; } else { get_footer(); } ?>
