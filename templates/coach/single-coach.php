<?php
/** Dynamic public Coach Profile detail page. */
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
<div class="wp-site-blocks"><div class="amelia-site spp-coach-single-site">
	<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></header>
<?php endif; ?>

<main class="spp-coach-single">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php
		$id = get_the_ID();
		$sport = trim( (string) get_post_meta( $id, '_spp_coach_sport', true ) );
		if ( '' === $sport ) {
			$sport = trim( (string) get_post_meta( $id, 'sport', true ) );
		}
		$experience = trim( (string) get_post_meta( $id, '_spp_coach_experience', true ) );
		$location = trim( (string) get_post_meta( $id, '_spp_coach_location', true ) );
		$certifications = preg_split( '/\R/', (string) get_post_meta( $id, '_spp_coach_certifications', true ), -1, PREG_SPLIT_NO_EMPTY );
		$email = sanitize_email( (string) get_post_meta( $id, '_spp_coach_contact_email', true ) );
		$phone = trim( (string) get_post_meta( $id, '_spp_coach_contact_phone', true ) );
		$role = trim( (string) get_post_meta( $id, '_spp_coach_role', true ) );
		$role = $role ?: ( has_excerpt() ? trim( wp_strip_all_tags( get_the_excerpt() ) ) : '' );
		$organization = trim( (string) get_post_meta( $id, '_spp_coach_organization', true ) );
		$level = trim( (string) get_post_meta( $id, '_spp_coach_level', true ) );
		$specialties = preg_split( '/\R/', (string) get_post_meta( $id, '_spp_coach_specialties', true ), -1, PREG_SPLIT_NO_EMPTY );
		$philosophy = trim( (string) get_post_meta( $id, '_spp_coach_philosophy', true ) );
		$playing_background = trim( (string) get_post_meta( $id, '_spp_coach_playing_background', true ) );
		$education = trim( (string) get_post_meta( $id, '_spp_coach_education', true ) );
		$career_history = preg_split( '/\R/', (string) get_post_meta( $id, '_spp_coach_career_history', true ), -1, PREG_SPLIT_NO_EMPTY );
		$website = esc_url( (string) get_post_meta( $id, '_spp_coach_website', true ) );
		$age_groups = trim( (string) get_post_meta( $id, '_spp_coach_age_groups', true ) );
		$languages = trim( (string) get_post_meta( $id, '_spp_coach_languages', true ) );
		$availability = trim( (string) get_post_meta( $id, '_spp_coach_availability', true ) );
		$awards = preg_split( '/\R/', (string) get_post_meta( $id, '_spp_coach_awards', true ), -1, PREG_SPLIT_NO_EMPTY );
		$video_url = esc_url( (string) get_post_meta( $id, '_spp_coach_video_url', true ) );
		$booking_url = esc_url( (string) get_post_meta( $id, '_spp_coach_booking_url', true ) );
		$contact_target = $booking_url ?: ( $email ? 'mailto:' . $email : ( $phone ? 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) : '' ) );
		$coach_user_id = (int) get_post_meta( $id, '_spp_linked_coach_account', true ) ?: (int) get_post_field( 'post_author', $id );
		$social = array_filter( array_map(
			'esc_url',
			preg_split( '/\R/', (string) get_post_meta( $id, '_spp_coach_social', true ), -1, PREG_SPLIT_NO_EMPTY ) ?: array()
		) );
		?>
		<section class="spp-coach-hero">
			<div class="spp-coach-single-container spp-coach-hero-grid">
				<div class="spp-coach-portrait">
					<?php if ( has_post_thumbnail() ) : ?>
						<?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high', 'alt' => '' ) ); ?>
					<?php else : ?>
						<span aria-hidden="true"><?php echo esc_html( mb_substr( get_the_title(), 0, 1 ) ); ?></span>
					<?php endif; ?>
				</div>
				<div class="spp-coach-hero-copy">
					<a class="spp-coach-back" href="<?php echo esc_url( get_post_type_archive_link( 'spp_coach_profile' ) ); ?>">&larr; <?php esc_html_e( 'All coaches', 'sports-player-platform' ); ?></a>
					<p class="spp-coach-eyebrow"><?php echo esc_html( $sport ?: get_bloginfo( 'name' ) ); ?></p>
					<h1><?php the_title(); ?></h1>
					<?php if ( $role ) : ?><p class="spp-coach-role"><?php echo esc_html( $role ); ?></p><?php endif; ?>
					<ul class="spp-coach-facts" aria-label="<?php esc_attr_e( 'Coach overview', 'sports-player-platform' ); ?>">
						<?php if ( '' !== $experience ) : ?><li><strong><?php echo esc_html( $experience ); ?></strong><span><?php esc_html_e( 'Years experience', 'sports-player-platform' ); ?></span></li><?php endif; ?>
						<?php if ( '' !== $sport ) : ?><li><strong><?php echo esc_html( $sport ); ?></strong><span><?php esc_html_e( 'Primary sport', 'sports-player-platform' ); ?></span></li><?php endif; ?>
						<?php if ( '' !== $location ) : ?><li><strong><?php echo esc_html( $location ); ?></strong><span><?php esc_html_e( 'Location', 'sports-player-platform' ); ?></span></li><?php endif; ?>
						<?php if ( '' !== $organization ) : ?><li><strong><?php echo esc_html( $organization ); ?></strong><span><?php esc_html_e( 'Organization', 'sports-player-platform' ); ?></span></li><?php endif; ?>
						<?php if ( '' !== $level ) : ?><li><strong><?php echo esc_html( $level ); ?></strong><span><?php esc_html_e( 'Coaching level', 'sports-player-platform' ); ?></span></li><?php endif; ?>
						<?php if ( '' !== $age_groups ) : ?><li><strong><?php echo esc_html( $age_groups ); ?></strong><span><?php esc_html_e( 'Age groups', 'sports-player-platform' ); ?></span></li><?php endif; ?>
						<?php if ( '' !== $languages ) : ?><li><strong><?php echo esc_html( $languages ); ?></strong><span><?php esc_html_e( 'Languages', 'sports-player-platform' ); ?></span></li><?php endif; ?>
					</ul>
					<?php if ( $availability ) : ?>
						<p class="spp-coach-availability"><span aria-hidden="true"></span><?php echo esc_html( $availability ); ?></p>
					<?php endif; ?>
					<?php if ( $contact_target ) : ?>
						<div class="spp-coach-actions">
							<a class="amelia-button amelia-button--red" href="<?php echo esc_url( $contact_target ); ?>"<?php echo $booking_url ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
								<?php esc_html_e( $booking_url ? 'Book / Enquire' : 'Contact Coach', 'sports-player-platform' ); ?>
							</a>
						</div>
					<?php endif; ?>
					<?php if ( $coach_user_id && is_user_logged_in() && SPP_Message_Store::relationship_allowed( get_current_user_id(), $coach_user_id ) ) : ?>
						<div class="spp-coach-inline-message">
							<?php echo do_shortcode( '[spp_message_form recipient_id="' . absint( $coach_user_id ) . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted shortcode output. ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</section>

		<div class="spp-coach-single-container spp-coach-detail-grid">
			<article class="spp-coach-panel spp-coach-biography">
				<h2><?php esc_html_e( 'About the coach', 'sports-player-platform' ); ?></h2>
				<?php if ( trim( (string) get_the_content() ) ) : ?>
					<div class="spp-coach-content"><?php the_content(); ?></div>
				<?php elseif ( $role ) : ?>
					<p><?php echo esc_html( $role ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'More coaching information will be added soon.', 'sports-player-platform' ); ?></p>
				<?php endif; ?>
				<?php if ( $philosophy ) : ?>
					<section class="spp-coach-detail-section">
						<h3><?php esc_html_e( 'Coaching philosophy', 'sports-player-platform' ); ?></h3>
						<p><?php echo esc_html( $philosophy ); ?></p>
					</section>
				<?php endif; ?>
				<?php if ( $playing_background ) : ?>
					<section class="spp-coach-detail-section">
						<h3><?php esc_html_e( 'Playing background', 'sports-player-platform' ); ?></h3>
						<p><?php echo nl2br( esc_html( $playing_background ) ); ?></p>
					</section>
				<?php endif; ?>
				<?php if ( $video_url ) : ?>
					<?php $video_embed = wp_oembed_get( $video_url ); ?>
					<section class="spp-coach-detail-section spp-coach-video-section">
						<h3><?php esc_html_e( 'Meet the coach', 'sports-player-platform' ); ?></h3>
						<?php if ( $video_embed ) : ?>
							<div class="spp-coach-video"><?php echo wp_kses_post( $video_embed ); ?></div>
						<?php else : ?>
							<a class="spp-coach-video-link" href="<?php echo esc_url( $video_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Watch the video introduction', 'sports-player-platform' ); ?> &rarr;</a>
						<?php endif; ?>
					</section>
				<?php endif; ?>
			</article>

			<aside class="spp-coach-sidebar">
				<?php if ( $specialties ) : ?>
					<section class="spp-coach-panel">
						<h2><?php esc_html_e( 'Coaching specialties', 'sports-player-platform' ); ?></h2>
						<ul class="spp-coach-highlights">
							<?php foreach ( $specialties as $item ) : ?><li><?php echo esc_html( trim( $item ) ); ?></li><?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<?php if ( $career_history ) : ?>
					<section class="spp-coach-panel">
						<h2><?php esc_html_e( 'Career history', 'sports-player-platform' ); ?></h2>
						<ul class="spp-coach-highlights">
							<?php foreach ( $career_history as $item ) : ?><li><?php echo esc_html( trim( $item ) ); ?></li><?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<?php if ( $awards ) : ?>
					<section class="spp-coach-panel">
						<h2><?php esc_html_e( 'Awards & achievements', 'sports-player-platform' ); ?></h2>
						<ul class="spp-coach-highlights">
							<?php foreach ( $awards as $item ) : ?><li><?php echo esc_html( trim( $item ) ); ?></li><?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<?php if ( $education ) : ?>
					<section class="spp-coach-panel">
						<h2><?php esc_html_e( 'Education', 'sports-player-platform' ); ?></h2>
						<p class="spp-coach-sidebar-copy"><?php echo nl2br( esc_html( $education ) ); ?></p>
					</section>
				<?php endif; ?>

				<?php if ( $certifications ) : ?>
					<section class="spp-coach-panel">
						<h2><?php esc_html_e( 'Certifications & highlights', 'sports-player-platform' ); ?></h2>
						<ul class="spp-coach-highlights">
							<?php foreach ( $certifications as $item ) : ?><li><?php echo esc_html( trim( $item ) ); ?></li><?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<?php if ( $email || $phone || $website || $social ) : ?>
					<section class="spp-coach-panel spp-coach-contact">
						<h2><?php esc_html_e( 'Contact', 'sports-player-platform' ); ?></h2>
						<?php if ( $email ) : ?><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a><?php endif; ?>
						<?php if ( $phone ) : ?><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a><?php endif; ?>
						<?php if ( $website ) : ?><a href="<?php echo esc_url( $website ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( wp_parse_url( $website, PHP_URL_HOST ) ?: $website ); ?></a><?php endif; ?>
						<?php foreach ( $social as $url ) : ?>
							<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( wp_parse_url( $url, PHP_URL_HOST ) ?: $url ); ?></a>
						<?php endforeach; ?>
					</section>
				<?php endif; ?>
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
