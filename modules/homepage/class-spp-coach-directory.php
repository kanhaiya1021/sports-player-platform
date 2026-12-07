<?php
/** Public coach directory and editable experience. */
defined( 'ABSPATH' ) || exit;

final class SPP_Coach_Directory {
	private const META_SPORT = '_spp_coach_sport';
	private const META_EXPERIENCE = '_spp_coach_experience';
	private const META_LOCATION = '_spp_coach_location';
	private const META_CERTIFICATIONS = '_spp_coach_certifications';
	private const META_CONTACT_EMAIL = '_spp_coach_contact_email';
	private const META_CONTACT_PHONE = '_spp_coach_contact_phone';
	private const META_ROLE = '_spp_coach_role';
	private const META_ORGANIZATION = '_spp_coach_organization';
	private const META_LEVEL = '_spp_coach_level';
	private const META_SPECIALTIES = '_spp_coach_specialties';
	private const META_PHILOSOPHY = '_spp_coach_philosophy';
	private const META_PLAYING_BACKGROUND = '_spp_coach_playing_background';
	private const META_EDUCATION = '_spp_coach_education';
	private const META_CAREER_HISTORY = '_spp_coach_career_history';
	private const META_WEBSITE = '_spp_coach_website';
	private const META_SOCIAL = '_spp_coach_social';
	private const META_AGE_GROUPS = '_spp_coach_age_groups';
	private const META_LANGUAGES = '_spp_coach_languages';
	private const META_AVAILABILITY = '_spp_coach_availability';
	private const META_AWARDS = '_spp_coach_awards';
	private const META_VIDEO_URL = '_spp_coach_video_url';
	private const META_BOOKING_URL = '_spp_coach_booking_url';
	private const META_LINKED_ACCOUNT = '_spp_linked_coach_account';

	public static function register(): void {
		add_action( 'pre_get_posts', array( self::class, 'filter_archive' ) );
		add_filter( 'template_include', array( self::class, 'template' ), 20 );
		add_action( 'add_meta_boxes_spp_coach_profile', array( self::class, 'add_fields' ) );
		add_action( 'save_post_spp_coach_profile', array( self::class, 'save_fields' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function filters(): array {
		$name = $_GET['coach_name'] ?? '';
		$experience = $_GET['coach_experience'] ?? '';
		return array(
			'name' => is_string( $name ) ? sanitize_text_field( wp_unslash( $name ) ) : '',
			'experience' => is_string( $experience ) && in_array( $experience, array( '0-4', '5-9', '10' ), true ) ? $experience : '',
		);
	}

	public static function filter_archive( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'spp_coach_profile' ) ) {
			return;
		}
		$filters = self::filters();
		$query->set( 'posts_per_page', 12 );
		$query->set( 'post_status', 'publish' );
		$query->set( 'has_password', false );
		$query->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC' ) );
		if ( '' !== $filters['name'] ) {
			$query->set( 's', $filters['name'] );
			$query->set( 'search_columns', array( 'post_title' ) );
		}
		if ( '' !== $filters['experience'] ) {
			$ranges = array( '0-4' => array( 0, 4 ), '5-9' => array( 5, 9 ), '10' => array( 10, 100 ) );
			$query->set( 'meta_query', array( array(
				'key' => '_spp_coach_experience',
				'value' => $ranges[ $filters['experience'] ],
				'compare' => 'BETWEEN',
				'type' => 'NUMERIC',
			) ) );
		}
	}

	public static function template( string $template ): string {
		if ( is_post_type_archive( 'spp_coach_profile' ) ) {
			return SPP_PLUGIN_DIR . 'templates/coach/archive-coach.php';
		}
		return is_singular( 'spp_coach_profile' ) ? SPP_PLUGIN_DIR . 'templates/coach/single-coach.php' : $template;
	}

	public static function assets(): void {
		if ( ! is_post_type_archive( 'spp_coach_profile' ) && ! is_singular( 'spp_coach_profile' ) ) {
			return;
		}
		$dependencies = array();
		if ( function_exists( 'amelia_render_home_block' ) ) {
			wp_enqueue_style( 'amelia-home', get_theme_file_uri( 'assets/css/main.css' ), array(), (string) filemtime( get_theme_file_path( 'assets/css/main.css' ) ) );
			wp_enqueue_style( 'amelia-responsive', get_theme_file_uri( 'assets/css/responsive.css' ), array( 'amelia-home' ), wp_get_theme()->get( 'Version' ) );
			wp_enqueue_script( 'amelia-home', get_theme_file_uri( 'assets/js/main.js' ), array(), (string) filemtime( get_theme_file_path( 'assets/js/main.js' ) ), array( 'strategy' => 'defer', 'in_footer' => true ) );
			$dependencies[] = 'amelia-responsive';
		}
		if ( is_post_type_archive( 'spp_coach_profile' ) ) {
			wp_enqueue_style( 'spp-coach-directory', SPP_PLUGIN_URL . 'assets/css/coach-directory.css', array(), (string) filemtime( SPP_PLUGIN_DIR . 'assets/css/coach-directory.css' ) );
			wp_enqueue_script( 'spp-coach-directory', SPP_PLUGIN_URL . 'assets/js/coach-directory.js', array(), (string) filemtime( SPP_PLUGIN_DIR . 'assets/js/coach-directory.js' ), true );
		} else {
			wp_enqueue_style( 'spp-coach-single', SPP_PLUGIN_URL . 'assets/css/coach-single.css', $dependencies, (string) filemtime( SPP_PLUGIN_DIR . 'assets/css/coach-single.css' ) );
		}
	}

	public static function add_fields(): void {
		add_meta_box( 'spp-coach-profile-details', __( 'Coach Profile Details', 'sports-player-platform' ), array( self::class, 'render_fields' ), 'spp_coach_profile', 'normal', 'high' );
	}

	public static function render_fields( WP_Post $post ): void {
		wp_nonce_field( 'spp_coach_experience', 'spp_coach_nonce' );
		$sport = (string) get_post_meta( $post->ID, self::META_SPORT, true );
		if ( '' === $sport ) {
			$sport = (string) get_post_meta( $post->ID, 'sport', true );
		}
		$experience = (string) get_post_meta( $post->ID, self::META_EXPERIENCE, true );
		$location = (string) get_post_meta( $post->ID, self::META_LOCATION, true );
		$certifications = (string) get_post_meta( $post->ID, self::META_CERTIFICATIONS, true );
		$contact_email = (string) get_post_meta( $post->ID, self::META_CONTACT_EMAIL, true );
		$contact_phone = (string) get_post_meta( $post->ID, self::META_CONTACT_PHONE, true );
		$role = (string) get_post_meta( $post->ID, self::META_ROLE, true );
		$organization = (string) get_post_meta( $post->ID, self::META_ORGANIZATION, true );
		$level = (string) get_post_meta( $post->ID, self::META_LEVEL, true );
		$specialties = (string) get_post_meta( $post->ID, self::META_SPECIALTIES, true );
		$philosophy = (string) get_post_meta( $post->ID, self::META_PHILOSOPHY, true );
		$playing_background = (string) get_post_meta( $post->ID, self::META_PLAYING_BACKGROUND, true );
		$education = (string) get_post_meta( $post->ID, self::META_EDUCATION, true );
		$career_history = (string) get_post_meta( $post->ID, self::META_CAREER_HISTORY, true );
		$website = (string) get_post_meta( $post->ID, self::META_WEBSITE, true );
		$social = (string) get_post_meta( $post->ID, self::META_SOCIAL, true );
		$age_groups = (string) get_post_meta( $post->ID, self::META_AGE_GROUPS, true );
		$languages = (string) get_post_meta( $post->ID, self::META_LANGUAGES, true );
		$availability = (string) get_post_meta( $post->ID, self::META_AVAILABILITY, true );
		$awards = (string) get_post_meta( $post->ID, self::META_AWARDS, true );
		$video_url = (string) get_post_meta( $post->ID, self::META_VIDEO_URL, true );
		$booking_url = (string) get_post_meta( $post->ID, self::META_BOOKING_URL, true );
		$linked_account = (int) get_post_meta( $post->ID, self::META_LINKED_ACCOUNT, true );
		if ( ! $linked_account ) {
			$author = get_userdata( (int) $post->post_author );
			$linked_account = $author && in_array( SPP_Auth::ROLE_COACH, $author->roles, true ) ? $author->ID : 0;
		}
		?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Profile overview', 'sports-player-platform' ); ?></th>
				<td><p class="description"><?php esc_html_e( 'Use the title for the coach name, the editor for a full biography, and the featured image for the profile photo. The fields below power the structured profile details.', 'sports-player-platform' ); ?></p></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-linked-account"><?php esc_html_e( 'Linked Coach Account', 'sports-player-platform' ); ?></label></th>
				<td>
					<?php
					wp_dropdown_users( array(
						'id'                => 'spp-coach-linked-account',
						'name'              => 'spp_coach_linked_account',
						'role'              => SPP_Auth::ROLE_COACH,
						'show'              => 'display_name_with_login',
						'show_option_none'  => __( 'No linked coach account', 'sports-player-platform' ),
						'option_none_value' => '',
						'selected'          => $linked_account,
						'include_selected'  => true,
					) );
					?>
					<p class="description"><?php esc_html_e( 'Connects this public profile to the Coach account used for recruiting lists, saved players, profile views, and messages.', 'sports-player-platform' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-role"><?php esc_html_e( 'Current Role / Title', 'sports-player-platform' ); ?></label></th>
				<td>
					<input id="spp-coach-role" name="spp_coach_role" type="text" class="regular-text" value="<?php echo esc_attr( $role ); ?>" placeholder="<?php esc_attr_e( 'Head Coach', 'sports-player-platform' ); ?>">
					<p class="description"><?php esc_html_e( 'Shown prominently below the coach name. The excerpt remains the fallback.', 'sports-player-platform' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-organization"><?php esc_html_e( 'Team / Organization', 'sports-player-platform' ); ?></label></th>
				<td><input id="spp-coach-organization" name="spp_coach_organization" type="text" class="regular-text" value="<?php echo esc_attr( $organization ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-level"><?php esc_html_e( 'Coaching Level', 'sports-player-platform' ); ?></label></th>
				<td><input id="spp-coach-level" name="spp_coach_level" type="text" class="regular-text" value="<?php echo esc_attr( $level ); ?>" placeholder="<?php esc_attr_e( 'Youth, High School, College, Professional', 'sports-player-platform' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-age-groups"><?php esc_html_e( 'Age Groups Coached', 'sports-player-platform' ); ?></label></th>
				<td><input id="spp-coach-age-groups" name="spp_coach_age_groups" type="text" class="regular-text" value="<?php echo esc_attr( $age_groups ); ?>" placeholder="<?php esc_attr_e( 'U12, U16, U18, Adult', 'sports-player-platform' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-languages"><?php esc_html_e( 'Languages Spoken', 'sports-player-platform' ); ?></label></th>
				<td><input id="spp-coach-languages" name="spp_coach_languages" type="text" class="regular-text" value="<?php echo esc_attr( $languages ); ?>" placeholder="<?php esc_attr_e( 'English, Spanish', 'sports-player-platform' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-availability"><?php esc_html_e( 'Availability', 'sports-player-platform' ); ?></label></th>
				<td><input id="spp-coach-availability" name="spp_coach_availability" type="text" class="regular-text" value="<?php echo esc_attr( $availability ); ?>" placeholder="<?php esc_attr_e( 'Available for individual and group sessions', 'sports-player-platform' ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-sport"><?php esc_html_e( 'Sport', 'sports-player-platform' ); ?></label></th>
				<td>
					<input id="spp-coach-sport" name="spp_coach_sport" type="text" class="regular-text" value="<?php echo esc_attr( $sport ); ?>">
					<p class="description"><?php esc_html_e( 'Primary sport coached.', 'sports-player-platform' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-years"><?php esc_html_e( 'Years of coaching experience', 'sports-player-platform' ); ?></label></th>
				<td>
					<input id="spp-coach-years" name="spp_coach_years" type="number" class="small-text" min="0" max="100" step="1" value="<?php echo esc_attr( $experience ); ?>">
					<p class="description"><?php esc_html_e( 'Leave empty when unknown. Use the excerpt for the role shown on the coach card.', 'sports-player-platform' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-location"><?php esc_html_e( 'Location', 'sports-player-platform' ); ?></label></th>
				<td><input id="spp-coach-location" name="spp_coach_location" type="text" class="regular-text" value="<?php echo esc_attr( $location ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-certifications"><?php esc_html_e( 'Certifications / Highlights', 'sports-player-platform' ); ?></label></th>
				<td>
					<textarea id="spp-coach-certifications" name="spp_coach_certifications" class="large-text" rows="4"><?php echo esc_textarea( $certifications ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Enter one certification or achievement per line.', 'sports-player-platform' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-specialties"><?php esc_html_e( 'Coaching Specialties', 'sports-player-platform' ); ?></label></th>
				<td>
					<textarea id="spp-coach-specialties" name="spp_coach_specialties" class="large-text" rows="3"><?php echo esc_textarea( $specialties ); ?></textarea>
					<p class="description"><?php esc_html_e( 'One specialty per line, such as player development, defense, recruiting, or strength and conditioning.', 'sports-player-platform' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-awards"><?php esc_html_e( 'Awards & Achievements', 'sports-player-platform' ); ?></label></th>
				<td>
					<textarea id="spp-coach-awards" name="spp_coach_awards" class="large-text" rows="4"><?php echo esc_textarea( $awards ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Enter one award or achievement per line.', 'sports-player-platform' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-philosophy"><?php esc_html_e( 'Coaching Philosophy', 'sports-player-platform' ); ?></label></th>
				<td><textarea id="spp-coach-philosophy" name="spp_coach_philosophy" class="large-text" rows="5"><?php echo esc_textarea( $philosophy ); ?></textarea></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-playing-background"><?php esc_html_e( 'Playing Background', 'sports-player-platform' ); ?></label></th>
				<td><textarea id="spp-coach-playing-background" name="spp_coach_playing_background" class="large-text" rows="4"><?php echo esc_textarea( $playing_background ); ?></textarea></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-education"><?php esc_html_e( 'Education', 'sports-player-platform' ); ?></label></th>
				<td><textarea id="spp-coach-education" name="spp_coach_education" class="large-text" rows="3"><?php echo esc_textarea( $education ); ?></textarea></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-career-history"><?php esc_html_e( 'Coaching Career History', 'sports-player-platform' ); ?></label></th>
				<td>
					<textarea id="spp-coach-career-history" name="spp_coach_career_history" class="large-text" rows="5"><?php echo esc_textarea( $career_history ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Include former teams, positions, and seasons. Enter one item per line.', 'sports-player-platform' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-contact-email"><?php esc_html_e( 'Contact Email', 'sports-player-platform' ); ?></label></th>
				<td><input id="spp-coach-contact-email" name="spp_coach_contact_email" type="email" class="regular-text" value="<?php echo esc_attr( $contact_email ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-contact-phone"><?php esc_html_e( 'Contact Phone', 'sports-player-platform' ); ?></label></th>
				<td><input id="spp-coach-contact-phone" name="spp_coach_contact_phone" type="text" class="regular-text" value="<?php echo esc_attr( $contact_phone ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-website"><?php esc_html_e( 'Website / Profile URL', 'sports-player-platform' ); ?></label></th>
				<td><input id="spp-coach-website" name="spp_coach_website" type="url" class="regular-text" value="<?php echo esc_attr( $website ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-video-url"><?php esc_html_e( 'Video Introduction URL', 'sports-player-platform' ); ?></label></th>
				<td>
					<input id="spp-coach-video-url" name="spp_coach_video_url" type="url" class="regular-text" value="<?php echo esc_attr( $video_url ); ?>">
					<p class="description"><?php esc_html_e( 'YouTube, Vimeo, or another public HTTPS introduction video.', 'sports-player-platform' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-booking-url"><?php esc_html_e( 'Booking / Enquiry URL', 'sports-player-platform' ); ?></label></th>
				<td>
					<input id="spp-coach-booking-url" name="spp_coach_booking_url" type="url" class="regular-text" value="<?php echo esc_attr( $booking_url ); ?>">
					<p class="description"><?php esc_html_e( 'Optional external booking page. Leave empty to show a button using the contact details below.', 'sports-player-platform' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="spp-coach-social"><?php esc_html_e( 'Social Profile URLs', 'sports-player-platform' ); ?></label></th>
				<td>
					<textarea id="spp-coach-social" name="spp_coach_social" class="large-text" rows="4"><?php echo esc_textarea( $social ); ?></textarea>
					<p class="description"><?php esc_html_e( 'One complete HTTP or HTTPS URL per line.', 'sports-player-platform' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	public static function save_fields( int $post_id ): void {
		$nonce = $_POST['spp_coach_nonce'] ?? '';
		if ( ! is_string( $nonce ) || ! wp_verify_nonce( wp_unslash( $nonce ), 'spp_coach_experience' ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		$sport = isset( $_POST['spp_coach_sport'] ) && is_string( $_POST['spp_coach_sport'] ) ? sanitize_text_field( wp_unslash( $_POST['spp_coach_sport'] ) ) : '';
		if ( '' === $sport ) {
			delete_post_meta( $post_id, self::META_SPORT );
			delete_post_meta( $post_id, 'sport' );
		} else {
			update_post_meta( $post_id, self::META_SPORT, $sport );
			update_post_meta( $post_id, 'sport', $sport );
		}

		$value = $_POST['spp_coach_years'] ?? null;
		if ( '' === $value ) {
			delete_post_meta( $post_id, self::META_EXPERIENCE );
		} elseif ( is_string( $value ) && preg_match( '/^\d{1,3}$/D', $value ) && (int) $value <= 100 ) {
			update_post_meta( $post_id, self::META_EXPERIENCE, (int) $value );
		}

		$location = isset( $_POST['spp_coach_location'] ) && is_string( $_POST['spp_coach_location'] ) ? sanitize_text_field( wp_unslash( $_POST['spp_coach_location'] ) ) : '';
		if ( '' === $location ) {
			delete_post_meta( $post_id, self::META_LOCATION );
		} else {
			update_post_meta( $post_id, self::META_LOCATION, $location );
		}

		$certifications = isset( $_POST['spp_coach_certifications'] ) && is_string( $_POST['spp_coach_certifications'] ) ? sanitize_textarea_field( wp_unslash( $_POST['spp_coach_certifications'] ) ) : '';
		if ( '' === $certifications ) {
			delete_post_meta( $post_id, self::META_CERTIFICATIONS );
		} else {
			update_post_meta( $post_id, self::META_CERTIFICATIONS, $certifications );
		}

		$email = isset( $_POST['spp_coach_contact_email'] ) && is_string( $_POST['spp_coach_contact_email'] ) ? sanitize_email( wp_unslash( $_POST['spp_coach_contact_email'] ) ) : '';
		if ( '' === $email || ! is_email( $email ) ) {
			delete_post_meta( $post_id, self::META_CONTACT_EMAIL );
		} else {
			update_post_meta( $post_id, self::META_CONTACT_EMAIL, $email );
		}

		$phone = isset( $_POST['spp_coach_contact_phone'] ) && is_string( $_POST['spp_coach_contact_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['spp_coach_contact_phone'] ) ) : '';
		if ( '' === $phone ) {
			delete_post_meta( $post_id, self::META_CONTACT_PHONE );
		} else {
			update_post_meta( $post_id, self::META_CONTACT_PHONE, $phone );
		}

		self::save_linked_account( $post_id );
		self::save_text_meta( $post_id, self::META_ROLE, 'spp_coach_role' );
		self::save_text_meta( $post_id, self::META_ORGANIZATION, 'spp_coach_organization' );
		self::save_text_meta( $post_id, self::META_LEVEL, 'spp_coach_level' );
		self::save_text_meta( $post_id, self::META_AGE_GROUPS, 'spp_coach_age_groups' );
		self::save_text_meta( $post_id, self::META_LANGUAGES, 'spp_coach_languages' );
		self::save_text_meta( $post_id, self::META_AVAILABILITY, 'spp_coach_availability' );
		self::save_text_meta( $post_id, self::META_SPECIALTIES, 'spp_coach_specialties', true );
		self::save_text_meta( $post_id, self::META_AWARDS, 'spp_coach_awards', true );
		self::save_text_meta( $post_id, self::META_PHILOSOPHY, 'spp_coach_philosophy', true );
		self::save_text_meta( $post_id, self::META_PLAYING_BACKGROUND, 'spp_coach_playing_background', true );
		self::save_text_meta( $post_id, self::META_EDUCATION, 'spp_coach_education', true );
		self::save_text_meta( $post_id, self::META_CAREER_HISTORY, 'spp_coach_career_history', true );

		$website = isset( $_POST['spp_coach_website'] ) && is_string( $_POST['spp_coach_website'] )
			? esc_url_raw( wp_unslash( $_POST['spp_coach_website'] ), array( 'http', 'https' ) )
			: '';
		self::store_meta_value( $post_id, self::META_WEBSITE, $website );
		foreach ( array(
			self::META_VIDEO_URL   => 'spp_coach_video_url',
			self::META_BOOKING_URL => 'spp_coach_booking_url',
		) as $meta_key => $input_key ) {
			$url = isset( $_POST[ $input_key ] ) && is_string( $_POST[ $input_key ] )
				? esc_url_raw( wp_unslash( $_POST[ $input_key ] ), array( 'http', 'https' ) )
				: '';
			self::store_meta_value( $post_id, $meta_key, $url );
		}

		$social = isset( $_POST['spp_coach_social'] ) && is_string( $_POST['spp_coach_social'] )
			? sanitize_textarea_field( wp_unslash( $_POST['spp_coach_social'] ) )
			: '';
		$urls = array_filter( array_map(
			static fn ( $url ) => esc_url_raw( trim( $url ), array( 'http', 'https' ) ),
			preg_split( '/\R/', $social, -1, PREG_SPLIT_NO_EMPTY ) ?: array()
		) );
		self::store_meta_value( $post_id, self::META_SOCIAL, implode( "\n", array_unique( $urls ) ) );
	}

	private static function save_text_meta( int $post_id, string $meta_key, string $input_key, bool $multiline = false ): void {
		$raw = $_POST[ $input_key ] ?? '';
		$value = is_string( $raw )
			? ( $multiline ? sanitize_textarea_field( wp_unslash( $raw ) ) : sanitize_text_field( wp_unslash( $raw ) ) )
			: '';
		self::store_meta_value( $post_id, $meta_key, $value );
	}

	private static function store_meta_value( int $post_id, string $meta_key, string $value ): void {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $meta_key );
		} else {
			update_post_meta( $post_id, $meta_key, $value );
		}
	}

	private static function save_linked_account( int $post_id ): void {
		global $wpdb;

		$raw = $_POST['spp_coach_linked_account'] ?? '';
		$user_id = is_string( $raw ) && ctype_digit( $raw ) ? absint( $raw ) : 0;
		$user = $user_id ? get_userdata( $user_id ) : false;
		if ( $user_id && ( ! $user || ! in_array( SPP_Auth::ROLE_COACH, $user->roles, true ) ) ) {
			return;
		}

		$lock = 'spp_coach_account_' . md5( DB_NAME . ':' . $wpdb->prefix );
		if ( (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock ) ) !== 1 ) {
			return;
		}

		try {
			$existing = $user_id ? self::account_profile( $user_id, $post_id ) : null;
			if ( $existing ) {
				return;
			}
			self::store_meta_value( $post_id, self::META_LINKED_ACCOUNT, $user_id ? (string) $user_id : '' );
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
		}
	}

	public static function account_profile( int $user_id, int $exclude_post = 0 ): ?WP_Post {
		if ( $user_id < 1 ) {
			return null;
		}

		$query = array(
			'post_type'      => 'spp_coach_profile',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'post__not_in'   => $exclude_post ? array( $exclude_post ) : array(),
			'posts_per_page' => 1,
			'meta_key'       => self::META_LINKED_ACCOUNT,
			'meta_value'     => $user_id,
		);
		$linked = get_posts( $query );
		if ( $linked ) {
			return $linked[0];
		}

		$authored = get_posts( array(
			'post_type'      => 'spp_coach_profile',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'post__not_in'   => $exclude_post ? array( $exclude_post ) : array(),
			'posts_per_page' => 1,
			'author'         => $user_id,
			'meta_query'     => array(
				'relation' => 'OR',
				array( 'key' => self::META_LINKED_ACCOUNT, 'compare' => 'NOT EXISTS' ),
				array( 'key' => self::META_LINKED_ACCOUNT, 'value' => '' ),
			),
		) );
		return $authored[0] ?? null;
	}
}
