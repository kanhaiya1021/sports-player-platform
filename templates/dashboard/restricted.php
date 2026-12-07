<?php
/**
 * Role-aware restricted dashboard section.
 *
 * @package Sports_Player_Platform
 *
 * @var array $view Dashboard view data.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="spp-dashboard-wrap spp-dashboard-restricted">
	<?php require SPP_PLUGIN_DIR . 'templates/dashboard/nav.php'; ?>
	<div class="spp-dashboard-restricted-panel">
		<span class="spp-dashboard-restricted-icon" aria-hidden="true">!</span>
		<p class="spp-page-eyebrow"><?php esc_html_e( 'Account access', 'sports-player-platform' ); ?></p>
		<h2><?php echo esc_html( $view['title'] ); ?></h2>
		<p><?php echo esc_html( $view['message'] ); ?></p>
		<div class="spp-dashboard-restricted-actions">
			<a class="spp-btn spp-btn-primary" href="<?php echo esc_url( spp_page_url( 'dashboard' ) ); ?>"><?php esc_html_e( 'Back to Dashboard', 'sports-player-platform' ); ?></a>
			<a class="spp-btn spp-btn-secondary" href="<?php echo esc_url( spp_page_url( 'dashboard/membership' ) ); ?>"><?php esc_html_e( 'View Membership', 'sports-player-platform' ); ?></a>
		</div>
	</div>
</div>
