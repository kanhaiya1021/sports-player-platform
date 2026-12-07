<?php
/**
 * Branded informational pages.
 *
 * @package Sports_Player_Platform
 */

defined( 'ABSPATH' ) || exit;

$post_slug = get_post_field( 'post_name', get_queried_object_id() );
$pages = array(
	'blog' => array(
		'eyebrow' => __( 'FAAST Journal', 'sports-player-platform' ),
		'title'   => __( 'Stories, training & community', 'sports-player-platform' ),
		'intro'   => __( 'Ideas and updates from around FAAST—built to help athletes, coaches, families, and teams stay informed and move forward.', 'sports-player-platform' ),
	),
	'disclaimer' => array(
		'eyebrow' => __( 'Website information', 'sports-player-platform' ),
		'title'   => __( 'Disclaimer', 'sports-player-platform' ),
		'intro'   => __( 'This sample disclaimer explains how information on the FAAST platform should be understood and used.', 'sports-player-platform' ),
	),
	'privacy-policy' => array(
		'eyebrow' => __( 'Your information', 'sports-player-platform' ),
		'title'   => __( 'Privacy Policy', 'sports-player-platform' ),
		'intro'   => __( 'FAAST is committed to handling personal information responsibly and transparently. This draft policy outlines the way information may be collected and used.', 'sports-player-platform' ),
	),
	'terms-conditions' => array(
		'eyebrow' => __( 'Using FAAST', 'sports-player-platform' ),
		'title'   => __( 'Terms & Conditions', 'sports-player-platform' ),
		'intro'   => __( 'These draft terms describe the basic expectations for visitors, members, athletes, coaches, and organizations using the FAAST platform.', 'sports-player-platform' ),
	),
);
$page_config = $pages[ $post_slug ] ?? $pages['disclaimer'];
if ( 'blog' === $post_slug && function_exists( 'get_field' ) ) {
	$blog_fields = (array) get_field( 'amelia_blog_blog', get_queried_object_id() );
	if ( '' !== trim( (string) ( $blog_fields['eyebrow'] ?? '' ) ) ) {
		$page_config['eyebrow'] = (string) $blog_fields['eyebrow'];
	}
	if ( '' !== trim( (string) ( $blog_fields['title'] ?? '' ) ) ) {
		$page_config['title'] = (string) $blog_fields['title'];
	}
	if ( '' !== trim( (string) ( $blog_fields['intro'] ?? '' ) ) ) {
		$page_config['intro'] = (string) $blog_fields['intro'];
	}
}
$hero_image = 0;
$blog_images = array();
if ( function_exists( 'amelia_home_fields' ) ) {
	$hero_data = (array) amelia_home_fields( 'hero' );
	$hero_image = absint( $hero_data['image'] ?? 0 );
	$program_data = (array) amelia_home_fields( 'programs' );
	foreach ( (array) ( $program_data['cards'] ?? array() ) as $card ) {
		if ( ! empty( $card['image'] ) ) {
			$blog_images[] = absint( $card['image'] );
		}
	}
}
$blog_query = null;
if ( 'blog' === $post_slug ) {
	$blog_query = new WP_Query(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => 8,
			'paged'                  => max( 1, absint( get_query_var( 'paged' ) ) ),
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'has_password'           => false,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
		)
	);
}

$legal_sections = array(
	'disclaimer' => array(
		__( 'General information', 'sports-player-platform' ) => __( 'Content on this website is provided for general sports, event, and community information. FAAST makes reasonable efforts to keep information current, but details may change without notice.', 'sports-player-platform' ),
		__( 'No professional advice', 'sports-player-platform' ) => __( 'Training, recruiting, health, performance, and membership information is not a substitute for advice from qualified medical, legal, financial, or coaching professionals.', 'sports-player-platform' ),
		__( 'Events and opportunities', 'sports-player-platform' ) => __( 'Tournament entries, rankings, recruiting exposure, and event participation do not guarantee specific outcomes, selections, scholarships, or professional opportunities.', 'sports-player-platform' ),
		__( 'Third-party content', 'sports-player-platform' ) => __( 'Links and services provided by third parties are outside FAAST control. Users should review the relevant provider’s own terms before relying on an external service.', 'sports-player-platform' ),
	),
	'privacy-policy' => array(
		__( 'Information we may collect', 'sports-player-platform' ) => __( 'Depending on how you use FAAST, information may include your name, contact details, account credentials, athlete profile data, team information, messages, membership activity, and basic site analytics.', 'sports-player-platform' ),
		__( 'How information is used', 'sports-player-platform' ) => __( 'Information supports account access, profile presentation, recruiting communication, event participation, membership services, customer support, platform security, and service improvements.', 'sports-player-platform' ),
		__( 'Sharing and visibility', 'sports-player-platform' ) => __( 'Some athlete profile information may be visible according to account permissions and platform settings. Information may be shared with service providers when needed to operate the platform.', 'sports-player-platform' ),
		__( 'Your choices', 'sports-player-platform' ) => __( 'You may request access, correction, or deletion of eligible personal information by contacting FAAST. You can also manage profile details and communication preferences from your account.', 'sports-player-platform' ),
	),
	'terms-conditions' => array(
		__( 'Acceptance of these terms', 'sports-player-platform' ) => __( 'By accessing or using FAAST, you agree to follow these terms and all rules presented for a specific event, membership, or account type.', 'sports-player-platform' ),
		__( 'Accounts and profiles', 'sports-player-platform' ) => __( 'You are responsible for providing accurate information, keeping account credentials secure, and ensuring that profile content is lawful and suitable for its intended audience.', 'sports-player-platform' ),
		__( 'Community conduct', 'sports-player-platform' ) => __( 'Users must not harass others, submit misleading information, misuse platform data, interfere with services, or upload harmful, unlawful, or unauthorized content.', 'sports-player-platform' ),
		__( 'Changes and availability', 'sports-player-platform' ) => __( 'FAAST may update features, pricing, content, events, or these terms. Service availability may occasionally be interrupted for maintenance, security, or technical reasons.', 'sports-player-platform' ),
	),
);

$legal_slug_map = array(
	'disclaimer'       => 'disclaimer',
	'privacy-policy'   => 'privacy_policy',
	'terms-conditions' => 'terms_conditions',
);
$legal_content = array(
	'title'    => $page_config['title'],
	'intro'    => $page_config['intro'],
	'sections' => array(),
);
if ( isset( $legal_slug_map[ $post_slug ] ) && function_exists( 'get_field' ) ) {
	$field_name   = 'amelia_legal_' . $legal_slug_map[ $post_slug ] . '_legal';
	$legal_fields = (array) get_field( $field_name, get_queried_object_id() );
	if ( '' !== trim( (string) ( $legal_fields['title'] ?? '' ) ) ) {
		$legal_content['title'] = (string) $legal_fields['title'];
	}
	if ( '' !== trim( (string) ( $legal_fields['intro'] ?? '' ) ) ) {
		$legal_content['intro'] = (string) $legal_fields['intro'];
	}
	foreach ( (array) ( $legal_fields['sections'] ?? array() ) as $section ) {
		$heading = trim( (string) ( $section['heading'] ?? '' ) );
		$body    = trim( (string) ( $section['body'] ?? '' ) );
		if ( '' === $heading && '' === $body ) {
			continue;
		}
		$legal_content['sections'][] = array(
			'heading' => $heading,
			'body'    => $body,
		);
	}
}
if ( empty( $legal_content['sections'] ) ) {
	foreach ( $legal_sections[ $post_slug ] ?? array() as $heading => $body ) {
		$legal_content['sections'][] = array(
			'heading' => (string) $heading,
			'body'    => '<p>' . esc_html( $body ) . '</p>',
		);
	}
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
<div class="wp-site-blocks"><div class="amelia-site spp-info-site">
	<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></header>
<?php endif; ?>
<main class="spp-info-page">
	<section class="spp-info-hero">
		<div class="spp-info-hero-media" aria-hidden="true">
			<?php if ( $hero_image ) { amelia_image( $hero_image, 'spp-info-hero-image', '100vw', true ); } ?>
		</div>
		<div class="spp-info-container spp-info-hero-grid">
			<div>
				<p class="spp-info-eyebrow"><?php echo esc_html( $page_config['eyebrow'] ); ?></p>
				<h1><?php echo esc_html( $legal_content['title'] ); ?></h1>
				<p class="spp-info-intro"><?php echo esc_html( $legal_content['intro'] ); ?></p>
			</div>
		</div>
	</section>

	<?php if ( 'blog' === $post_slug ) : ?>
		<section class="spp-info-blog">
			<div class="spp-info-container">
				<div class="spp-info-blog-heading">
					<div>
						<p class="spp-info-eyebrow"><?php esc_html_e( 'Latest from FAAST', 'sports-player-platform' ); ?></p>
						<h2><?php esc_html_e( 'Ideas for your next level', 'sports-player-platform' ); ?></h2>
					</div>
					<span>
						<?php
						$count_label = sprintf(
							_n( '%s article', '%s articles', $blog_query->found_posts, 'sports-player-platform' ),
							number_format_i18n( $blog_query->found_posts )
						);
						echo esc_html( $count_label );
						?>
					</span>
				</div>
				<?php if ( $blog_query->have_posts() ) : ?>
					<div class="spp-info-blog-grid">
						<?php while ( $blog_query->have_posts() ) : ?>
							<?php $blog_query->the_post(); ?>
							<article class="spp-info-article">
								<a class="spp-info-article-media" href="<?php the_permalink(); ?>" aria-label="<?php the_title_attribute(); ?>">
									<?php
									if ( has_post_thumbnail() ) {
										the_post_thumbnail( 'large', array( 'class' => 'spp-info-article-image', 'loading' => 'lazy', 'alt' => '' ) );
									} elseif ( $hero_image ) {
										amelia_image( $hero_image, 'spp-info-article-image', '(max-width: 900px) 92vw, 380px' );
									}
									?>
								</a>
								<div class="spp-info-article-body">
									<?php $categories = get_the_category(); ?>
									<span><?php echo esc_html( ! empty( $categories[0] ) ? $categories[0]->name : get_the_date() ); ?></span>
									<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
									<p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 26 ) ); ?></p>
									<a href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read article', 'sports-player-platform' ); ?> &rarr;</a>
								</div>
							</article>
						<?php endwhile; ?>
						<?php wp_reset_postdata(); ?>
					</div>
					<?php if ( $blog_query->max_num_pages > 1 ) : ?>
						<nav class="spp-info-pagination" aria-label="<?php esc_attr_e( 'Blog pages', 'sports-player-platform' ); ?>">
							<?php
							echo wp_kses_post(
								paginate_links(
									array(
										'base'      => add_query_arg( 'paged', '%#%', get_permalink( get_queried_object_id() ) ),
										'format'    => '%#%',
										'current'   => max( 1, absint( get_query_var( 'paged' ) ) ),
										'total'     => $blog_query->max_num_pages,
										'prev_text' => '&larr;',
										'next_text' => '&rarr;',
									)
								)
							);
							?>
						</nav>
					<?php endif; ?>
				<?php else : ?>
					<p class="spp-info-empty"><?php esc_html_e( 'New FAAST stories are coming soon.', 'sports-player-platform' ); ?></p>
				<?php endif; ?>
			</div>
		</section>
	<?php else : ?>
		<section class="spp-info-content">
			<div class="spp-info-container spp-info-content-grid">
				<aside class="spp-info-note">
					<p class="spp-info-eyebrow"><?php esc_html_e( 'Demo content', 'sports-player-platform' ); ?></p>
					<h2><?php esc_html_e( 'A starting point for FAAST', 'sports-player-platform' ); ?></h2>
					<p><?php esc_html_e( 'This is sample website copy. Review and replace it with finalized business and legal language before public launch.', 'sports-player-platform' ); ?></p>
					<p class="spp-info-updated"><?php esc_html_e( 'Last updated: December 2026', 'sports-player-platform' ); ?></p>
				</aside>
				<div class="spp-info-document">
					<?php foreach ( $legal_content['sections'] as $section ) : ?>
						<section>
							<?php if ( '' !== trim( (string) ( $section['heading'] ?? '' ) ) ) : ?>
								<h2><?php echo esc_html( $section['heading'] ); ?></h2>
							<?php endif; ?>
							<?php echo wp_kses_post( (string) ( $section['body'] ?? '' ) ); ?>
						</section>
					<?php endforeach; ?>
					<section>
						<h2><?php esc_html_e( 'Questions?', 'sports-player-platform' ); ?></h2>
						<p><?php esc_html_e( 'If you have a question about these details, please contact FAAST through our contact page.', 'sports-player-platform' ); ?></p>
						<a class="amelia-button amelia-button--red" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact Us', 'sports-player-platform' ); ?></a>
					</section>
				</div>
			</div>
		</section>
	<?php endif; ?>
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
