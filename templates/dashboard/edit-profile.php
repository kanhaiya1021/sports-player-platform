<?php
/**
 * Owned player profile editor.
 *
 * @package Sports_Player_Platform
 *
 * @var array $view Dashboard data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$profile       = $view['profile'];
$labels        = array(
	'personal' => __( 'Personal', 'sports-player-platform' ),
	'athletic' => __( 'Athletic', 'sports-player-platform' ),
	'media'    => __( 'Media', 'sports-player-platform' ),
	'academic' => __( 'Academic', 'sports-player-platform' ),
);
$fields        = SPP_Player_Profile::fields();
$spp_editor_id = wp_unique_id( 'spp-profile-' );
$accept        = 'image/jpeg,image/png,image/gif,image/webp';
$photo         = esc_url( $profile['photo_url'], array( 'http', 'https' ) );
?>
<div class="spp-dashboard-wrap">
	<?php require SPP_PLUGIN_DIR . 'templates/dashboard/nav.php'; ?>

	<div class="spp-profile-header">
		<div>
			<h2><?php esc_html_e( 'Edit Player Profile', 'sports-player-platform' ); ?></h2>
			<p class="spp-badge" data-spp-profile-status><?php echo esc_html( SPP_Dashboard_Profile::status_label( $profile['status'] ) ); ?></p>
		</div>
		<div class="spp-completion-wrap">
			<label for="<?php echo esc_attr( $spp_editor_id . '-completion' ); ?>"><?php esc_html_e( 'Profile completion', 'sports-player-platform' ); ?></label>
			<strong data-spp-completion-label><?php echo esc_html( $profile['completion'] . '%' ); ?></strong>
			<progress id="<?php echo esc_attr( $spp_editor_id . '-completion' ); ?>" value="<?php echo esc_attr( $profile['completion'] ); ?>" max="100"></progress>
		</div>
	</div>

	<p><?php esc_html_e( 'A moderator reviews profile changes before your profile appears in the public directory.', 'sports-player-platform' ); ?></p>
	<?php $guardian_requests = SPP_Player_Profile::account_profile( get_current_user_id() ) ? SPP_Guardian::player_requests( SPP_Player_Profile::account_profile( get_current_user_id() )->ID ) : array(); ?>
	<?php if ( $guardian_requests ) : ?>
		<section class="spp-guardian-requests spp-card" aria-labelledby="spp-guardian-title">
			<div>
				<p class="spp-page-eyebrow"><?php esc_html_e( 'Family access', 'sports-player-platform' ); ?></p>
				<h3 id="spp-guardian-title"><?php esc_html_e( 'Parent / Guardian requests', 'sports-player-platform' ); ?></h3>
			</div>
			<?php foreach ( $guardian_requests as $request ) : ?>
				<div class="spp-guardian-request">
					<div>
						<strong><?php echo esc_html( $request['display_name'] ); ?></strong>
						<span><?php echo esc_html( $request['user_email'] ); ?> · <?php echo esc_html( ucfirst( $request['relationship'] ) ); ?></span>
					</div>
					<?php if ( 'pending' === $request['status'] ) : ?>
						<form data-spp-action data-spp-reload method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
							<input type="hidden" name="action" value="spp_guardian_decision">
							<input type="hidden" name="link_id" value="<?php echo esc_attr( $request['id'] ); ?>">
							<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'spp_guardian_decision' ) ); ?>">
							<button class="spp-btn spp-btn-primary" type="submit" name="decision" value="approved"><?php esc_html_e( 'Approve', 'sports-player-platform' ); ?></button>
							<button class="spp-btn spp-btn-secondary" type="submit" name="decision" value="revoked"><?php esc_html_e( 'Decline', 'sports-player-platform' ); ?></button>
							<p class="spp-notice" data-spp-feedback role="status" tabindex="-1" hidden></p>
						</form>
					<?php else : ?>
						<div>
							<span class="spp-badge"><?php esc_html_e( 'Approved', 'sports-player-platform' ); ?></span>
							<form data-spp-action data-spp-reload method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
								<input type="hidden" name="action" value="spp_guardian_decision">
								<input type="hidden" name="link_id" value="<?php echo esc_attr( $request['id'] ); ?>">
								<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'spp_guardian_decision' ) ); ?>">
								<button class="spp-btn spp-btn-secondary" type="submit" name="decision" value="revoked"><?php esc_html_e( 'Revoke', 'sports-player-platform' ); ?></button>
								<p class="spp-notice" data-spp-feedback role="status" tabindex="-1" hidden></p>
							</form>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<form class="spp-form" data-spp-profile data-spp-action method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
		<input type="hidden" name="action" value="spp_save_player_profile">
		<input type="hidden" name="spp_revision" value="<?php echo esc_attr( $profile['revision'] ); ?>">
		<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'spp_save_player_profile' ) ); ?>">
		<p class="spp-notice" data-spp-feedback role="status" tabindex="-1" hidden></p>

		<div class="spp-tabs" data-spp-tabs aria-label="<?php esc_attr_e( 'Profile sections', 'sports-player-platform' ); ?>" hidden>
			<?php foreach ( $labels as $spp_section => $label ) : ?>
				<button type="button" class="spp-tab-btn" id="<?php echo esc_attr( $spp_editor_id . '-tab-' . $spp_section ); ?>" aria-controls="<?php echo esc_attr( $spp_editor_id . '-panel-' . $spp_section ); ?>" data-spp-tab>
					<?php echo esc_html( $label ); ?>
				</button>
			<?php endforeach; ?>
		</div>

		<?php foreach ( SPP_Dashboard_Profile::TABS as $spp_section => $keys ) : ?>
			<section class="spp-tab-panel" id="<?php echo esc_attr( $spp_editor_id . '-panel-' . $spp_section ); ?>" aria-labelledby="<?php echo esc_attr( $spp_editor_id . '-heading-' . $spp_section ); ?>" data-spp-panel>
				<h3 id="<?php echo esc_attr( $spp_editor_id . '-heading-' . $spp_section ); ?>"><?php echo esc_html( $labels[ $spp_section ] ); ?></h3>
				<?php if ( 'personal' === $spp_section ) : ?>
					<p class="spp-form-field">
						<label for="<?php echo esc_attr( $spp_editor_id . '-name' ); ?>"><?php esc_html_e( 'Full name (required)', 'sports-player-platform' ); ?></label>
						<input type="text" name="player_name" id="<?php echo esc_attr( $spp_editor_id . '-name' ); ?>" value="<?php echo esc_attr( $profile['player_name'] ); ?>" required>
					</p>
				<?php endif; ?>

				<?php if ( 'media' === $spp_section ) : ?>
					<p class="spp-form-field">
						<label for="<?php echo esc_attr( $spp_editor_id . '-gallery' ); ?>"><?php esc_html_e( 'Upload gallery photos', 'sports-player-platform' ); ?></label>
						<input type="file" name="spp_gallery[]" id="<?php echo esc_attr( $spp_editor_id . '-gallery' ); ?>" accept="<?php echo esc_attr( $accept ); ?>" aria-describedby="<?php echo esc_attr( $spp_editor_id . '-gallery-help' ); ?>" multiple>
						<small id="<?php echo esc_attr( $spp_editor_id . '-gallery-help' ); ?>">
							<?php
							printf(
								/* translators: 1: photos per upload, 2: maximum photos in the gallery, 3: maximum size per image. */
								esc_html__( 'Choose up to %1$d files per save. The gallery holds up to %2$d photos. Maximum %3$s per image.', 'sports-player-platform' ),
								(int) SPP_Dashboard_Media::MAX_UPLOADS,
								(int) SPP_Dashboard_Media::MAX_GALLERY,
								esc_html( size_format( SPP_Dashboard_Media::upload_limit() ) )
							);
							?>
						</small>
					</p>
					<p class="spp-form-field">
						<label for="<?php echo esc_attr( $spp_editor_id . '-gallery-urls' ); ?>"><?php esc_html_e( 'Additional gallery photo URLs', 'sports-player-platform' ); ?></label>
						<textarea id="<?php echo esc_attr( $spp_editor_id . '-gallery-urls' ); ?>" name="spp_gallery_urls" rows="2" aria-describedby="<?php echo esc_attr( $spp_editor_id . '-gallery-url-help' ); ?>"></textarea>
						<small id="<?php echo esc_attr( $spp_editor_id . '-gallery-url-help' ); ?>"><?php esc_html_e( 'Enter one image URL per line.', 'sports-player-platform' ); ?></small>
					</p>
				<?php endif; ?>

				<?php foreach ( $keys as $field ) : ?>
					<?php
					$definition     = $fields[ $field ];
					$spp_field_type = $definition['type'] ?? 'text';
					$field_id       = $spp_editor_id . '-' . $field;
					$label          = $definition['label'];
					$hint           = $definition['hint'] ?? '';
					if ( 'date_of_birth' === $field ) {
						$label = __( 'Date of birth (private)', 'sports-player-platform' );
					} elseif ( 'videos_highlights' === $field ) {
						$hint = __( 'Enter one YouTube or Vimeo link per line, up to 12.', 'sports-player-platform' );
					}
					?>
					<p class="spp-form-field">
						<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $label ); ?></label>
						<?php if ( in_array( $spp_field_type, array( 'textarea', 'urls' ), true ) ) : ?>
							<textarea id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $field ); ?>" rows="3" aria-describedby="<?php echo esc_attr( $field_id . '-help' ); ?>"><?php echo esc_textarea( $profile[ $field ] ); ?></textarea>
						<?php else : ?>
							<input id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $field ); ?>"
								type="<?php echo esc_attr( 'date' === $spp_field_type ? 'date' : 'text' ); ?>"
								inputmode="
								<?php
								echo esc_attr(
									array(
										'year'    => 'numeric',
										'decimal' => 'decimal',
									)[ $spp_field_type ] ?? 'text'
								);
								?>
											"
								value="<?php echo esc_attr( $profile[ $field ] ); ?>"
								aria-describedby="<?php echo esc_attr( $field_id . '-help' ); ?>">
						<?php endif; ?>
						<small id="<?php echo esc_attr( $field_id . '-help' ); ?>" <?php echo '' === $hint ? 'hidden' : ''; ?>><?php echo esc_html( $hint ); ?></small>
					</p>
				<?php endforeach; ?>

				<?php if ( 'personal' === $spp_section ) : ?>
					<div data-spp-current-photo <?php echo '' === $photo ? 'hidden' : ''; ?>>
						<img class="spp-avatar" data-spp-photo
							<?php if ( '' !== $photo ) : ?>
								src="<?php echo esc_url( $photo ); ?>"
							<?php endif; ?>
							alt="<?php esc_attr_e( 'Current profile photo', 'sports-player-platform' ); ?>" referrerpolicy="no-referrer">
						<label><input type="checkbox" name="spp_remove_photo" value="1"> <?php esc_html_e( 'Remove current profile photo', 'sports-player-platform' ); ?></label>
					</div>
					<p class="spp-form-field">
						<label for="<?php echo esc_attr( $spp_editor_id . '-photo' ); ?>"><?php esc_html_e( 'Upload profile photo', 'sports-player-platform' ); ?></label>
						<input type="file" name="spp_photo" id="<?php echo esc_attr( $spp_editor_id . '-photo' ); ?>" accept="<?php echo esc_attr( $accept ); ?>" aria-describedby="<?php echo esc_attr( $spp_editor_id . '-photo-help' ); ?>">
						<small id="<?php echo esc_attr( $spp_editor_id . '-photo-help' ); ?>">
							<?php
							printf(
								/* translators: %s: Maximum file size. */
								esc_html__( 'JPEG, PNG, GIF or WebP, up to %s.', 'sports-player-platform' ),
								esc_html( size_format( SPP_Dashboard_Media::upload_limit() ) )
							);
							?>
						</small>
					</p>
					<p class="spp-form-field">
						<label for="<?php echo esc_attr( $spp_editor_id . '-photo-url' ); ?>"><?php esc_html_e( 'Profile photo URL', 'sports-player-platform' ); ?></label>
						<input type="url" id="<?php echo esc_attr( $spp_editor_id . '-photo-url' ); ?>" name="avatar_url" value="<?php echo esc_attr( $profile['avatar_url'] ); ?>" aria-describedby="<?php echo esc_attr( $spp_editor_id . '-photo-url-help' ); ?>">
						<small id="<?php echo esc_attr( $spp_editor_id . '-photo-url-help' ); ?>"><?php esc_html_e( 'Optional when you use a photo hosted elsewhere.', 'sports-player-platform' ); ?></small>
					</p>
					<p class="spp-form-field">
						<label for="<?php echo esc_attr( $spp_editor_id . '-bio' ); ?>"><?php esc_html_e( 'Player bio', 'sports-player-platform' ); ?></label>
						<textarea id="<?php echo esc_attr( $spp_editor_id . '-bio' ); ?>" name="bio" rows="4"><?php echo esc_textarea( $profile['bio'] ); ?></textarea>
					</p>
				<?php elseif ( 'media' === $spp_section ) : ?>
					<div data-spp-profile-media>
						<?php require SPP_PLUGIN_DIR . 'templates/dashboard/profile-media.php'; ?>
					</div>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>

		<div class="spp-form-submit">
			<button type="button" class="spp-btn spp-btn-secondary" data-spp-step="-1" hidden><?php esc_html_e( 'Previous section', 'sports-player-platform' ); ?></button>
			<button type="button" class="spp-btn spp-btn-secondary" data-spp-step="1" hidden><?php esc_html_e( 'Next section', 'sports-player-platform' ); ?></button>
			<button type="submit" class="spp-btn spp-btn-primary"><?php esc_html_e( 'Save and submit for review', 'sports-player-platform' ); ?></button>
		</div>
	</form>
</div>
