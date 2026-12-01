<?php
/**
 * Shared account navigation.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$spp_active_tab = $view['active_tab'] ?? $active_tab ?? 'overview';
$spp_links      = array(
	'overview' => array( 'dashboard', __( 'Overview', 'sports-player-platform' ) ),
);
if ( current_user_can( 'edit_own_profile' ) ) {
	$spp_links['edit-profile'] = array( 'dashboard/edit-profile', __( 'Edit Profile', 'sports-player-platform' ) );
}
if ( current_user_can( 'view_saved_players' ) || current_user_can( 'manage_options' ) ) {
	$spp_links['shortlist'] = array( 'dashboard/shortlist', __( 'Shortlist', 'sports-player-platform' ) );
}
if ( current_user_can( 'create_recruiting_list' ) || current_user_can( 'manage_options' ) ) {
	$spp_links['recruiting'] = array( 'dashboard/recruiting', __( 'Recruiting Lists', 'sports-player-platform' ) );
}
$spp_messaging_user  = get_current_user_id();
$spp_messaging_paid  = SPP_Messaging::paid( $spp_messaging_user );
$spp_unread_messages = 0;
if ( $spp_messaging_paid ) {
	SPP_Messaging::get_instance()->enqueue_view();
	$spp_unread_messages = SPP_Message_Store::unread( $spp_messaging_user );
	$spp_notices         = SPP_Message_Notifications::snapshot( $spp_messaging_user );
}
if ( $spp_messaging_paid || array_intersect( array( 'spp_coach', 'spp_player', 'spp_parent' ), wp_get_current_user()->roles ) ) {
	$spp_links['messages'] = array( 'dashboard/messages', __( 'Messages', 'sports-player-platform' ) );
}
$spp_links['membership'] = array( 'dashboard/membership', __( 'Membership', 'sports-player-platform' ) );
$spp_logout_url          = wp_nonce_url( add_query_arg( 'spp_logout', '1', home_url( '/' ) ), 'spp_logout_nonce' );
?>
<nav class="spp-dashboard-nav" aria-label="<?php esc_attr_e( 'Dashboard navigation', 'sports-player-platform' ); ?>">
	<?php foreach ( $spp_links as $spp_tab => list( $spp_path, $spp_label ) ) : ?>
		<a href="<?php echo esc_url( spp_page_url( $spp_path ) ); ?>"
			class="spp-nav-item<?php echo $spp_active_tab === $spp_tab ? ' is-active' : ''; ?>"
			<?php if ( $spp_active_tab === $spp_tab ) : ?>
				aria-current="page"
			<?php endif; ?>>
			<?php echo esc_html( $spp_label ); ?>
			<?php if ( 'messages' === $spp_tab && $spp_messaging_paid ) : ?>
				<span class="spp-unread-pill" data-spp-unread <?php echo $spp_unread_messages ? '' : 'hidden'; ?>><?php echo esc_html( number_format_i18n( $spp_unread_messages ) ); ?></span>
			<?php endif; ?>
		</a>
	<?php endforeach; ?>
	<?php if ( $spp_messaging_paid ) : ?>
		<?php require SPP_PLUGIN_DIR . 'templates/dashboard/message-notifications.php'; ?>
	<?php endif; ?>
	<a href="<?php echo esc_url( $spp_logout_url ); ?>" class="spp-nav-item spp-nav-logout">
		<?php esc_html_e( 'Log Out', 'sports-player-platform' ); ?>
	</a>
</nav>
