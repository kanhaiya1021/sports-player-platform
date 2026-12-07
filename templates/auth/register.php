<?php
/**
 * SPP public registration form.
 *
 * @package Sports_Player_Platform
 * @var array $view Template data supplied by SPP_Auth.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$spp_registration_messages = array(
	'invalid_registration' => __( 'Check your name, username, email address, and account role.', 'sports-player-platform' ),
	'invalid_password'     => __( 'Choose a password with at least eight characters.', 'sports-player-platform' ),
	'registration_failed'  => __( 'We could not create the account. Try another username or sign in if you already have an account.', 'sports-player-platform' ),
);
?>
<div class="spp-auth-container spp-register-form">
	<form method="post" action="<?php echo esc_url( spp_page_url( 'register' ) ); ?>" class="spp-form">
		<?php wp_nonce_field( 'spp_auth_register', 'spp_nonce', false ); ?>
		<input type="hidden" name="spp_auth_action" value="register">

		<fieldset class="spp-auth-role-choice">
			<legend><?php esc_html_e( 'Account role', 'sports-player-platform' ); ?></legend>
			<div class="spp-auth-role-tabs">
				<?php foreach ( array( SPP_Auth_Roles::PLAYER, SPP_Auth_Roles::COACH, SPP_Auth_Roles::PARENT ) as $spp_role ) : ?>
					<label class="spp-auth-role">
						<input type="radio" name="role" value="<?php echo esc_attr( $spp_role ); ?>" <?php checked( $view['role'], $spp_role ); ?> required>
						<span><?php echo esc_html( $view['roles'][ $spp_role ] ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<?php if ( isset( $spp_registration_messages[ $view['status'] ] ) ) : ?>
			<div class="spp-notice spp-notice-error" role="alert">
				<p><?php echo esc_html( $spp_registration_messages[ $view['status'] ] ); ?></p>
			</div>
		<?php endif; ?>
		<p class="spp-auth-role-guidance"><?php esc_html_e( 'Choose a role to see your registration fields.', 'sports-player-platform' ); ?></p>

		<div class="spp-auth-registration-fields">
			<div class="spp-auth-field-grid">
				<p class="spp-form-field">
					<label for="spp_full_name"><?php esc_html_e( 'Full name', 'sports-player-platform' ); ?></label>
					<input type="text" name="full_name" id="spp_full_name" required maxlength="100" autocomplete="name">
				</p>
				<p class="spp-form-field">
					<label for="spp_reg_username"><?php esc_html_e( 'Username', 'sports-player-platform' ); ?></label>
					<input type="text" name="username" id="spp_reg_username" required maxlength="60" autocomplete="username">
				</p>
			</div>
			<p class="spp-form-field">
				<label for="spp_reg_email"><?php esc_html_e( 'Email address', 'sports-player-platform' ); ?></label>
				<input type="email" name="email" id="spp_reg_email" required autocomplete="email">
			</p>
			<p class="spp-form-field spp-auth-role-sport">
				<label for="spp_reg_sport">
					<span class="spp-auth-sport-player"><?php esc_html_e( 'Primary sport', 'sports-player-platform' ); ?></span>
					<span class="spp-auth-sport-coach"><?php esc_html_e( 'Sport you coach', 'sports-player-platform' ); ?></span>
					<span class="spp-auth-field-hint"><?php esc_html_e( '(optional)', 'sports-player-platform' ); ?></span>
				</label>
				<input type="text" name="sport" id="spp_reg_sport" maxlength="100">
			</p>
			<p class="spp-form-field spp-auth-role-child">
				<label for="spp_reg_child"><?php esc_html_e( 'Player username or email', 'sports-player-platform' ); ?></label>
				<input type="text" name="child_player" id="spp_reg_child" maxlength="100" autocomplete="off">
				<small class="spp-auth-field-hint"><?php esc_html_e( 'We will send the player a request to approve your Parent/Guardian access. You can add this later from the dashboard too. The recruiting contact displays details entered by a site administrator. Guardians can be reached through in-app messages.', 'sports-player-platform' ); ?></small>
			</p>
			<p class="spp-form-field">
				<label for="spp_reg_password"><?php esc_html_e( 'Password', 'sports-player-platform' ); ?></label>
				<input type="password" name="password" id="spp_reg_password" required minlength="8" maxlength="4096" autocomplete="new-password" aria-describedby="spp-auth-password-hint">
				<span id="spp-auth-password-hint" class="spp-auth-field-hint"><?php esc_html_e( 'Use at least 8 characters.', 'sports-player-platform' ); ?></span>
			</p>
			<p class="spp-form-submit">
				<button type="submit" class="spp-auth-button"><?php esc_html_e( 'Create account', 'sports-player-platform' ); ?></button>
			</p>
		</div>
	</form>

	<div class="spp-auth-links">
		<span><?php esc_html_e( 'Already have an account?', 'sports-player-platform' ); ?></span>
		<a href="<?php echo esc_url( spp_page_url( 'login' ) ); ?>"><?php esc_html_e( 'Log in', 'sports-player-platform' ); ?></a>
	</div>
</div>
