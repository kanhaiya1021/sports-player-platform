<?php
/**
 * Account overview.
 *
 * @package Sports_Player_Platform
 *
 * @var array $view Dashboard view data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$user = $view['user'];
$plan = $view['membership'];
?>
<div class="spp-dashboard-wrap">
	<?php require SPP_PLUGIN_DIR . 'templates/dashboard/nav.php'; ?>

	<div class="spp-dashboard-header">
		<div class="spp-dashboard-user">
			<img src="<?php echo esc_url( $view['avatar_url'] ); ?>" alt="" class="spp-avatar" width="64" height="64" referrerpolicy="no-referrer">
			<div>
				<h2>
					<?php
					printf(
						/* translators: %s: account display name. */
						esc_html__( 'Welcome, %s', 'sports-player-platform' ),
						esc_html( $user->display_name )
					);
					?>
				</h2>
				<span class="spp-badge spp-badge-plan"><?php echo esc_html( $plan['label'] ); ?></span>
			</div>
		</div>
		<?php if ( 'free' === $plan['type'] ) : ?>
			<a href="<?php echo esc_url( spp_page_url( 'dashboard/membership' ) ); ?>" class="spp-btn spp-btn-primary">
				<?php esc_html_e( 'Explore membership', 'sports-player-platform' ); ?>
			</a>
		<?php endif; ?>
	</div>

	<?php if ( $view['stats'] ) : ?>
		<div class="spp-stats-grid">
			<?php foreach ( $view['stats'] as $label => $value ) : ?>
				<div class="spp-stat-card">
					<div class="spp-stat-value"><?php echo esc_html( is_int( $value ) ? number_format_i18n( $value ) : $value ); ?></div>
					<div class="spp-stat-label"><?php echo esc_html( $label ); ?></div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="spp-quick-links-grid">
		<?php if ( current_user_can( 'edit_own_profile' ) ) : ?>
			<a href="<?php echo esc_url( spp_page_url( 'dashboard/edit-profile' ) ); ?>" class="spp-quick-card">
				<?php esc_html_e( 'Edit Profile', 'sports-player-platform' ); ?>
			</a>
		<?php endif; ?>
		<?php if ( current_user_can( 'view_saved_players' ) ) : ?>
			<a href="<?php echo esc_url( spp_page_url( 'dashboard/shortlist' ) ); ?>" class="spp-quick-card">
				<?php esc_html_e( 'Open Shortlist', 'sports-player-platform' ); ?>
			</a>
		<?php endif; ?>
		<?php if ( 'free' !== $plan['type'] ) : ?>
			<a href="<?php echo esc_url( spp_page_url( 'dashboard/membership' ) ); ?>" class="spp-quick-card">
				<?php esc_html_e( 'Manage Membership', 'sports-player-platform' ); ?>
			</a>
		<?php endif; ?>
		<a href="<?php echo esc_url( get_post_type_archive_link( 'player' ) ); ?>" class="spp-quick-card">
			<?php esc_html_e( 'Browse Players', 'sports-player-platform' ); ?>
		</a>
		<a href="<?php echo esc_url( spp_page_url( 'rankings' ) ); ?>" class="spp-quick-card">
			<?php esc_html_e( 'View Rankings', 'sports-player-platform' ); ?>
		</a>
	</div>
</div>
