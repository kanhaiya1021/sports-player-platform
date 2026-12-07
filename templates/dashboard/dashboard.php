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
<div class="spp-dashboard-wrap spp-dashboard-overview">
	<?php require SPP_PLUGIN_DIR . 'templates/dashboard/nav.php'; ?>

	<div class="spp-dashboard-header">
		<div class="spp-dashboard-user">
			<img src="<?php echo esc_url( $view['avatar_url'] ); ?>" alt="" class="spp-avatar" width="64" height="64" referrerpolicy="no-referrer">
			<div>
				<p class="spp-page-eyebrow"><?php esc_html_e( 'Your FAAST account', 'sports-player-platform' ); ?></p>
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

	<?php if ( ! empty( $view['guardian_links'] ) || in_array( 'spp_parent', $user->roles, true ) ) : ?>
		<section class="spp-family-panel spp-card" data-spp-guardian-request>
			<div class="spp-family-panel-header">
				<div>
					<p class="spp-page-eyebrow"><?php esc_html_e( 'Family access', 'sports-player-platform' ); ?></p>
					<h3><?php esc_html_e( 'My Players', 'sports-player-platform' ); ?></h3>
				</div>
			</div>
			<?php if ( ! empty( $view['guardian_links'] ) ) : ?>
				<div class="spp-family-links">
					<?php foreach ( $view['guardian_links'] as $link ) : ?>
						<article class="spp-family-link">
							<div>
								<strong><?php echo esc_html( $link['player_name'] ); ?></strong>
								<span><?php echo esc_html( ucfirst( $link['relationship'] ) ); ?> · <?php echo esc_html( ucfirst( $link['status'] ) ); ?></span>
							</div>
							<?php if ( 'approved' === $link['status'] ) : ?>
								<a href="<?php echo esc_url( get_permalink( (int) $link['player_id'] ) ); ?>" class="spp-btn spp-btn-secondary"><?php esc_html_e( 'View Profile', 'sports-player-platform' ); ?></a>
							<?php endif; ?>
						</article>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p><?php esc_html_e( 'No player is linked to this Parent/Guardian account yet.', 'sports-player-platform' ); ?></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-spp-action data-spp-reload class="spp-family-request-form">
				<?php wp_nonce_field( 'spp_guardian_request', 'nonce', false ); ?>
				<input type="hidden" name="action" value="spp_guardian_request">
				<div class="spp-form-field">
					<label for="spp-child-player"><?php esc_html_e( 'Player username or email', 'sports-player-platform' ); ?></label>
					<input id="spp-child-player" name="child_player" type="text" required maxlength="100">
					<small class="spp-auth-field-hint"><?php esc_html_e( 'The recruiting contact displays details entered by a site administrator. Guardians can be reached through in-app messages.', 'sports-player-platform' ); ?></small>
				</div>
				<div class="spp-form-field">
					<label for="spp-guardian-relationship"><?php esc_html_e( 'Relationship', 'sports-player-platform' ); ?></label>
					<select id="spp-guardian-relationship" name="relationship">
						<option value="parent"><?php esc_html_e( 'Parent', 'sports-player-platform' ); ?></option>
						<option value="guardian"><?php esc_html_e( 'Guardian', 'sports-player-platform' ); ?></option>
					</select>
				</div>
				<button type="submit" class="spp-btn spp-btn-primary"><?php esc_html_e( 'Request Player Access', 'sports-player-platform' ); ?></button>
				<p class="spp-notice" data-spp-feedback role="status" tabindex="-1" hidden></p>
			</form>
		</section>
	<?php endif; ?>

	<div class="spp-quick-links-grid">
		<?php if ( ! empty( $view['coach_profile_url'] ) ) : ?>
			<a href="<?php echo esc_url( $view['coach_profile_url'] ); ?>" class="spp-quick-card">
				<span class="spp-quick-card-index" aria-hidden="true">01</span>
				<?php esc_html_e( 'View My Coach Profile', 'sports-player-platform' ); ?>
			</a>
		<?php endif; ?>
		<?php if ( current_user_can( 'edit_own_profile' ) ) : ?>
			<a href="<?php echo esc_url( spp_page_url( 'dashboard/edit-profile' ) ); ?>" class="spp-quick-card">
				<span class="spp-quick-card-index" aria-hidden="true">02</span>
				<?php esc_html_e( 'Edit Profile', 'sports-player-platform' ); ?>
			</a>
		<?php endif; ?>
		<?php if ( current_user_can( 'view_saved_players' ) ) : ?>
			<a href="<?php echo esc_url( spp_page_url( 'dashboard/shortlist' ) ); ?>" class="spp-quick-card">
				<span class="spp-quick-card-index" aria-hidden="true">03</span>
				<?php esc_html_e( 'Open Shortlist', 'sports-player-platform' ); ?>
			</a>
		<?php endif; ?>
		<?php if ( 'free' !== $plan['type'] ) : ?>
			<a href="<?php echo esc_url( spp_page_url( 'dashboard/membership' ) ); ?>" class="spp-quick-card">
				<span class="spp-quick-card-index" aria-hidden="true">04</span>
				<?php esc_html_e( 'Manage Membership', 'sports-player-platform' ); ?>
			</a>
		<?php endif; ?>
		<a href="<?php echo esc_url( get_post_type_archive_link( 'player' ) ); ?>" class="spp-quick-card">
			<span class="spp-quick-card-index" aria-hidden="true">05</span>
			<?php esc_html_e( 'Browse Players', 'sports-player-platform' ); ?>
		</a>
		<a href="<?php echo esc_url( spp_page_url( 'rankings' ) ); ?>" class="spp-quick-card">
			<span class="spp-quick-card-index" aria-hidden="true">06</span>
			<?php esc_html_e( 'View Rankings', 'sports-player-platform' ); ?>
		</a>
	</div>
</div>
