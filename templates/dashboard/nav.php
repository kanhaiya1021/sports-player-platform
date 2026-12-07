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
if ( $spp_messaging_paid
	|| SPP_Guardian::parent_has_approved_player( $spp_messaging_user )
	|| SPP_Guardian::player_has_approved_parent( $spp_messaging_user )
	|| in_array( 'spp_coach', wp_get_current_user()->roles, true )
	|| in_array( 'spp_player', wp_get_current_user()->roles, true ) ) {
	$spp_links['messages'] = array( 'dashboard/messages', __( 'Messages', 'sports-player-platform' ) );
}
$spp_links['membership'] = array( 'dashboard/membership', __( 'Membership', 'sports-player-platform' ) );
$spp_logout_url          = wp_nonce_url( add_query_arg( 'spp_logout', '1', home_url( '/' ) ), 'spp_logout_nonce' );
$spp_active_label = $spp_links[ $spp_active_tab ][1] ?? __( 'Dashboard', 'sports-player-platform' );
$spp_active_path  = $spp_links[ $spp_active_tab ][0] ?? 'dashboard';
$spp_active_url   = spp_page_url( $spp_active_path );
?>
<nav class="spp-dashboard-nav" aria-label="<?php esc_attr_e( 'Dashboard navigation', 'sports-player-platform' ); ?>">
	<div class="spp-dashboard-nav-toggle">
		<a class="spp-dashboard-nav-current" href="<?php echo esc_url( $spp_active_url ); ?>" aria-current="page">
			<small><?php esc_html_e( 'Dashboard', 'sports-player-platform' ); ?></small>
			<strong><?php echo esc_html( $spp_active_label ); ?></strong>
		</a>
		<button class="spp-dashboard-nav-arrow" type="button" aria-label="<?php esc_attr_e( 'Open dashboard menu', 'sports-player-platform' ); ?>" aria-expanded="false" aria-controls="spp-dashboard-nav-list">
			<span class="spp-dashboard-nav-chevron" aria-hidden="true"></span>
		</button>
	</div>
	<div class="spp-dashboard-nav-list" id="spp-dashboard-nav-list">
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
	</div>
</nav>
