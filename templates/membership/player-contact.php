<?php
/**
 * Show only the administrator-provided recruiting contact to eligible members.
 *
 * @package Sports_Player_Platform
 *
 * @var int $player_id Player post ID.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( 'publish' !== get_post_status( $player_id ) || ! spp_can_view_player( $player_id ) ) {
	return;
}

$spp_contact_allowed = current_user_can( 'view_contact_info' ) && ! SPP_Auth_Verification::is_pending( get_current_user_id() );
$spp_compact_profile = $spp_compact_profile ?? false;
$spp_contact         = $spp_contact_allowed ? SPP_Player_Profile::get( $player_id, 'recruiting_contact' ) : array();
$spp_labels          = array(
	'name'  => __( 'Contact name', 'sports-player-platform' ),
	'email' => __( 'Email', 'sports-player-platform' ),
	'phone' => __( 'Phone', 'sports-player-platform' ),
);
?>
<div class="spp-box spp-contact-box">
	<?php if ( $spp_compact_profile ) : ?>
		<h2><?php esc_html_e( 'Recruiting contact', 'sports-player-platform' ); ?></h2>
	<?php else : ?>
		<h3><?php esc_html_e( 'Recruiting contact', 'sports-player-platform' ); ?></h3>
	<?php endif; ?>
	<?php if ( ! $spp_contact_allowed ) : ?>
		<p><?php esc_html_e( 'Recruiting contacts are available to paid Coach and Parent accounts.', 'sports-player-platform' ); ?></p>
		<?php if ( ! $spp_compact_profile ) : ?>
			<a href="<?php echo esc_url( spp_page_url( 'pricing' ) ); ?>"><?php esc_html_e( 'View plans', 'sports-player-platform' ); ?></a>
		<?php endif; ?>
	<?php elseif ( ! is_array( $spp_contact ) || ( empty( $spp_contact['email'] ) && empty( $spp_contact['phone'] ) ) ) : ?>
		<p><?php esc_html_e( 'This profile has no recruiting contact listed.', 'sports-player-platform' ); ?></p>
	<?php else : ?>
		<dl>
			<?php foreach ( $spp_labels as $spp_key => $spp_label ) : ?>
				<?php if ( ! empty( $spp_contact[ $spp_key ] ) && is_string( $spp_contact[ $spp_key ] ) ) : ?>
					<dt><?php echo esc_html( $spp_label ); ?></dt>
					<dd><?php echo esc_html( $spp_contact[ $spp_key ] ); ?></dd>
				<?php endif; ?>
			<?php endforeach; ?>
		</dl>
	<?php endif; ?>
</div>
