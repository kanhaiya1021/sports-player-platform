<?php
/**
 * Plugin Settings Class
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('SPP_Settings')) {

    final class SPP_Settings {

        private static $instance = null;

        public static function get_instance(): self {
            if (null === self::$instance) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        private function __construct() {
            $this->init_hooks();
        }

        private function init_hooks(): void {
            add_action('admin_menu', [$this, 'add_settings_page']);
            add_action('admin_init', [$this, 'register_settings']);
        }

        public function add_settings_page(): void {
            add_submenu_page(
                'spp-players',
                __('Settings', 'sports-player-platform'),
                __('Settings', 'sports-player-platform'),
                'manage_options',
                'spp-settings',
                [$this, 'render_settings_page']
            );
        }

        public function register_settings(): void {
            register_setting('spp_settings_group', 'spp_settings', [$this, 'sanitize_options']);

            add_settings_section(
                'spp_general_section',
                __('General Settings', 'sports-player-platform'),
                null,
                'spp-settings'
            );

            add_settings_section(
                'spp_pages_section',
                __('Pages', 'sports-player-platform'),
                null,
                'spp-settings'
            );

            $page_labels = [
                'login'          => __('Login Page', 'sports-player-platform'),
                'register'       => __('Register Page', 'sports-player-platform'),
                'reset-password' => __('Reset Password Page', 'sports-player-platform'),
                'dashboard'      => __('Dashboard Page', 'sports-player-platform'),
                'pricing'        => __('Pricing Page', 'sports-player-platform'),
            ];
            foreach (spp_page_mappings() as $path => [$option, $shortcode]) {
                add_settings_field(
                    $option,
                    $page_labels[$path],
                    [$this, 'render_page_selector'],
                    'spp-settings',
                    'spp_pages_section',
                    ['option' => $option, 'shortcode' => $shortcode, 'label_for' => $option]
                );
            }

            add_settings_field(
                'spp_events_provider_url',
                __('Events Provider URL', 'sports-player-platform'),
                [$this, 'render_text_field'],
                'spp-settings',
                'spp_general_section',
                ['option' => 'spp_events_provider_url', 'label' => __('Enter the events URL or embed code endpoint:', 'sports-player-platform')]
            );

            add_settings_field(
                'spp_payments_enabled',
                __('Enable Payments', 'sports-player-platform'),
                [$this, 'render_checkbox_field'],
                'spp-settings',
                'spp_general_section',
                ['option' => 'spp_payments_enabled', 'label' => __('Enable payment functionality:', 'sports-player-platform')]
            );

            add_settings_field(
                'spp_require_email_verification',
                __('Require Email Verification', 'sports-player-platform'),
                [$this, 'render_checkbox_field'],
                'spp-settings',
                'spp_general_section',
                ['option' => 'spp_require_email_verification', 'label' => __('Require new users to verify their email before logging in (enable on live/SMTP sites).', 'sports-player-platform')]
            );

            add_settings_section(
                'spp_payment_section',
                __('Payment Gateways', 'sports-player-platform'),
                [$this, 'render_payment_section_intro'],
                'spp-settings'
            );

            add_settings_field(
                'spp_priority_support_url',
                __('Annual priority support URL', 'sports-player-platform'),
                [$this, 'render_text_field'],
                'spp-settings',
                'spp_payment_section',
                ['option' => 'spp_priority_support_url', 'type' => 'url', 'label' => __('Link to the support page for Annual members.', 'sports-player-platform')]
            );

            add_settings_field(
                'spp_active_gateway',
                __('Active Payment Gateway', 'sports-player-platform'),
                [$this, 'render_select_field'],
                'spp-settings',
                'spp_payment_section',
                ['option' => 'spp_active_gateway', 'options' => ['stripe' => 'Stripe', 'paypal' => 'PayPal']]
            );

            add_settings_field(
                'spp_stripe_publishable_key',
                __('Stripe Publishable Key', 'sports-player-platform'),
                [$this, 'render_text_field'],
                'spp-settings',
                'spp_payment_section',
                ['option' => 'spp_stripe_publishable_key', 'type' => 'text', 'label' => __('pk_test_... or pk_live_...', 'sports-player-platform')]
            );

            add_settings_field(
                'spp_stripe_secret_key',
                __('Stripe Secret Key', 'sports-player-platform'),
                [$this, 'render_text_field'],
                'spp-settings',
                'spp_payment_section',
                ['option' => 'spp_stripe_secret_key', 'type' => 'password', 'label' => __('sk_test_... or sk_live_...', 'sports-player-platform')]
            );

            add_settings_field(
                'spp_stripe_webhook_secret',
                __('Stripe Webhook Secret', 'sports-player-platform'),
                [$this, 'render_text_field'],
                'spp-settings',
                'spp_payment_section',
                ['option' => 'spp_stripe_webhook_secret', 'type' => 'password', 'label' => __('whsec_... (Endpoint: /wp-json/spp/v1/stripe-webhook)', 'sports-player-platform')]
            );

            add_settings_field(
                'spp_paypal_sandbox',
                __('PayPal Sandbox Mode', 'sports-player-platform'),
                [$this, 'render_checkbox_field'],
                'spp-settings',
                'spp_payment_section',
                ['option' => 'spp_paypal_sandbox', 'label' => __('Use PayPal Sandbox for testing', 'sports-player-platform')]
            );

            add_settings_field(
                'spp_paypal_client_id',
                __('PayPal Client ID', 'sports-player-platform'),
                [$this, 'render_text_field'],
                'spp-settings',
                'spp_payment_section',
                ['option' => 'spp_paypal_client_id', 'type' => 'text', 'label' => __('PayPal REST App Client ID', 'sports-player-platform')]
            );

            add_settings_field(
                'spp_paypal_secret',
                __('PayPal Secret', 'sports-player-platform'),
                [$this, 'render_text_field'],
                'spp-settings',
                'spp_payment_section',
                ['option' => 'spp_paypal_secret', 'type' => 'password', 'label' => __('PayPal REST App Secret', 'sports-player-platform')]
            );

            $paypal_fields = [
                'spp_paypal_webhook_id' => [__('PayPal Webhook ID', 'sports-player-platform'), __('Register the endpoint at /wp-json/spp/v1/paypal-webhook.', 'sports-player-platform')],
                'spp_paypal_monthly_plan_id' => [__('PayPal Monthly Plan ID', 'sports-player-platform'), __('Active recurring USD 29 monthly plan.', 'sports-player-platform')],
                'spp_paypal_annual_plan_id' => [__('PayPal Annual Plan ID', 'sports-player-platform'), __('Active recurring USD 249 annual plan.', 'sports-player-platform')],
            ];
            foreach ($paypal_fields as $option => [$title, $description]) {
                add_settings_field($option, $title, [$this, 'render_text_field'], 'spp-settings', 'spp_payment_section', [
                    'option' => $option,
                    'label' => $description,
                ]);
            }

            // ---- Real-Time WebSocket Messaging Section ----
            add_settings_section(
                'spp_websocket_section',
                __('Real-Time Messaging (WebSocket)', 'sports-player-platform'),
                [$this, 'render_websocket_section_intro'],
                'spp-settings'
            );

            add_settings_field(
                'spp_ws_enabled',
                __('Enable WebSocket', 'sports-player-platform'),
                [$this, 'render_checkbox_field'],
                'spp-settings',
                'spp_websocket_section',
                ['option' => 'spp_ws_enabled', 'label' => __('Enable real-time push messaging via a WebSocket server.', 'sports-player-platform')]
            );

            add_settings_field(
                'spp_ws_url',
                __('WebSocket Server URL', 'sports-player-platform'),
                [$this, 'render_text_field'],
                'spp-settings',
                'spp_websocket_section',
                ['option' => 'spp_ws_url', 'type' => 'url', 'label' => __('e.g. wss://realtime.example.com or ws://localhost:8080', 'sports-player-platform')]
            );

            add_settings_field(
                'spp_ws_secret',
                __('Shared HMAC Secret', 'sports-player-platform'),
                [$this, 'render_text_field'],
                'spp-settings',
                'spp_websocket_section',
                ['option' => 'spp_ws_secret', 'type' => 'password', 'label' => __('Shared secret used to sign auth tokens and webhook calls. Must match SPP_WS_SECRET on the WebSocket server.', 'sports-player-platform')]
            );
        }

        public function sanitize_options($options): array {
            $saved = (array) get_option('spp_settings', []);
            if (!is_array($options)) {
                return $saved;
            }

            $sanitized = $saved;
            foreach (spp_page_mappings() as [$key, $shortcode]) {
                if (!array_key_exists($key, $options)) {
                    continue;
                }
                $value = $options[$key];
                if ((is_string($value) || is_int($value)) && ctype_digit((string) $value)) {
                    $id = (int) $value;
                    if ($id === 0 || spp_is_mappable_page(get_post($id), $shortcode)) {
                        $sanitized[$key] = $id;
                        continue;
                    }
                }

                add_settings_error(
                    'spp_settings',
                    'invalid-' . $key,
                    sprintf(__('Select a published, non-password-protected page containing [%s]. The previous selection was kept.', 'sports-player-platform'), $shortcode)
                );
            }

            foreach (['spp_payments_enabled', 'spp_paypal_sandbox', 'spp_require_email_verification', 'spp_ws_enabled'] as $key) {
                if (array_key_exists($key, $options)) {
                    if (in_array($options[$key], [1, '1', true], true)) {
                        $sanitized[$key] = 1;
                    } else {
                        unset($sanitized[$key]);
                    }
                }
            }

            if (isset($options['spp_events_provider_url']) && is_string($options['spp_events_provider_url'])) {
                $sanitized['spp_events_provider_url'] = esc_url_raw($options['spp_events_provider_url']);
            }
            if (isset($options['spp_active_gateway'])) {
                $sanitized['spp_active_gateway'] = in_array($options['spp_active_gateway'], ['stripe', 'paypal'], true)
                    ? $options['spp_active_gateway']
                    : 'stripe';
            }

            if (isset($options['spp_priority_support_url']) && is_string($options['spp_priority_support_url'])) {
                $sanitized['spp_priority_support_url'] = esc_url_raw($options['spp_priority_support_url'], ['https', 'http']);
            }

            $payment_secrets = ['spp_stripe_secret_key', 'spp_stripe_webhook_secret', 'spp_paypal_secret'];
            foreach ([
                'spp_stripe_publishable_key', 'spp_stripe_secret_key', 'spp_stripe_webhook_secret',
                'spp_paypal_client_id', 'spp_paypal_secret', 'spp_paypal_webhook_id',
                'spp_paypal_monthly_plan_id', 'spp_paypal_annual_plan_id',
            ] as $key) {
                if (isset($options[$key]) && is_string($options[$key])
                    && (!in_array($key, $payment_secrets, true) || trim($options[$key]) !== '')) {
                    $sanitized[$key] = sanitize_text_field($options[$key]);
                }
            }

            // WebSocket settings.
            if (isset($options['spp_ws_url']) && is_string($options['spp_ws_url'])) {
                $sanitized['spp_ws_url'] = esc_url_raw($options['spp_ws_url'], ['ws', 'wss']);
            }
            if (isset($options['spp_ws_secret']) && '' !== trim((string) $options['spp_ws_secret'])) {
                $sanitized['spp_ws_secret'] = sanitize_text_field($options['spp_ws_secret']);
            } elseif (!empty($saved['spp_ws_secret'])) {
                // Preserve existing secret when field is submitted blank (password field UX).
                $sanitized['spp_ws_secret'] = $saved['spp_ws_secret'];
            }

            return $sanitized;
        }

        public function render_settings_page(): void {
            ?>
            <div class="wrap">
                <h1><?php esc_html_e('Sports Player Platform Settings', 'sports-player-platform'); ?></h1>

                <?php settings_errors(); ?>

                <form method="post" action="options.php">
                    <?php
                    settings_fields('spp_settings_group');
                    do_settings_sections('spp-settings');
                    submit_button();
                    ?>
                </form>
            </div>
            <?php
        }

        public function render_websocket_section_intro(): void {
            echo '<p>' . esc_html__('Connect a standalone WebSocket server (see ws-server/ in the plugin) to push new messages and notifications in real time. When disabled or unreachable, the dashboard falls back to 5-second AJAX polling.', 'sports-player-platform') . '</p>';
        }

        /**
         * Show this installation's webhook destinations in either permalink mode.
         */
        public function render_payment_section_intro(): void {
            ?>
            <p><?php esc_html_e('Register these endpoints with each provider you use. Existing subscriptions continue billing through their original provider.', 'sports-player-platform'); ?></p>
            <ul>
                <li><?php esc_html_e('Stripe webhook', 'sports-player-platform'); ?> <code><?php echo esc_html(rest_url('spp/v1/stripe-webhook')); ?></code></li>
                <li><?php esc_html_e('PayPal webhook', 'sports-player-platform'); ?> <code><?php echo esc_html(rest_url('spp/v1/paypal-webhook')); ?></code></li>
            </ul>
            <?php
        }

        public function render_text_field(array $args): void {
            $option   = $args['option'] ?? '';
            $label    = $args['label'] ?? '';
            $type     = $args['type'] ?? 'url';
            $settings = get_option('spp_settings', []);
            $value    = $type === 'password' ? '' : ($settings[$option] ?? '');
            if ($type === 'password' && !empty($settings[$option])) {
                $label .= ' ' . __('A value is stored. Leave blank to keep it.', 'sports-player-platform');
            }
            ?>
            <input type="<?php echo esc_attr($type); ?>" name="spp_settings[<?php echo esc_attr($option); ?>]" id="<?php echo esc_attr($option); ?>" value="<?php echo esc_attr($value); ?>" class="regular-text" />
            <?php if ($label): ?>
                <p class="description"><?php echo esc_html($label); ?></p>
            <?php endif; ?>
            <?php
        }

        public function render_select_field(array $args): void {
            $option   = $args['option'] ?? '';
            $options  = $args['options'] ?? [];
            $settings = get_option('spp_settings', []);
            $value    = $settings[$option] ?? '';
            ?>
            <select name="spp_settings[<?php echo esc_attr($option); ?>]" id="<?php echo esc_attr($option); ?>">
                <?php foreach ($options as $val => $text): ?>
                    <option value="<?php echo esc_attr($val); ?>" <?php selected($value, $val); ?>>
                        <?php echo esc_html($text); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php
        }

        public function render_checkbox_field(array $args): void {
            $option   = $args['option'] ?? '';
            $label    = $args['label'] ?? '';
            $settings = get_option('spp_settings', []);
            $value    = !empty($settings[$option]);
            ?>
            <input type="hidden" name="spp_settings[<?php echo esc_attr($option); ?>]" value="0">
            <label for="<?php echo esc_attr($option); ?>">
                <input type="checkbox" name="spp_settings[<?php echo esc_attr($option); ?>]" id="<?php echo esc_attr($option); ?>" value="1" <?php checked($value, true, true); ?> />
                <?php echo esc_html($label); ?>
            </label>
            <?php
        }

        public function render_textarea_field(array $args): void {
            $option   = $args['option'] ?? '';
            $label    = $args['label'] ?? '';
            $settings = get_option('spp_settings', []);
            $value    = $settings[$option] ?? '';
            ?>
            <textarea name="spp_settings[<?php echo esc_attr($option); ?>]" id="<?php echo esc_attr($option); ?>" rows="5" class="large-text"><?php echo esc_textarea($value); ?></textarea>
            <p class="description"><?php echo esc_html($label); ?> Example: Monthly|$29.00|30 days</p>
            <?php
        }

        public function render_page_selector(array $args): void {
            static $pages;
            if ($pages === null) {
                $pages = get_posts([
                    'post_type'      => 'page',
                    'post_status'    => 'publish',
                    'has_password'   => false,
                    'posts_per_page' => -1,
                    'orderby'        => ['title' => 'ASC', 'ID' => 'ASC'],
                ]);
            }

            $key = $args['option'];
            $shortcode = $args['shortcode'];
            $settings = get_option('spp_settings', []);
            $current = $settings[$key] ?? 0;
            $current = is_scalar($current) ? (int) $current : 0;
            ?>
            <select name="spp_settings[<?php echo esc_attr($key); ?>]" id="<?php echo esc_attr($key); ?>" class="regular-text">
                <option value="0"><?php esc_html_e('Use default page', 'sports-player-platform'); ?></option>
                <?php foreach ($pages as $page): ?>
                    <?php if (spp_is_mappable_page($page, $shortcode)): ?>
                        <option value="<?php echo esc_attr($page->ID); ?>" <?php selected($current, $page->ID); ?>><?php echo esc_html(get_the_title($page)); ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <p class="description"><?php echo esc_html(sprintf(__('Required shortcode: [%s]', 'sports-player-platform'), $shortcode)); ?></p>
            <?php
        }
    }
}
