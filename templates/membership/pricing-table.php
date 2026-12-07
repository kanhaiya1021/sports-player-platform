<?php
/**
 * Membership plans and hosted checkout actions.
 *
 * @package Sports_Player_Platform
 *
 * @var array $view Pricing shortcode data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="spp-pricing">
	<?php if ( $view['cancelled'] ) : ?>
		<p class="spp-pricing-notice"><?php esc_html_e( 'You returned from checkout. You can continue your session from this page.', 'sports-player-platform' ); ?></p>
	<?php endif; ?>
	<div class="spp-pricing-grid">
		<?php foreach ( $view['plans'] as $plan_id => $plan ) : ?>
			<?php $is_current = $view['current'] === $plan_id; ?>
			<section id="spp-plan-<?php echo esc_attr( $plan_id ); ?>" class="spp-pricing-card<?php echo ! empty( $plan['popular'] ) ? ' is-popular' : ''; ?><?php echo $is_current ? ' is-current' : ''; ?>">
				<?php if ( ! empty( $plan['popular'] ) ) : ?>
					<p class="spp-pricing-badge"><?php esc_html_e( 'Most Popular', 'sports-player-platform' ); ?></p>
				<?php endif; ?>
				<h3><?php echo esc_html( $plan['name'] ); ?></h3>
				<p class="spp-pricing-price">
					<strong><?php echo esc_html( SPP_Pricing::format_price( $plan ) ); ?></strong>
					<span><?php echo esc_html( $plan['currency'] . ' · ' . $plan['interval_label'] ); ?></span>
				</p>
				<?php if ( ! empty( $plan['description'] ) ) : ?>
					<p class="spp-pricing-description"><?php echo esc_html( $plan['description'] ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $plan['features'] ) ) : ?>
					<ul class="spp-pricing-features">
						<?php foreach ( $plan['features'] as $feature ) : ?>
							<li><?php echo esc_html( $feature ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<div class="spp-pricing-action">
					<?php if ( $is_current ) : ?>
						<p class="spp-pricing-current"><?php esc_html_e( 'Current plan', 'sports-player-platform' ); ?></p>
					<?php elseif ( 'free' === $plan_id ) : ?>
						<a class="spp-pricing-button secondary" href="<?php echo esc_url( $view['is_member'] ? spp_page_url( 'dashboard' ) : spp_page_url( 'register' ) ); ?>">
							<?php echo $view['is_member'] ? esc_html__( 'Go to Dashboard', 'sports-player-platform' ) : esc_html( $plan['cta'] ); ?>
						</a>
					<?php elseif ( $view['manage'] ) : ?>
						<a class="spp-pricing-button secondary" href="<?php echo esc_url( spp_page_url( 'dashboard/membership' ) ); ?>"><?php esc_html_e( 'Manage subscription', 'sports-player-platform' ); ?></a>
					<?php elseif ( ! $view['available'] ) : ?>
						<p class="spp-pricing-current"><?php esc_html_e( 'Checkout unavailable', 'sports-player-platform' ); ?></p>
					<?php elseif ( ! $view['can_buy'] ) : ?>
						<a class="spp-pricing-button secondary" href="<?php echo esc_url( add_query_arg( 'redirect_to', rawurlencode( spp_page_url( 'pricing' ) ), spp_page_url( 'login' ) ) ); ?>"><?php esc_html_e( 'Sign in to upgrade', 'sports-player-platform' ); ?></a>
					<?php else : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-spp-checkout
							data-busy="<?php esc_attr_e( 'Connecting…', 'sports-player-platform' ); ?>"
							data-error="<?php esc_attr_e( 'Checkout could not start. Try again shortly.', 'sports-player-platform' ); ?>">
							<input type="hidden" name="action" value="spp_create_checkout">
							<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'spp_pricing_nonce' ) ); ?>">
							<input type="hidden" name="plan" value="<?php echo esc_attr( $plan_id ); ?>">
							<button type="submit" class="spp-pricing-button">
								<?php echo $view['pending'] === $plan_id ? esc_html__( 'Resume checkout', 'sports-player-platform' ) : esc_html( $plan['cta'] ); ?>
							</button>
							<p class="spp-pricing-error" data-spp-checkout-feedback role="status" tabindex="-1" hidden></p>
						</form>
					<?php endif; ?>
				</div>
			</section>
		<?php endforeach; ?>
	</div>
	<h3><?php esc_html_e( 'Compare plans', 'sports-player-platform' ); ?></h3>
	<div class="spp-pricing-comparison" role="region" aria-label="<?php esc_attr_e( 'Plan comparison', 'sports-player-platform' ); ?>" tabindex="0">
		<table>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Feature', 'sports-player-platform' ); ?></th>
					<?php foreach ( $view['plans'] as $plan ) : ?>
						<th scope="col"><?php echo esc_html( $plan['name'] ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $view['comparison'] as list( $feature, $free, $monthly, $annual ) ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $feature ); ?></th>
						<td><?php echo esc_html( $free ); ?></td>
						<td><?php echo esc_html( $monthly ); ?></td>
						<td><?php echo esc_html( $annual ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
