<?php
/** Dynamic tournament directory. */
defined( 'ABSPATH' ) || exit;
$amelia_shell = function_exists( 'amelia_render_home_block' ) && wp_is_block_theme();
if ( ! $amelia_shell ) {
	get_header();
}
global $wp_query;
$archive = get_post_type_archive_link( 'spp_event' );
$selected_category = SPP_Tournaments::category();
$categories = get_terms( array( 'taxonomy' => 'spp_event_category', 'hide_empty' => true ) );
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
<div class="wp-site-blocks"><div class="amelia-site spp-tournament-site">
	<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); ?></header>
<?php endif; ?>
<main class="spp-tournaments-page">
	<?php if ( is_readable( get_theme_file_path( 'assets/images/hero-basketball.webp' ) ) ): ?>
		<img class="spp-tournaments-hero" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/hero-basketball.webp' ) ); ?>" alt="" fetchpriority="high">
	<?php endif; ?>
	<div class="spp-tournaments-container">
		<header class="spp-tournaments-intro">
			<p class="spp-tournaments-eyebrow"><?php esc_html_e( 'Showcase your team’s skills', 'sports-player-platform' ); ?></p>
			<h1><?php esc_html_e( 'Tournaments', 'sports-player-platform' ); ?></h1>
			<p><?php esc_html_e( 'Find your next tournament. Explore upcoming events, discover the details, and take your team to the next level.', 'sports-player-platform' ); ?></p>
		</header>
		<div id="spp-tournament-directory">
			<div class="spp-tournament-toolbar">
				<nav class="spp-tournament-categories" aria-label="<?php esc_attr_e( 'Tournament categories', 'sports-player-platform' ); ?>">
					<a href="<?php echo esc_url( $archive ); ?>" <?php echo ! $selected_category ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'All tournaments', 'sports-player-platform' ); ?></a>
					<?php if ( ! is_wp_error( $categories ) ): foreach ( $categories as $category ): ?>
						<a href="<?php echo esc_url( add_query_arg( 'tournament_category', $category->term_id, $archive ) ); ?>" <?php echo $selected_category === (int) $category->term_id ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $category->name ); ?></a>
					<?php endforeach; endif; ?>
				</nav>
				<div class="spp-tournament-views" role="group" aria-label="<?php esc_attr_e( 'Results layout', 'sports-player-platform' ); ?>" hidden>
					<button type="button" data-view="grid" aria-pressed="true"><?php esc_html_e( 'Grid', 'sports-player-platform' ); ?></button>
					<button type="button" data-view="list" aria-pressed="false"><?php esc_html_e( 'List', 'sports-player-platform' ); ?></button>
				</div>
			</div>
			<p class="spp-tournament-count" tabindex="-1"><?php printf( esc_html( _n( '%s upcoming tournament', '%s upcoming tournaments', $wp_query->found_posts, 'sports-player-platform' ) ), esc_html( number_format_i18n( $wp_query->found_posts ) ) ); ?></p>
			<div class="spp-tournament-cards" data-layout="grid">
				<?php while ( have_posts() ): the_post();
					$id = get_the_ID();
					$start = (int) get_post_meta( $id, '_spp_event_start', true );
					$deadline = (int) get_post_meta( $id, '_spp_event_registration_deadline', true );
					$location = (string) get_post_meta( $id, '_spp_event_location', true );
					$fee = (string) get_post_meta( $id, '_spp_event_fee', true );
					$registration = (string) get_post_meta( $id, '_spp_event_registration_url', true );
					$registration_open = $registration && ( ! $deadline || $deadline > time() );
					$tags = preg_split( '/\R/', (string) get_post_meta( $id, '_spp_event_tags', true ), -1, PREG_SPLIT_NO_EMPTY );
					?>
					<article class="spp-tournament-card">
						<div class="spp-tournament-card-top">
							<a class="spp-tournament-art" href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
								<?php if ( has_post_thumbnail() ): the_post_thumbnail( 'medium', array( 'loading' => 'lazy', 'alt' => '' ) ); else: ?>
									<span aria-hidden="true"><?php echo esc_html( wp_date( 'M', $start ) ); ?><strong><?php echo esc_html( wp_date( 'd', $start ) ); ?></strong></span>
								<?php endif; ?>
							</a>
							<div class="spp-tournament-card-copy">
								<p class="spp-tournaments-eyebrow"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
								<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
								<div class="spp-tournament-actions">
									<a class="spp-tournament-button" href="<?php echo esc_url( $registration_open ? $registration : get_permalink() ); ?>"><?php echo $registration_open ? esc_html__( 'Register now', 'sports-player-platform' ) : esc_html__( 'View details', 'sports-player-platform' ); ?></a>
									<?php if ( '' !== $fee ): ?><span class="spp-tournament-fee"><?php echo esc_html( $fee ); ?></span><?php endif; ?>
								</div>
							</div>
						</div>
						<div class="spp-tournament-meta">
							<time datetime="<?php echo esc_attr( wp_date( DATE_W3C, $start ) ); ?>"><?php echo esc_html( wp_date( get_option( 'date_format' ), $start ) ); ?></time>
							<?php if ( '' !== $location ): ?><span><?php echo esc_html( $location ); ?></span><?php endif; ?>
						</div>
						<?php if ( has_excerpt() ): ?><p class="spp-tournament-excerpt"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p><?php endif; ?>
						<?php if ( $tags ): ?><ul class="spp-tournament-tags"><?php foreach ( $tags as $tag ): ?><li><?php echo esc_html( $tag ); ?></li><?php endforeach; ?></ul><?php endif; ?>
					</article>
				<?php endwhile; ?>
			</div>
			<?php if ( ! $wp_query->post_count ): ?><p class="spp-tournament-empty"><?php esc_html_e( 'No upcoming tournaments in this category. Check back for new events.', 'sports-player-platform' ); ?></p><?php endif; ?>
			<?php if ( $wp_query->max_num_pages > 1 ): ?>
				<nav class="spp-tournament-pagination" aria-label="<?php esc_attr_e( 'Tournament pages', 'sports-player-platform' ); ?>"><?php echo wp_kses_post( paginate_links( array( 'current' => max( 1, get_query_var( 'paged' ) ), 'total' => $wp_query->max_num_pages, 'add_args' => $selected_category ? array( 'tournament_category' => $selected_category ) : array() ) ) ); ?></nav>
			<?php endif; ?>
		</div>
		<p id="spp-tournament-status" role="status" aria-live="polite" data-loading="<?php esc_attr_e( 'Loading tournaments…', 'sports-player-platform' ); ?>" data-error="<?php esc_attr_e( 'Could not load tournaments. Please try the category link again.', 'sports-player-platform' ); ?>"></p>
	</div>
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
