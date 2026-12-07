<?php
/**
 * Shared membership pricing settings.
 *
 * @package Sports_Player_Platform
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the Players → Pricing screen and sanitize the shared plan option.
 */
final class SPP_Pricing_Settings {
	/**
	 * Registered settings service.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;
	private string $settings_page_hook = '';

	/**
	 * Get the registered service.
	 *
	 * @return self
	 */
	public static function get_instance(): self {
		return self::$instance ??= new self();
	}

	/**
	 * Register admin hooks.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Add the screen below Players.
	 */
	public function add_settings_page(): void {
		$hook = add_submenu_page(
			'spp-players',
			__( 'Pricing', 'sports-player-platform' ),
			__( 'Pricing', 'sports-player-platform' ),
			'manage_options',
			'spp-pricing',
			array( $this, 'render_settings_page' )
		);
		$this->settings_page_hook = is_string( $hook ) ? $hook : '';
	}

	/**
	 * Load admin-only styles for the Pricing settings page.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( string $hook ): void {
		if ( $this->settings_page_hook === '' || $hook !== $this->settings_page_hook ) {
			return;
		}

		wp_enqueue_style(
			'spp-pricing-admin',
			SPP_PLUGIN_URL . 'assets/css/admin-pricing.css',
			array(),
			(string) filemtime( SPP_PLUGIN_DIR . 'assets/css/admin-pricing.css' )
		);
		wp_enqueue_script(
			'spp-pricing-admin',
			SPP_PLUGIN_URL . 'assets/js/admin-pricing.js',
			array(),
			(string) filemtime( SPP_PLUGIN_DIR . 'assets/js/admin-pricing.js' ),
			true
		);
	}

	/**
	 * Register the shared plan option with the WordPress Settings API.
	 */
	public function register_settings(): void {
		register_setting(
			'spp_pricing_group',
			'spp_pricing',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_plans' ),
				'default'           => array(),
			)
		);

		add_settings_section(
			'spp_pricing_plans_section',
			__( 'Plan details', 'sports-player-platform' ),
			array( $this, 'render_section_intro' ),
			'spp-pricing'
		);

		add_settings_field(
			'spp_pricing_featured',
			__( 'Featured plan', 'sports-player-platform' ),
			array( $this, 'render_featured_field' ),
			'spp-pricing',
			'spp_pricing_plans_section',
			array(
				'class' => 'spp-pricing-settings-row spp-pricing-tab-general',
			)
		);

		foreach ( SPP_Pricing::get_plans() as $plan_id => $plan ) {
			add_settings_field(
				'spp_pricing_plan_' . $plan_id,
				$plan['name'],
				array( $this, 'render_plan_fields' ),
				'spp-pricing',
				'spp_pricing_plans_section',
				array(
					'plan_id' => $plan_id,
					'class'   => 'spp-pricing-settings-row spp-pricing-tab-plan spp-pricing-tab-plan-' . sanitize_html_class( $plan_id ),
				)
			);
		}
	}

	/**
	 * Explain how the shared plans are used.
	 */
	public function render_section_intro(): void {
		echo '<p>' . esc_html__( 'These plans render both the homepage pricing section and the [spp_pricing_table] page. The same amounts are passed to checkout, so keep matching PayPal recurring plan amounts and billing periods in Settings → Payment Gateways.', 'sports-player-platform' ) . '</p>';
	}

	/**
	 * Render the single featured-plan choice.
	 */
	public function render_featured_field( array $args = array() ): void {
		$plans    = SPP_Pricing::get_plans();
		$featured = '';
		foreach ( $plans as $plan_id => $plan ) {
			if ( ! empty( $plan['popular'] ) ) {
				$featured = $plan_id;
				break;
			}
		}
		?>
		<fieldset class="spp-pricing-featured-fieldset">
			<legend class="screen-reader-text"><?php esc_html_e( 'Featured plan', 'sports-player-platform' ); ?></legend>
			<p>
				<label>
					<input type="radio" name="spp_pricing[featured]" value="" <?php checked( '', $featured ); ?>>
					<?php esc_html_e( 'None', 'sports-player-platform' ); ?>
				</label>
			</p>
			<?php foreach ( $plans as $plan_id => $plan ) : ?>
				<p>
					<label>
						<input type="radio" name="spp_pricing[featured]" value="<?php echo esc_attr( $plan_id ); ?>" <?php checked( $plan_id, $featured ); ?>>
						<?php echo esc_html( $plan['name'] ); ?>
					</label>
				</p>
			<?php endforeach; ?>
			<p class="description"><?php esc_html_e( 'Marked “Most Popular” on the pricing page and highlighted on the homepage.', 'sports-player-platform' ); ?></p>
		</fieldset>
		<?php
	}

	/**
	 * Render editable fields for one plan.
	 *
	 * @param array $args Settings field arguments.
	 */
	public function render_plan_fields( array $args ): void {
		$plan_id = isset( $args['plan_id'] ) ? sanitize_key( $args['plan_id'] ) : '';
		$plans   = SPP_Pricing::get_plans();
		if ( ! isset( $plans[ $plan_id ] ) ) {
			return;
		}

		$plan     = $plans[ $plan_id ];
		$name     = 'spp_pricing[plans][' . $plan_id . ']';
		$field_id = 'spp-pricing-' . $plan_id . '-';
		?>
		<div class="spp-pricing-plan-fields">
			<h3 class="spp-pricing-plan-title"><?php echo esc_html( $plan['name'] ); ?></h3>
			<p class="spp-pricing-field">
				<label for="<?php echo esc_attr( $field_id . 'name' ); ?>"><strong><?php esc_html_e( 'Plan name', 'sports-player-platform' ); ?></strong></label><br>
				<input type="text" class="regular-text" id="<?php echo esc_attr( $field_id . 'name' ); ?>" name="<?php echo esc_attr( $name . '[name]' ); ?>" value="<?php echo esc_attr( $plan['name'] ); ?>" required>
			</p>
			<p class="spp-pricing-field">
				<label for="<?php echo esc_attr( $field_id . 'price' ); ?>"><strong><?php esc_html_e( 'Price (USD)', 'sports-player-platform' ); ?></strong></label><br>
				<input type="number" class="small-text" id="<?php echo esc_attr( $field_id . 'price' ); ?>" name="<?php echo esc_attr( $name . '[price]' ); ?>" value="<?php echo esc_attr( (string) $plan['price'] ); ?>" min="0" step="0.01" inputmode="decimal" <?php echo 'free' === $plan_id ? 'readonly' : ''; ?> required>
			</p>
			<p class="spp-pricing-field">
				<label for="<?php echo esc_attr( $field_id . 'interval-label' ); ?>"><strong><?php esc_html_e( 'Billing period label', 'sports-player-platform' ); ?></strong></label><br>
				<input type="text" class="regular-text" id="<?php echo esc_attr( $field_id . 'interval-label' ); ?>" name="<?php echo esc_attr( $name . '[interval_label]' ); ?>" value="<?php echo esc_attr( $plan['interval_label'] ); ?>" aria-describedby="<?php echo esc_attr( $field_id . 'interval-help' ); ?>" required>
				<span class="description" id="<?php echo esc_attr( $field_id . 'interval-help' ); ?>"><?php esc_html_e( 'Displayed after the price. Gateway recurrence remains controlled by the payment provider plan.', 'sports-player-platform' ); ?></span>
			</p>
			<p class="spp-pricing-field spp-pricing-field--full">
				<label for="<?php echo esc_attr( $field_id . 'description' ); ?>"><strong><?php esc_html_e( 'Short description', 'sports-player-platform' ); ?></strong></label><br>
				<textarea class="large-text" rows="2" id="<?php echo esc_attr( $field_id . 'description' ); ?>" name="<?php echo esc_attr( $name . '[description]' ); ?>"><?php echo esc_textarea( $plan['description'] ); ?></textarea>
			</p>
			<p class="spp-pricing-field spp-pricing-field--full">
				<label for="<?php echo esc_attr( $field_id . 'features' ); ?>"><strong><?php esc_html_e( 'Features', 'sports-player-platform' ); ?></strong></label><br>
				<textarea class="large-text" rows="5" id="<?php echo esc_attr( $field_id . 'features' ); ?>" name="<?php echo esc_attr( $name . '[features]' ); ?>" aria-describedby="<?php echo esc_attr( $field_id . 'features-help' ); ?>"><?php echo esc_textarea( implode( "\n", $plan['features'] ) ); ?></textarea>
				<span class="description" id="<?php echo esc_attr( $field_id . 'features-help' ); ?>"><?php esc_html_e( 'One feature per line. Blank lines are ignored.', 'sports-player-platform' ); ?></span>
			</p>
			<p class="spp-pricing-field">
				<label for="<?php echo esc_attr( $field_id . 'cta' ); ?>"><strong><?php esc_html_e( 'Button text', 'sports-player-platform' ); ?></strong></label><br>
				<input type="text" class="regular-text" id="<?php echo esc_attr( $field_id . 'cta' ); ?>" name="<?php echo esc_attr( $name . '[cta]' ); ?>" value="<?php echo esc_attr( $plan['cta'] ); ?>" required>
			</p>
		</div>
		<?php
	}

	/**
	 * Validate plan fields without discarding the current valid values.
	 *
	 * @param mixed $input Submitted option.
	 * @return array
	 */
	public function sanitize_plans( $input ): array {
		$current = SPP_Pricing::get_plans();
		$input   = is_array( $input ) ? $input : array();
		$rows    = isset( $input['plans'] ) && is_array( $input['plans'] ) ? $input['plans'] : array();

		$featured = '';
		foreach ( $current as $plan_id => $plan ) {
			if ( ! empty( $plan['popular'] ) ) {
				$featured = $plan_id;
				break;
			}
		}
		if ( array_key_exists( 'featured', $input ) ) {
			$candidate = is_string( $input['featured'] ) ? sanitize_key( wp_unslash( $input['featured'] ) ) : '';
			if ( '' === $candidate || isset( $current[ $candidate ] ) ) {
				$featured = $candidate;
			} else {
				add_settings_error( 'spp_pricing', 'invalid-featured-plan', __( 'The selected featured plan was not recognised. The previous choice was kept.', 'sports-player-platform' ) );
			}
		}

		$sanitized = array(
			'featured' => $featured,
			'plans'    => array(),
		);

		foreach ( $current as $plan_id => $plan ) {
			$row = isset( $rows[ $plan_id ] ) && is_array( $rows[ $plan_id ] ) ? $rows[ $plan_id ] : array();

			$name = isset( $row['name'] ) && is_string( $row['name'] )
				? sanitize_text_field( wp_unslash( $row['name'] ) )
				: $plan['name'];
			if ( '' === trim( $name ) ) {
				add_settings_error(
					'spp_pricing',
					'invalid-name-' . $plan_id,
					sprintf( __( '%s plan: enter a plan name. The previous value was kept.', 'sports-player-platform' ), $plan['name'] )
				);
				$name = $plan['name'];
			}

			$price = (float) $plan['price'];
			if ( array_key_exists( 'price', $row ) ) {
				$raw_price = is_string( $row['price'] ) || is_int( $row['price'] ) || is_float( $row['price'] )
					? trim( (string) wp_unslash( $row['price'] ) )
					: '';
				if ( is_numeric( $raw_price ) && is_finite( (float) $raw_price ) && (float) $raw_price >= 0 ) {
					$price = round( (float) $raw_price, 2 );
				} else {
					add_settings_error(
						'spp_pricing',
						'invalid-price-' . $plan_id,
						sprintf( __( '%s plan: enter a price of zero or more. The previous value was kept.', 'sports-player-platform' ), $name )
					);
				}
			}

			if ( 'free' === $plan_id && 0.0 !== $price ) {
				add_settings_error( 'spp_pricing', 'invalid-free-price', __( 'The Free plan price must be zero.', 'sports-player-platform' ) );
				$price = 0.0;
			}

			$interval_label = isset( $row['interval_label'] ) && is_string( $row['interval_label'] )
				? sanitize_text_field( wp_unslash( $row['interval_label'] ) )
				: $plan['interval_label'];
			if ( '' === trim( $interval_label ) ) {
				add_settings_error(
					'spp_pricing',
					'invalid-interval-' . $plan_id,
					sprintf( __( '%s plan: enter a billing period label. The previous value was kept.', 'sports-player-platform' ), $name )
				);
				$interval_label = $plan['interval_label'];
			}

			$description = isset( $row['description'] ) && is_string( $row['description'] )
				? sanitize_textarea_field( wp_unslash( $row['description'] ) )
				: $plan['description'];

			$features = $plan['features'];
			if ( isset( $row['features'] ) && ( is_string( $row['features'] ) || is_array( $row['features'] ) ) ) {
				$features = array();
				$lines    = is_array( $row['features'] )
					? $row['features']
					: preg_split( '/\r\n|\r|\n/', wp_unslash( $row['features'] ) );
				foreach ( array_slice( is_array( $lines ) ? $lines : array(), 0, 50 ) as $line ) {
					if ( ! is_scalar( $line ) ) {
						continue;
					}
					$line = sanitize_text_field( wp_unslash( (string) $line ) );
					if ( '' !== trim( $line ) ) {
						$features[] = $line;
					}
				}
			}

			$cta = isset( $row['cta'] ) && is_string( $row['cta'] )
				? sanitize_text_field( wp_unslash( $row['cta'] ) )
				: $plan['cta'];
			if ( '' === trim( $cta ) ) {
				add_settings_error(
					'spp_pricing',
					'invalid-cta-' . $plan_id,
					sprintf( __( '%s plan: enter button text. The previous value was kept.', 'sports-player-platform' ), $name )
				);
				$cta = $plan['cta'];
			}

			$sanitized['plans'][ $plan_id ] = array(
				'name'           => $name,
				'price'          => $price,
				'interval_label' => $interval_label,
				'description'    => $description,
				'features'       => $features,
				'cta'            => $cta,
			);
		}

		return $sanitized;
	}

	/**
	 * Render the settings form.
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage pricing.', 'sports-player-platform' ), '', array( 'response' => 403 ) );
		}
		$plans            = SPP_Pricing::get_plans();
		$featured_plan_id = '';
		foreach ( $plans as $plan_id => $plan ) {
			if ( ! empty( $plan['popular'] ) ) {
				$featured_plan_id = $plan_id;
				break;
			}
		}
		$featured_plan_label = $featured_plan_id && isset( $plans[ $featured_plan_id ]['name'] ) ? $plans[ $featured_plan_id ]['name'] : __( 'None', 'sports-player-platform' );
		?>
		<div class="wrap spp-pricing-admin-page">
			<section class="spp-pricing-admin-hero">
				<h1><?php esc_html_e( 'Pricing', 'sports-player-platform' ); ?></h1>
				<p class="description spp-pricing-admin-intro"><?php esc_html_e( 'Update the shared pricing catalogue used in the homepage and pricing page cards.', 'sports-player-platform' ); ?></p>
				<div class="spp-pricing-admin-kpis">
					<div class="spp-pricing-admin-kpi">
						<span class="spp-pricing-admin-kpi__label"><?php esc_html_e( 'Total plans', 'sports-player-platform' ); ?></span>
						<strong class="spp-pricing-admin-kpi__value"><?php echo esc_html( (string) count( $plans ) ); ?></strong>
					</div>
					<div class="spp-pricing-admin-kpi">
						<span class="spp-pricing-admin-kpi__label"><?php esc_html_e( 'Featured plan', 'sports-player-platform' ); ?></span>
						<strong class="spp-pricing-admin-kpi__value"><?php echo esc_html( $featured_plan_label ); ?></strong>
					</div>
				</div>
			</section>

			<section class="spp-pricing-admin-surface">
				<nav class="nav-tab-wrapper wp-clearfix spp-pricing-tabs" aria-label="<?php esc_attr_e( 'Pricing editor tabs', 'sports-player-platform' ); ?>">
					<a href="#tab-all" class="nav-tab nav-tab-active" data-spp-pricing-tab="all"><?php esc_html_e( 'All', 'sports-player-platform' ); ?></a>
					<a href="#tab-general" class="nav-tab" data-spp-pricing-tab="general"><?php esc_html_e( 'Featured', 'sports-player-platform' ); ?></a>
					<?php foreach ( $plans as $plan_id => $plan ) : ?>
						<a href="#tab-<?php echo esc_attr( 'plan-' . $plan_id ); ?>" class="nav-tab" data-spp-pricing-tab="<?php echo esc_attr( 'plan-' . $plan_id ); ?>"><?php echo esc_html( $plan['name'] ); ?></a>
					<?php endforeach; ?>
				</nav>
				<?php settings_errors(); ?>
				<form method="post" action="options.php" class="spp-pricing-admin-form">
					<?php
					settings_fields( 'spp_pricing_group' );
					do_settings_sections( 'spp-pricing' );
					submit_button( __( 'Save plans', 'sports-player-platform' ) );
					?>
				</form>
			</section>
		</div>
		<?php
	}
}
