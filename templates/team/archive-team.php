<?php
/** Dynamic public Team archive. */
defined( 'ABSPATH' ) || exit;

$amelia_shell = function_exists( 'amelia_render_home_block' ) && wp_is_block_theme();
if ( ! $amelia_shell ) { get_header(); }
$archive_url = get_post_type_archive_link( 'team' );
$raw_sport = $_GET['spp_team_sport'] ?? $_GET['sport'] ?? '';
$selected_sport = is_string( $raw_sport ) ? sanitize_text_field( wp_unslash( $raw_sport ) ) : '';
$team_ids = get_posts( array( 'post_type' => 'team', 'post_status' => 'publish', 'has_password' => false, 'fields' => 'ids', 'posts_per_page' => 100, 'orderby' => 'title', 'order' => 'ASC' ) );
$sports = array();
foreach ( $team_ids as $team_id ) {
	$sport = trim( (string) get_post_meta( $team_id, 'sport', true ) );
	if ( '' !== $sport ) { $sports[ strtolower( $sport ) ] = $sport; }
}
natcasesort( $sports );
global $wp_query;
?>
<?php if ( $amelia_shell ) : ?>
<!DOCTYPE html><html <?php language_attributes(); ?>><head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?><div class="wp-site-blocks"><div class="amelia-site spp-team-site">
<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></header>
<?php endif; ?>
<main class="spp-team-archive">
	<?php if ( is_readable( get_theme_file_path( 'assets/images/hero-basketball.webp' ) ) ) : ?><img class="spp-team-backdrop" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/hero-basketball.webp' ) ); ?>" alt="" fetchpriority="high"><?php endif; ?>
	<div class="spp-team-container">
		<header class="spp-team-intro"><p class="spp-team-eyebrow"><?php esc_html_e( 'Built to compete together', 'sports-player-platform' ); ?></p><h1><?php esc_html_e( 'Teams', 'sports-player-platform' ); ?></h1><p><?php esc_html_e( 'Explore team programs, discover their focus, and meet the athletes currently on each roster.', 'sports-player-platform' ); ?></p></header>
		<form class="spp-team-filter" method="get" action="<?php echo esc_url( $archive_url ); ?>">
			<label for="spp-team-sport"><?php esc_html_e( 'Filter by sport', 'sports-player-platform' ); ?></label>
			<select id="spp-team-sport" name="spp_team_sport"><option value=""><?php esc_html_e( 'All sports', 'sports-player-platform' ); ?></option><?php foreach ( $sports as $sport ) : ?><option value="<?php echo esc_attr( $sport ); ?>" <?php selected( $selected_sport, $sport ); ?>><?php echo esc_html( $sport ); ?></option><?php endforeach; ?></select>
			<button type="submit"><?php esc_html_e( 'Apply filter', 'sports-player-platform' ); ?></button><?php if ( $selected_sport ) : ?><a href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'Reset', 'sports-player-platform' ); ?></a><?php endif; ?>
		</form>
		<p class="spp-team-count"><?php printf( esc_html( _n( '%s team found', '%s teams found', $wp_query->found_posts, 'sports-player-platform' ) ), esc_html( number_format_i18n( $wp_query->found_posts ) ) ); ?></p>
		<div class="spp-team-grid">
		<?php while ( have_posts() ) : the_post(); $id = get_the_ID(); $sport = trim( (string) get_post_meta( $id, 'sport', true ) ); $location = trim( (string) get_post_meta( $id, 'location', true ) ); $founded = trim( (string) get_post_meta( $id, 'founded', true ) ); $roster_count = count( SPP_Player_Profile::team_roster( $id ) ); ?>
			<article class="spp-team-card-new"><a class="spp-team-card-media" href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>"><?php if ( has_post_thumbnail() ) : the_post_thumbnail( 'large', array( 'loading' => 'lazy', 'alt' => '' ) ); else : ?><span aria-hidden="true"><?php echo esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span><?php endif; ?></a>
				<div class="spp-team-card-body"><p class="spp-team-eyebrow"><?php echo esc_html( $sport ?: get_bloginfo( 'name' ) ); ?></p><h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><?php if ( has_excerpt() ) : ?><p class="spp-team-card-summary"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p><?php endif; ?>
				<ul class="spp-team-card-facts"><?php if ( $location ) : ?><li><?php echo esc_html( $location ); ?></li><?php endif; ?><?php if ( $founded ) : ?><li><?php printf( esc_html__( 'Established %s', 'sports-player-platform' ), esc_html( $founded ) ); ?></li><?php endif; ?><li><?php printf( esc_html( _n( '%s roster player', '%s roster players', $roster_count, 'sports-player-platform' ) ), esc_html( number_format_i18n( $roster_count ) ) ); ?></li></ul><a class="spp-team-card-link" href="<?php the_permalink(); ?>"><?php esc_html_e( 'View team', 'sports-player-platform' ); ?> &rarr;</a></div>
			</article>
		<?php endwhile; ?>
		</div>
		<?php if ( ! $wp_query->post_count ) : ?><p class="spp-team-empty"><?php esc_html_e( 'No teams match this sport yet.', 'sports-player-platform' ); ?></p><?php endif; ?>
		<?php if ( $wp_query->max_num_pages > 1 ) : ?><nav class="spp-team-pagination" aria-label="<?php esc_attr_e( 'Team pages', 'sports-player-platform' ); ?>"><?php echo wp_kses_post( paginate_links( array( 'total' => $wp_query->max_num_pages, 'current' => max( 1, get_query_var( 'paged' ) ), 'add_args' => $selected_sport ? array( 'spp_team_sport' => $selected_sport ) : array() ) ) ); ?></nav><?php endif; ?>
	</div>
</main>
<?php if ( function_exists( 'amelia_render_home_block' ) ) { echo amelia_render_home_block( 'game-cta' ); } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
<?php if ( $amelia_shell ) { block_footer_area(); echo '</div></div>'; wp_footer(); echo '</body></html>'; } else { get_footer(); } ?>
