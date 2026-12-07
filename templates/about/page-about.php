<?php
/**
 * About page using the shared inner-page layout.
 *
 * @package Sports_Player_Platform
 */

defined( 'ABSPATH' ) || exit;

$amelia_shell = function_exists( 'amelia_render_home_block' ) && wp_is_block_theme();
$hero_data    = function_exists( 'amelia_home_fields' ) ? (array) amelia_home_fields( 'hero' ) : array();
$about_page   = get_page_by_path( 'about' );
$about_id     = $about_page instanceof WP_Post ? (int) $about_page->ID : 0;

$about_hero   = $about_id && function_exists( 'get_field' ) ? (array) get_field( 'amelia_about_hero', $about_id ) : array();
$about_values = $about_id && function_exists( 'get_field' ) ? (array) get_field( 'amelia_about_values', $about_id ) : array();
$about_story  = $about_id && function_exists( 'get_field' ) ? (array) get_field( 'amelia_about_story', $about_id ) : array();
$about_cta    = $about_id && function_exists( 'get_field' ) ? (array) get_field( 'amelia_about_cta', $about_id ) : array();

$about_text = static function ( $source, $key, $default ) {
	$value = $source[ $key ] ?? '';
	return '' !== trim( (string) $value ) ? (string) $value : (string) $default;
};
$about_link = static function ( $source, $key, $default ) {
	$raw   = isset( $source[ $key ] ) && is_array( $source[ $key ] ) ? $source[ $key ] : array();
	$title = '' !== trim( (string) ( $raw['title'] ?? '' ) ) ? (string) $raw['title'] : (string) ( $default['title'] ?? '' );
	$url   = '' !== trim( (string) ( $raw['url'] ?? '' ) ) ? (string) $raw['url'] : (string) ( $default['url'] ?? '' );
	return array(
		'title'  => $title,
		'url'    => $url,
		'target' => ! empty( $raw['target'] ) ? '_blank' : '',
	);
};

$hero_defaults = array(
	'eyebrow'       => __( 'More than a sports platform', 'sports-player-platform' ),
	'heading'       => __( 'Built for the next level', 'sports-player-platform' ),
	'body'          => __( 'FAAST brings athletes, coaches, teams, families, and event organizers into one connected sports community—making progress easier to see and opportunities easier to reach.', 'sports-player-platform' ),
	'image'         => (int) ( $hero_data['image'] ?? 0 ),
	'media_title'   => __( 'One community', 'sports-player-platform' ),
	'media_text'    => __( 'Athletes. Coaches. Teams. Opportunity.', 'sports-player-platform' ),
	'primary_cta'   => array(
		'url'   => (string) get_post_type_archive_link( 'player' ),
		'title' => __( 'Explore Players', 'sports-player-platform' ),
	),
	'secondary_cta' => array(
		'url'   => home_url( '/contact/' ),
		'title' => __( 'Connect With Us', 'sports-player-platform' ),
	),
);
$hero_content = array(
	'eyebrow'       => $about_text( $about_hero, 'eyebrow', $hero_defaults['eyebrow'] ),
	'heading'       => $about_text( $about_hero, 'heading', $hero_defaults['heading'] ),
	'body'          => $about_text( $about_hero, 'body', $hero_defaults['body'] ),
	'image'         => ! empty( $about_hero['image'] ) ? (int) $about_hero['image'] : (int) $hero_defaults['image'],
	'media_title'   => $about_text( $about_hero, 'media_title', $hero_defaults['media_title'] ),
	'media_text'    => $about_text( $about_hero, 'media_text', $hero_defaults['media_text'] ),
	'primary_cta'   => $about_link( $about_hero, 'primary_cta', $hero_defaults['primary_cta'] ),
	'secondary_cta' => $about_link( $about_hero, 'secondary_cta', $hero_defaults['secondary_cta'] ),
);

$values_defaults = array(
	'eyebrow' => __( 'Why FAAST exists', 'sports-player-platform' ),
	'heading' => __( 'Every athlete deserves a clear path forward', 'sports-player-platform' ),
	'body'    => __( 'We combine trusted player profiles, meaningful recruiting connections, competitive events, and practical support in a platform designed around real progress.', 'sports-player-platform' ),
	'cards'   => array(
		array(
			'number'  => '01',
			'heading' => __( 'Showcase talent', 'sports-player-platform' ),
			'body'    => __( 'Help athletes tell a complete story through profiles, stats, media, achievements, and verified team information.', 'sports-player-platform' ),
		),
		array(
			'number'  => '02',
			'heading' => __( 'Create connections', 'sports-player-platform' ),
			'body'    => __( 'Give players, parents, and coaches a focused place to discover talent and build the right recruiting relationships.', 'sports-player-platform' ),
		),
		array(
			'number'  => '03',
			'heading' => __( 'Compete and grow', 'sports-player-platform' ),
			'body'    => __( 'Connect development with live opportunities through tournaments, rankings, teams, and performance-driven exposure.', 'sports-player-platform' ),
		),
	),
);
$values_cards = $values_defaults['cards'];
foreach ( (array) ( $about_values['cards'] ?? array() ) as $index => $saved_card ) {
	$base = $values_cards[ $index ] ?? array( 'number' => '', 'heading' => '', 'body' => '' );
	$values_cards[ $index ] = array(
		'number'  => $about_text( (array) $saved_card, 'number', $base['number'] ),
		'heading' => $about_text( (array) $saved_card, 'heading', $base['heading'] ),
		'body'    => $about_text( (array) $saved_card, 'body', $base['body'] ),
	);
}
$values_content = array(
	'eyebrow' => $about_text( $about_values, 'eyebrow', $values_defaults['eyebrow'] ),
	'heading' => $about_text( $about_values, 'heading', $values_defaults['heading'] ),
	'body'    => $about_text( $about_values, 'body', $values_defaults['body'] ),
	'cards'   => $values_cards,
);

$story_defaults = array(
	'eyebrow'    => __( 'The FAAST approach', 'sports-player-platform' ),
	'heading'    => __( 'A platform that grows with the athlete', 'sports-player-platform' ),
	'paragraphs' => array(
		array( 'text' => __( 'Talent does not follow one path. FAAST supports the complete journey—from building a first player profile to competing, being evaluated, and connecting with the next opportunity.', 'sports-player-platform' ) ),
		array( 'text' => __( 'Our goal is simple: make sports information more useful, connections more meaningful, and every athlete’s next step easier to understand.', 'sports-player-platform' ) ),
	),
	'checks'     => array(
		array( 'text' => __( 'Player-first profiles with useful performance context', 'sports-player-platform' ) ),
		array( 'text' => __( 'Connected coach, team, ranking, and tournament experiences', 'sports-player-platform' ) ),
		array( 'text' => __( 'Opportunities designed for developing and established athletes', 'sports-player-platform' ) ),
	),
);
$story_paragraphs = $story_defaults['paragraphs'];
foreach ( (array) ( $about_story['paragraphs'] ?? array() ) as $index => $saved_paragraph ) {
	$base = $story_paragraphs[ $index ] ?? array( 'text' => '' );
	$story_paragraphs[ $index ] = array(
		'text' => $about_text( (array) $saved_paragraph, 'text', $base['text'] ),
	);
}
$story_checks = $story_defaults['checks'];
foreach ( (array) ( $about_story['checks'] ?? array() ) as $index => $saved_check ) {
	$base = $story_checks[ $index ] ?? array( 'text' => '' );
	$story_checks[ $index ] = array(
		'text' => $about_text( (array) $saved_check, 'text', $base['text'] ),
	);
}
$story_content = array(
	'eyebrow'    => $about_text( $about_story, 'eyebrow', $story_defaults['eyebrow'] ),
	'heading'    => $about_text( $about_story, 'heading', $story_defaults['heading'] ),
	'paragraphs' => $story_paragraphs,
	'checks'     => $story_checks,
);

$cta_defaults = array(
	'eyebrow' => __( 'Ready for your next step?', 'sports-player-platform' ),
	'heading' => __( 'Let’s build the future of your game', 'sports-player-platform' ),
	'cta_label' => __( 'Join FAAST', 'sports-player-platform' ),
	'cta_url'   => home_url( '/register/' ),
);
$cta_content = array(
	'eyebrow'   => $about_text( $about_cta, 'eyebrow', $cta_defaults['eyebrow'] ),
	'heading'   => $about_text( $about_cta, 'heading', $cta_defaults['heading'] ),
	'cta_label' => $about_text( $about_cta, 'cta_label', $cta_defaults['cta_label'] ),
	'cta_url'   => $about_text( $about_cta, 'cta_url', $cta_defaults['cta_url'] ),
);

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
<div class="wp-site-blocks"><div class="amelia-site spp-about-site">
	<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></header>
<?php endif; ?>
<main class="spp-about-page">
	<section class="spp-about-hero" aria-labelledby="spp-about-title">
		<div class="spp-about-orbit" aria-hidden="true"></div>
		<div class="spp-about-container spp-about-hero-grid">
			<div class="spp-about-hero-copy">
				<p class="spp-about-eyebrow"><?php echo esc_html( $hero_content['eyebrow'] ); ?></p>
				<h1 id="spp-about-title"><?php echo esc_html( $hero_content['heading'] ); ?></h1>
				<p class="spp-about-lead"><?php echo esc_html( $hero_content['body'] ); ?></p>
				<div class="spp-about-hero-actions">
					<a class="amelia-button amelia-button--red" href="<?php echo esc_url( $hero_content['primary_cta']['url'] ); ?>"><?php echo esc_html( $hero_content['primary_cta']['title'] ); ?></a>
					<a class="amelia-button" href="<?php echo esc_url( $hero_content['secondary_cta']['url'] ); ?>"><?php echo esc_html( $hero_content['secondary_cta']['title'] ); ?></a>
				</div>
			</div>
			<div class="spp-about-hero-media">
				<?php if ( ! empty( $hero_content['image'] ) ) : ?>
					<?php amelia_image( $hero_content['image'], 'spp-about-hero-image', '(max-width: 800px) 92vw, 520px' ); ?>
				<?php endif; ?>
				<div class="spp-about-media-card">
					<strong><?php echo esc_html( $hero_content['media_title'] ); ?></strong>
					<span><?php echo esc_html( $hero_content['media_text'] ); ?></span>
				</div>
			</div>
		</div>
	</section>

	<section class="spp-about-values">
		<div class="spp-about-container">
			<header class="spp-about-section-heading">
				<p class="spp-about-eyebrow"><?php echo esc_html( $values_content['eyebrow'] ); ?></p>
				<h2><?php echo esc_html( $values_content['heading'] ); ?></h2>
				<p><?php echo esc_html( $values_content['body'] ); ?></p>
			</header>
			<div class="spp-about-card-grid">
				<?php foreach ( (array) $values_content['cards'] as $card ) : ?>
					<article class="spp-about-card">
						<span class="spp-about-card-number"><?php echo esc_html( $card['number'] ?? '' ); ?></span>
						<h3><?php echo esc_html( $card['heading'] ?? '' ); ?></h3>
						<p><?php echo esc_html( $card['body'] ?? '' ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="spp-about-story">
		<div class="spp-about-container spp-about-story-grid">
			<div>
				<p class="spp-about-eyebrow"><?php echo esc_html( $story_content['eyebrow'] ); ?></p>
				<h2><?php echo esc_html( $story_content['heading'] ); ?></h2>
			</div>
			<div class="spp-about-story-copy">
				<?php foreach ( (array) $story_content['paragraphs'] as $paragraph ) : ?>
					<p><?php echo esc_html( $paragraph['text'] ?? '' ); ?></p>
				<?php endforeach; ?>
				<ul class="spp-about-checks">
					<?php foreach ( (array) $story_content['checks'] as $check ) : ?>
						<li><?php echo esc_html( $check['text'] ?? '' ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</section>

	<section class="spp-about-cta">
		<div class="spp-about-container spp-about-cta-inner">
			<div>
				<p class="spp-about-eyebrow"><?php echo esc_html( $cta_content['eyebrow'] ); ?></p>
				<h2><?php echo esc_html( $cta_content['heading'] ); ?></h2>
			</div>
			<a class="amelia-button" href="<?php echo esc_url( $cta_content['cta_url'] ); ?>"><?php echo esc_html( $cta_content['cta_label'] ); ?></a>
		</div>
	</section>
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
