<?php
/** Coach directory powered by the public Coach Profiles archive. */
defined( 'ABSPATH' ) || exit;
$amelia_shell = function_exists( 'amelia_render_home_block' ) && wp_is_block_theme();
if ( ! $amelia_shell ) {
	get_header();
}

global $wp_query;
$filters = SPP_Coach_Directory::filters();
$archive_url = get_post_type_archive_link( 'spp_coach_profile' );
wp_parse_str( (string) wp_parse_url( $archive_url, PHP_URL_QUERY ), $route_args );
$hero_image = get_theme_file_path( 'assets/images/hero-basketball.webp' );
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
<div class="wp-site-blocks"><div class="amelia-site spp-coaches-shell">
	<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); ?></header>
<?php endif; ?>
<main class="spp-coaches-page" id="spp-coaches">
	<?php if ( is_readable( $hero_image ) ): ?>
		<img class="spp-coaches-backdrop" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/hero-basketball.webp' ) ); ?>" alt="" fetchpriority="high">
	<?php endif; ?>
	<div class="spp-coaches-container">
		<header class="spp-coaches-intro">
			<p class="spp-coaches-eyebrow"><?php esc_html_e( 'Showcase your team’s skills', 'sports-player-platform' ); ?></p>
			<h1><?php esc_html_e( 'Our Coaches', 'sports-player-platform' ); ?></h1>
			<p><?php esc_html_e( 'Find a coach for your next step. Explore coach profiles and discover the experience behind the team.', 'sports-player-platform' ); ?></p>
		</header>
		<section class="spp-coaches-filter" aria-labelledby="spp-coaches-filter-title">
			<h2 id="spp-coaches-filter-title"><?php esc_html_e( 'Filter', 'sports-player-platform' ); ?></h2>
			<p><?php esc_html_e( 'Find coaches by name and experience.', 'sports-player-platform' ); ?></p>
			<form id="spp-coaches-form" action="<?php echo esc_url( $archive_url ); ?>" method="get">
				<?php foreach ( $route_args as $key => $value ): ?>
					<?php if ( is_string( $value ) ): ?><input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>"><?php endif; ?>
				<?php endforeach; ?>
				<div><label class="screen-reader-text" for="spp-coach-name"><?php esc_html_e( 'Coach name', 'sports-player-platform' ); ?></label><input type="search" id="spp-coach-name" name="coach_name" placeholder="<?php esc_attr_e( 'Coach name', 'sports-player-platform' ); ?>" value="<?php echo esc_attr( $filters['name'] ); ?>"></div>
				<div><label class="screen-reader-text" for="spp-coach-experience"><?php esc_html_e( 'Experience', 'sports-player-platform' ); ?></label><select id="spp-coach-experience" name="coach_experience">
					<option value=""><?php esc_html_e( 'All experience levels', 'sports-player-platform' ); ?></option>
					<?php foreach ( array( '0-4' => __( '0–4 years', 'sports-player-platform' ), '5-9' => __( '5–9 years', 'sports-player-platform' ), '10' => __( '10+ years', 'sports-player-platform' ) ) as $value => $label ): ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $filters['experience'], (string) $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select></div>
				<button type="submit"><?php esc_html_e( 'Filter', 'sports-player-platform' ); ?></button>
				<a class="spp-coaches-reset" href="<?php echo esc_url( $archive_url ); ?>" <?php echo '' === $filters['name'] && '' === $filters['experience'] ? 'hidden' : ''; ?>><?php esc_html_e( 'Reset filters', 'sports-player-platform' ); ?></a>
			</form>
		</section>
		<p id="spp-coaches-status" role="status" aria-live="polite" data-loading="<?php esc_attr_e( 'Loading coaches…', 'sports-player-platform' ); ?>" data-error="<?php esc_attr_e( 'Could not load coaches. Please try the Filter button again.', 'sports-player-platform' ); ?>"></p>
		<section id="spp-coaches-results" aria-label="<?php esc_attr_e( 'Coach profiles', 'sports-player-platform' ); ?>">
			<p class="spp-coaches-count" tabindex="-1"><?php printf( esc_html( _n( '%s coach found', '%s coaches found', $wp_query->found_posts, 'sports-player-platform' ) ), esc_html( number_format_i18n( $wp_query->found_posts ) ) ); ?></p>
			<div class="spp-coaches-grid">
				<?php while ( have_posts() ): the_post(); ?>
					<article class="spp-coach-tile">
						<a href="<?php the_permalink(); ?>">
							<?php if ( has_post_thumbnail() ): ?>
								<?php the_post_thumbnail( 'large', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
							<?php else: ?>
								<span class="spp-coach-placeholder" aria-hidden="true"><?php echo esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span>
							<?php endif; ?>
							<?php $years = get_post_meta( get_the_ID(), '_spp_coach_experience', true ); ?>
							<?php if ( '' !== $years ): ?><span class="spp-coach-years"><?php printf( esc_html__( '%s years', 'sports-player-platform' ), esc_html( $years ) ); ?></span><?php endif; ?>
							<?php
							$role = trim( (string) get_post_meta( get_the_ID(), '_spp_coach_role', true ) );
							$role = $role ?: ( has_excerpt() ? trim( wp_strip_all_tags( get_the_excerpt() ) ) : '' );
							?>
							<div class="spp-coach-caption"><h2><?php the_title(); ?></h2><?php if ( $role ): ?><p><?php echo esc_html( $role ); ?></p><?php endif; ?></div>
						</a>
					</article>
				<?php endwhile; ?>
			</div>
			<?php if ( ! $wp_query->post_count ): ?><p class="spp-coaches-empty"><?php esc_html_e( 'No coaches match these filters. Try another name or experience level.', 'sports-player-platform' ); ?></p><?php endif; ?>
			<?php if ( $wp_query->max_num_pages > 1 ): ?>
				<nav class="spp-coaches-pagination" aria-label="<?php esc_attr_e( 'Coach directory pages', 'sports-player-platform' ); ?>"><?php echo wp_kses_post( paginate_links( array( 'total' => $wp_query->max_num_pages, 'current' => max( 1, get_query_var( 'paged' ) ), 'add_args' => array_filter( array( 'coach_name' => $filters['name'], 'coach_experience' => $filters['experience'] ), static fn( $value ) => '' !== $value ) ) ) ); ?></nav>
			<?php endif; ?>
		</section>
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
