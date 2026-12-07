<?php
/**
 * Membership controls and payment history.
 *
 * @package Sports_Player_Platform
 *
 * @var array $view Dashboard view data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$plan   = $view['plan'];
$record = $view['record'];
?>
<div class="spp-dashboard-wrap spp-dashboard-membership">
	<?php require SPP_PLUGIN_DIR . 'templates/dashboard/nav.php'; ?>

	<header class="spp-dashboard-page-header">
		<p class="spp-page-eyebrow"><?php esc_html_e( 'Plan, billing and access', 'sports-player-platform' ); ?></p>
		<div>
			<h2><?php esc_html_e( 'My Membership', 'sports-player-platform' ); ?></h2>
			<p><?php esc_html_e( 'Review your current access, manage your subscription, and follow your payment history from one place.', 'sports-player-platform' ); ?></p>
		</div>
	</header>
	<?php if ( $view['returned'] && 'free' === $plan['type'] ) : ?>
		<p class="spp-notice spp-notice-info"><?php esc_html_e( 'Your membership will update when the payment provider confirms your payment.', 'sports-player-platform' ); ?></p>
	<?php endif; ?>

	<div class="spp-card spp-membership-card">
		<div class="spp-membership-details">
			<dl class="spp-membership-facts">
				<dt><?php esc_html_e( 'Current plan', 'sports-player-platform' ); ?></dt>
				<dd><?php echo esc_html( $plan['label'] ); ?></dd>
				<dt><?php esc_html_e( 'Subscription status', 'sports-player-platform' ); ?></dt>
				<dd><?php echo esc_html( $plan['status_label'] ); ?></dd>
				<?php if ( $plan['label'] !== $plan['record_label'] ) : ?>
					<dt><?php esc_html_e( 'Subscription plan', 'sports-player-platform' ); ?></dt>
					<dd><?php echo esc_html( $plan['record_label'] ); ?></dd>
				<?php endif; ?>
				<?php if ( ! empty( $record['started_at'] ) ) : ?>
					<dt><?php esc_html_e( 'Started on', 'sports-player-platform' ); ?></dt>
					<dd><?php echo esc_html( spp_format_date( $record['started_at'] ) ); ?></dd>
				<?php endif; ?>
				<?php if ( ! empty( $record['expires_at'] ) ) : ?>
					<dt><?php echo 'active' === $plan['status'] ? esc_html__( 'Current period ends', 'sports-player-platform' ) : esc_html__( 'Last recorded period end', 'sports-player-platform' ); ?></dt>
					<dd><?php echo esc_html( spp_format_date( $record['expires_at'] . ' UTC' ) ); ?></dd>
				<?php endif; ?>
			</dl>
		</div>

		<div class="spp-membership-actions">
			<?php if ( '' !== $view['subscription'] ) : ?>
				<form data-spp-action data-spp-reload data-spp-confirm="<?php esc_attr_e( 'Cancel this subscription and switch to Free now?', 'sports-player-platform' ); ?>"
					method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
					<input type="hidden" name="action" value="spp_cancel_membership">
					<input type="hidden" name="spp_subscription" value="<?php echo esc_attr( $view['subscription'] ); ?>">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'spp_cancel_membership' ) ); ?>">
					<button type="submit" class="spp-btn spp-btn-danger"><?php esc_html_e( 'Cancel subscription and switch to Free', 'sports-player-platform' ); ?></button>
					<p class="spp-notice" data-spp-feedback role="status" tabindex="-1" hidden></p>
				</form>
				<?php if ( $view['checkout'] ) : ?>
					<p><?php esc_html_e( 'To switch between Monthly and Annual, cancel your existing subscription, then select your new plan.', 'sports-player-platform' ); ?></p>
					<a href="<?php echo esc_url( spp_page_url( 'pricing' ) ); ?>"><?php esc_html_e( 'Compare plans', 'sports-player-platform' ); ?></a>
				<?php endif; ?>
			<?php elseif ( $view['checkout'] ) : ?>
				<a href="<?php echo esc_url( spp_page_url( 'pricing' ) ); ?>" class="spp-btn spp-btn-primary">
					<?php echo 'free' === $plan['type'] ? esc_html__( 'Upgrade plan', 'sports-player-platform' ) : esc_html__( 'Change plan', 'sports-player-platform' ); ?>
				</a>
			<?php else : ?>
				<p><?php esc_html_e( 'Paid checkout is currently unavailable.', 'sports-player-platform' ); ?></p>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( ! empty( $view['priority_url'] ) ) : ?>
		<p><a href="<?php echo esc_url( $view['priority_url'] ); ?>"><?php esc_html_e( 'Priority support', 'sports-player-platform' ); ?></a></p>
	<?php endif; ?>

	<h3><?php esc_html_e( 'Payment History', 'sports-player-platform' ); ?></h3>
	<?php if ( ! $view['payment_logs'] ) : ?>
		<div class="spp-dashboard-empty spp-dashboard-empty--compact">
			<span aria-hidden="true">$</span>
			<h3><?php esc_html_e( 'No payments yet', 'sports-player-platform' ); ?></h3>
			<p><?php esc_html_e( 'Completed membership payments will appear here.', 'sports-player-platform' ); ?></p>
		</div>
	<?php else : ?>
		<div class="spp-table-scroll" role="region" aria-label="<?php esc_attr_e( 'Payment history', 'sports-player-platform' ); ?>" tabindex="0">
			<table class="spp-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Date', 'sports-player-platform' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Provider', 'sports-player-platform' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Transaction ID', 'sports-player-platform' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Amount', 'sports-player-platform' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'sports-player-platform' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $view['payment_logs'] as $log ) : ?>
						<tr>
							<td><?php echo esc_html( spp_format_date( $log['created_at'] ) ); ?></td>
							<td><?php echo esc_html( 'paypal' === $log['gateway'] ? 'PayPal' : ucfirst( $log['gateway'] ) ); ?></td>
							<td><code><?php echo esc_html( $log['transaction_id'] ); ?></code></td>
							<td><?php echo esc_html( strtoupper( $log['currency'] ) . ' ' . number_format_i18n( (float) $log['amount'], 2 ) ); ?></td>
							<td><?php echo esc_html( ucfirst( $log['status'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
	<?php if ( $view['page'] > 1 || $view['has_next'] ) : ?>
		<nav class="spp-payment-pages" aria-label="<?php esc_attr_e( 'Payment history pages', 'sports-player-platform' ); ?>">
			<?php if ( $view['page'] > 1 ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'spp_payment_page', $view['page'] - 1 ) ); ?>"><?php esc_html_e( 'Newer payments', 'sports-player-platform' ); ?></a>
			<?php endif; ?>
			<?php if ( $view['has_next'] ) : ?>
				<a href="<?php echo esc_url( add_query_arg( 'spp_payment_page', $view['page'] + 1 ) ); ?>"><?php esc_html_e( 'Older payments', 'sports-player-platform' ); ?></a>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
</div>
