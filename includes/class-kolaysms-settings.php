<?php
/**
 * KolaySMS Settings class.
 *
 * @package KolaySMS_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class KolaySMS_Settings
 */
class KolaySMS_Settings {

	/**
	 * Settings array.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->settings = array_replace_recursive( self::defaults(), wp_parse_args( get_option( 'kolaysms_settings', array() ) ) );
	}

	/**
	 * Get default settings values.
	 *
	 * @return array
	 */
	public static function defaults() {
		$customer_default = __( '{site_name}: Order #{order_id} is now {status}. Total: {total}.', 'kolaysms-for-woocommerce' );
		$admin_default    = __( 'New order #{order_id} from {customer_name}. Total: {total}.', 'kolaysms-for-woocommerce' );
		$otp_default      = __( '{site_name}: your verification code is {code}. It is valid for {minutes} minutes.', 'kolaysms-for-woocommerce' );

		return array(
			'token'              => '',
			'enable_customer'    => 'yes',
			'enable_admin'       => 'no',
			'admin_phone'        => '',
			'statuses'           => array(
				'processing' => array(
					'enabled'  => 'yes',
					'template' => $customer_default,
				),
				'completed'  => array(
					'enabled'  => 'yes',
					'template' => $customer_default,
				),
				'on-hold'    => array(
					'enabled'  => 'no',
					'template' => $customer_default,
				),
				'cancelled'  => array(
					'enabled'  => 'no',
					'template' => $customer_default,
				),
				'refunded'   => array(
					'enabled'  => 'no',
					'template' => $customer_default,
				),
			),
			'admin_template'     => $admin_default,
			'otp_registration'   => 'no',
			'otp_checkout'       => 'no',
			'otp_template'       => $otp_default,
			'otp_expiry'         => 300,
			'otp_cooldown'       => 60,
			'otp_max_sends'      => 5,
			'otp_max_attempts'   => 5,
			'ascii_mode'         => 'yes',
			'log_enabled'        => 'yes',
			'log_retention_days' => 30,
		);
	}

	/**
	 * Get all settings merged with defaults.
	 *
	 * @return array
	 */
	public function all() {
		return $this->settings;
	}

	/**
	 * Get a specific setting.
	 *
	 * @param string $key    Setting key.
	 * @param mixed  $fallback Value returned if the key does not exist.
	 * @return mixed
	 */
	public function get( $key, $fallback = null ) {
		if ( isset( $this->settings[ $key ] ) ) {
			return $this->settings[ $key ];
		}

		if ( array_key_exists( $key, self::defaults() ) ) {
			return self::defaults()[ $key ];
		}

		return $fallback;
	}

	/**
	 * Get status configuration.
	 *
	 * @param string $slug Status slug without wc- prefix.
	 * @return array
	 */
	public function get_status_config( $slug ) {
		$defaults        = self::defaults();
		$generic_default = $defaults['statuses']['processing']['template']; // Generic fallback.

		$statuses = $this->get( 'statuses', array() );

		if ( isset( $statuses[ $slug ] ) ) {
			$config = $statuses[ $slug ];
			// Ensure enabled and template keys exist.
			if ( ! isset( $config['enabled'] ) ) {
				$config['enabled'] = 'no';
			}
			if ( ! isset( $config['template'] ) || empty( $config['template'] ) ) {
				$config['template'] = $generic_default;
			}
			return $config;
		}

		// Unknown status default.
		return array(
			'enabled'  => 'no',
			'template' => $generic_default,
		);
	}

	/**
	 * Sanitize settings input.
	 *
	 * @param mixed $input Raw input from form.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();

		$defaults = self::defaults();
		$stored   = get_option( 'kolaysms_settings', array() );
		$old      = is_array( $stored ) ? $stored : array();

		// Token: keep old if empty in new input.
		$new_token = isset( $input['token'] ) ? sanitize_text_field( $input['token'] ) : '';
		if ( empty( $new_token ) ) {
			$new_token = isset( $old['token'] ) ? $old['token'] : '';
		}

		$normalized_input = array();

		// Simple fields.
		$normalized_input['token'] = $new_token;

		// Toggles.
		$normalized_input['enable_customer'] = self::toggle( isset( $input['enable_customer'] ) ? $input['enable_customer'] : '' );
		$normalized_input['enable_admin']    = self::toggle( isset( $input['enable_admin'] ) ? $input['enable_admin'] : '' );

		// Admin Phone.
		$raw_admin_phone                 = isset( $input['admin_phone'] ) ? $input['admin_phone'] : '';
		$normalized_input['admin_phone'] = KolaySMS_Phone::normalize( $raw_admin_phone );

		// Statuses.
		$statuses_input      = isset( $input['statuses'] ) && is_array( $input['statuses'] ) ? $input['statuses'] : array();
		$normalized_statuses = array();

		foreach ( $statuses_input as $slug => $config ) {
			$slug = sanitize_key( $slug );
			if ( empty( $slug ) ) {
				continue;
			}

			$enabled  = self::toggle( isset( $config['enabled'] ) ? $config['enabled'] : '' );
			$template = isset( $config['template'] ) ? sanitize_textarea_field( $config['template'] ) : '';
			$template = mb_substr( $template, 0, 480 );

			$normalized_statuses[ $slug ] = array(
				'enabled'  => $enabled,
				'template' => $template,
			);
		}

		$normalized_input['statuses'] = $normalized_statuses;

		// Admin template.
		$admin_template                     = isset( $input['admin_template'] ) ? sanitize_textarea_field( $input['admin_template'] ) : '';
		$admin_template                     = mb_substr( $admin_template, 0, 480 );
		$normalized_input['admin_template'] = '' !== $admin_template ? $admin_template : $defaults['admin_template'];

		// OTP Settings.
		$normalized_input['otp_registration'] = self::toggle( isset( $input['otp_registration'] ) ? $input['otp_registration'] : '' );
		$normalized_input['otp_checkout']     = self::toggle( isset( $input['otp_checkout'] ) ? $input['otp_checkout'] : '' );

		$otp_template                     = isset( $input['otp_template'] ) ? sanitize_textarea_field( $input['otp_template'] ) : '';
		$otp_template                     = mb_substr( $otp_template, 0, 480 );
		$normalized_input['otp_template'] = '' !== $otp_template ? $otp_template : $defaults['otp_template'];

		// Integers with clamping.
		$expiry                         = isset( $input['otp_expiry'] ) ? (int) $input['otp_expiry'] : 300;
		$normalized_input['otp_expiry'] = max( 60, min( 1800, $expiry ) );

		$cooldown                         = isset( $input['otp_cooldown'] ) ? (int) $input['otp_cooldown'] : 60;
		$normalized_input['otp_cooldown'] = max( 30, min( 600, $cooldown ) );

		$max_sends                         = isset( $input['otp_max_sends'] ) ? (int) $input['otp_max_sends'] : 5;
		$normalized_input['otp_max_sends'] = max( 1, min( 20, $max_sends ) );

		$max_attempts                         = isset( $input['otp_max_attempts'] ) ? (int) $input['otp_max_attempts'] : 5;
		$normalized_input['otp_max_attempts'] = max( 1, min( 10, $max_attempts ) );

		// Advanced.
		$normalized_input['ascii_mode']  = self::toggle( isset( $input['ascii_mode'] ) ? $input['ascii_mode'] : '' );
		$normalized_input['log_enabled'] = self::toggle( isset( $input['log_enabled'] ) ? $input['log_enabled'] : '' );

		$retention                              = isset( $input['log_retention_days'] ) ? (int) $input['log_retention_days'] : 30;
		$normalized_input['log_retention_days'] = max( 0, min( 365, $retention ) );

		return $normalized_input;
	}

	/**
	 * Normalise a checkbox-like value to 'yes' or 'no'.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function toggle( $value ) {
		return in_array( $value, array( 'yes', 'on', 'true', '1', 1, true ), true ) ? 'yes' : 'no';
	}

	/**
	 * Get default template for a status.
	 *
	 * @param string $slug Status slug.
	 * @return string
	 */
	public static function default_template( $slug ) {
		$defaults = self::defaults();

		if ( isset( $defaults['statuses'][ $slug ]['template'] ) ) {
			return $defaults['statuses'][ $slug ]['template'];
		}

		// Fall back to processing template or generic.
		if ( isset( $defaults['statuses']['processing']['template'] ) ) {
			return $defaults['statuses']['processing']['template'];
		}

		return $defaults['admin_template']; // Arbitrary fallback, though customer default is better.
	}
}
