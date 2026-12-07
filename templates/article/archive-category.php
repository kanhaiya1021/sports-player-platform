<?php
/** Dynamic FAAST category archive. */
defined( 'ABSPATH' ) || exit;

$amelia_shell = function_exists( 'amelia_render_home_block' ) && wp_is_block_theme();
$category     = get_queried_object();
$hero_data    = function_exists( 'amelia_home_fields' ) ? (array) amelia_home_fields( 'hero' ) : array();
$hero_id      = absint( $hero_data['image'] ?? 0 );
$description  = $category instanceof WP_Term ? trim( strip_tags( (string) $category->description ) ) : '';

if ( ! $amelia_shell ) {
	get_header();
}
global $wp_query;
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
<div class="wp-site-blocks"><div class="amelia-site spp-article-site">
	<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></header>
<?php endif; ?>
<main class="spp-article-archive">
	<section class="spp-article-archive-hero spp-article-category-hero">
		<?php if ( $hero_id ) : ?>
			<div class="spp-article-category-media" aria-hidden="true">
				<?php amelia_image( $hero_id, 'spp-article-category-image', '100vw', true ); ?>
			</div>
		<?php endif; ?>
		<div class="spp-article-container spp-article-category-copy">
			<a class="spp-article-category-back" href="<?php echo esc_url( home_url( '/blog/' ) ); ?>">&larr; <?php esc_html_e( 'Back to all articles', 'sports-player-platform' ); ?></a>
			<p class="spp-article-eyebrow"><?php esc_html_e( 'FAAST Blog Category', 'sports-player-platform' ); ?></p>
			<h1><?php single_cat_title(); ?></h1>
			<p><?php echo esc_html( $description ?: __( 'Guidance, stories, and useful ideas for athletes, coaches, families, and teams.', 'sports-player-platform' ) ); ?></p>
		</div>
	</section>

	<div class="spp-article-container spp-article-archive-body">
		<div class="spp-article-archive-heading">
			<h2><?php printf( esc_html__( 'More in %s', 'sports-player-platform' ), esc_html( single_cat_title( '', false ) ) ); ?></h2>
			<span><?php printf( esc_html( _n( '%s article', '%s articles', $wp_query->found_posts, 'sports-player-platform' ) ), esc_html( number_format_i18n( $wp_query->found_posts ) ) ); ?></span>
		</div>
		<?php if ( have_posts() ) : ?>
			<div class="spp-article-grid">
				<?php while ( have_posts() ) : ?>
					<?php the_post(); ?>
					<article class="spp-article-card">
						<a class="spp-article-card-media" href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'large', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
							<?php else : ?>
								<span aria-hidden="true"><?php esc_html_e( 'FAAST', 'sports-player-platform' ); ?></span>
							<?php endif; ?>
						</a>
						<div class="spp-article-card-body">
							<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
							<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 24 ) ); ?></p>
							<a class="spp-article-read" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read article', 'sports-player-platform' ); ?> &rarr;</a>
						</div>
					</article>
				<?php endwhile; ?>
			</div>
		<?php else : ?>
			<p class="spp-article-empty"><?php esc_html_e( 'No articles have been published in this category yet.', 'sports-player-platform' ); ?></p>
		<?php endif; ?>
		<?php if ( $wp_query->max_num_pages > 1 ) : ?>
			<nav class="spp-article-pagination" aria-label="<?php esc_attr_e( 'Category pages', 'sports-player-platform' ); ?>">
				<?php echo wp_kses_post( paginate_links( array( 'total' => $wp_query->max_num_pages, 'current' => max( 1, get_query_var( 'paged' ) ) ) ) ); ?>
			</nav>
		<?php endif; ?>
	</div>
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
