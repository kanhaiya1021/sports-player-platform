<?php
/** Contact page using the shared inner-page layout. */
defined( 'ABSPATH' ) || exit;
$amelia_shell = function_exists( 'amelia_render_home_block' ) && wp_is_block_theme();
$footer_data  = function_exists( 'amelia_home_fields' ) ? (array) amelia_home_fields( 'footer' ) : array();
$contact_page = get_page_by_path( 'contact' );
$contact_id   = $contact_page instanceof WP_Post ? (int) $contact_page->ID : 0;
$contact_scf  = $contact_id && function_exists( 'get_field' ) ? (array) get_field( 'amelia_contact_contact', $contact_id ) : array();

$contact_text = static function ( $source, $key, $default ) {
	$value = $source[ $key ] ?? '';
	return '' !== trim( (string) $value ) ? (string) $value : (string) $default;
};

$contact_defaults = array(
	'eyebrow'        => __( 'We are here to help', 'sports-player-platform' ),
	'title'          => __( 'Get in touch', 'sports-player-platform' ),
	'intro'          => __( 'Questions about player profiles, coaching, tournaments, rankings, or memberships? Tell us what you need and the FAAST team will help you take the next step.', 'sports-player-platform' ),
	'support_kicker' => __( 'FAAST support', 'sports-player-platform' ),
	'support_heading'=> __( 'Let’s start a conversation', 'sports-player-platform' ),
	'support_intro'  => __( 'Send a detailed message so we can connect you with the right person and get back to you as quickly as possible.', 'sports-player-platform' ),
	'topics'         => array(
		array( 'number' => '01', 'text' => __( 'Player and membership support', 'sports-player-platform' ) ),
		array( 'number' => '02', 'text' => __( 'Coaching and recruiting enquiries', 'sports-player-platform' ) ),
		array( 'number' => '03', 'text' => __( 'Tournaments and partnerships', 'sports-player-platform' ) ),
	),
	'form_eyebrow'   => __( 'Send a message', 'sports-player-platform' ),
	'form_heading'   => __( 'How can we help?', 'sports-player-platform' ),
);

$topics = $contact_defaults['topics'];
foreach ( (array) ( $contact_scf['topics'] ?? array() ) as $index => $saved_topic ) {
	$base = $topics[ $index ] ?? array( 'number' => '', 'text' => '' );
	$topics[ $index ] = array(
		'number' => $contact_text( (array) $saved_topic, 'number', $base['number'] ),
		'text'   => $contact_text( (array) $saved_topic, 'text', $base['text'] ),
	);
}

$contact_content = array(
	'eyebrow'        => $contact_text( $contact_scf, 'eyebrow', $contact_defaults['eyebrow'] ),
	'title'          => $contact_text( $contact_scf, 'title', $contact_defaults['title'] ),
	'intro'          => $contact_text( $contact_scf, 'intro', $contact_defaults['intro'] ),
	'support_kicker' => $contact_text( $contact_scf, 'support_kicker', $contact_defaults['support_kicker'] ),
	'support_heading'=> $contact_text( $contact_scf, 'support_heading', $contact_defaults['support_heading'] ),
	'support_intro'  => $contact_text( $contact_scf, 'support_intro', $contact_defaults['support_intro'] ),
	'topics'         => $topics,
	'form_eyebrow'   => $contact_text( $contact_scf, 'form_eyebrow', $contact_defaults['form_eyebrow'] ),
	'form_heading'   => $contact_text( $contact_scf, 'form_heading', $contact_defaults['form_heading'] ),
);
$contacts     = array_values( array_filter(
	(array) ( $footer_data['contacts'] ?? array() ),
	static function ( $contact ) {
		return ! empty( $contact['label'] ) || ! empty( $contact['link']['title'] );
	}
) );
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
<div class="wp-site-blocks"><div class="amelia-site spp-contact-site">
	<header class="amelia-header-part wp-block-template-part"><?php echo amelia_render_home_block( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></header>
<?php endif; ?>
<main class="spp-contact-page">
	<div class="spp-contact-glow" aria-hidden="true"></div>
	<div class="spp-contact-container">
		<header class="spp-contact-intro">
			<p class="spp-contact-eyebrow"><?php echo esc_html( $contact_content['eyebrow'] ); ?></p>
			<h1><?php echo esc_html( $contact_content['title'] ); ?></h1>
			<p><?php echo esc_html( $contact_content['intro'] ); ?></p>
		</header>
		<div class="spp-contact-layout">
			<aside class="spp-contact-aside" aria-labelledby="spp-contact-help-title">
				<p class="spp-contact-kicker"><?php echo esc_html( $contact_content['support_kicker'] ); ?></p>
				<h2 id="spp-contact-help-title"><?php echo esc_html( $contact_content['support_heading'] ); ?></h2>
				<p><?php echo esc_html( $contact_content['support_intro'] ); ?></p>
				<ul class="spp-contact-topics">
					<?php foreach ( (array) $contact_content['topics'] as $topic ) : ?>
						<li><span aria-hidden="true"><?php echo esc_html( $topic['number'] ?? '' ); ?></span><?php echo esc_html( $topic['text'] ?? '' ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $contacts ) : ?>
					<div class="spp-contact-details">
						<h3><?php echo esc_html( $footer_data['contact_title'] ?? __( 'Contact details', 'sports-player-platform' ) ); ?></h3>
						<ul>
							<?php foreach ( $contacts as $contact ) : ?>
								<li>
									<span class="spp-contact-detail-icon"><?php if ( function_exists( 'amelia_row_icon' ) ) { amelia_row_icon( $contact ); } ?></span>
									<?php
									if ( function_exists( 'amelia_link' ) ) {
										amelia_link( $contact['link'] ?? null, '', $contact['label'] ?? '' );
									} else {
										echo esc_html( $contact['label'] ?? ( $contact['link']['title'] ?? '' ) );
									}
									?>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</aside>
			<section class="spp-contact-content" aria-labelledby="spp-contact-form-title">
				<div class="spp-contact-form-heading">
					<p><?php echo esc_html( $contact_content['form_eyebrow'] ); ?></p>
					<h2 id="spp-contact-form-title"><?php echo esc_html( $contact_content['form_heading'] ); ?></h2>
				</div>
				<?php while ( have_posts() ) : the_post(); ?>
					<?php the_content(); ?>
				<?php endwhile; ?>
			</section>
		</div>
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
