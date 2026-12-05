<?php
/**
 * Front-end OTP phone verification for WooCommerce registration and (classic) checkout.
 *
 * @package KolaySMS_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires the reusable KolaySMS_OTP service into WooCommerce forms.
 */
class KolaySMS_Verification {

	/**
	 * Settings.
	 *
	 * @var KolaySMS_Settings
	 */
	private $settings;

	/**
	 * OTP service.
	 *
	 * @var KolaySMS_OTP
	 */
	private $otp;

	/**
	 * Constructor.
	 *
	 * @param KolaySMS_Settings $settings Settings.
	 * @param KolaySMS_OTP      $otp      OTP service.
	 */
	public function __construct( KolaySMS_Settings $settings, KolaySMS_OTP $otp ) {
		$this->settings = $settings;
		$this->otp      = $otp;
	}

	/**
	 * Register hooks (only when at least one OTP option is enabled).
	 *
	 * @return void
	 */
	public function register() {
		$registration = 'yes' === $this->settings->get( 'otp_registration' );
		$checkout     = 'yes' === $this->settings->get( 'otp_checkout' );
		if ( ! $registration && ! $checkout ) {
			return;
		}

		add_action( 'wp_ajax_kolaysms_send_otp', array( $this, 'ajax_send' ) );
		add_action( 'wp_ajax_nopriv_kolaysms_send_otp', array( $this, 'ajax_send' ) );
		add_action( 'wp_ajax_kolaysms_verify_otp', array( $this, 'ajax_verify' ) );
		add_action( 'wp_ajax_nopriv_kolaysms_verify_otp', array( $this, 'ajax_verify' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		if ( $registration ) {
			add_action( 'woocommerce_register_form', array( $this, 'render_registration_fields' ) );
			add_filter( 'woocommerce_registration_errors', array( $this, 'validate_registration' ) );
			add_action( 'woocommerce_created_customer', array( $this, 'on_created_customer' ) );
		}

		if ( $checkout ) {
			// Classic (shortcode) checkout only; the block checkout has no equivalent hooks.
			add_action( 'woocommerce_after_checkout_billing_form', array( $this, 'render_checkout_fields' ) );
			add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout' ), 10, 2 );
			add_action( 'woocommerce_checkout_order_processed', array( $this, 'on_order_processed' ), 10, 2 );
		}
	}

	/**
	 * Enqueue the front-end script and style on checkout and account pages.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! ( function_exists( 'is_checkout' ) && is_checkout() ) && ! ( function_exists( 'is_account_page' ) && is_account_page() ) ) {
			return;
		}

		wp_enqueue_style( 'kolaysms-otp', KOLAYSMS_URL . 'assets/css/otp.css', array(), KOLAYSMS_VERSION );
		wp_enqueue_script( 'kolaysms-otp', KOLAYSMS_URL . 'assets/js/otp.js', array(), KOLAYSMS_VERSION, true );
		wp_localize_script(
			'kolaysms-otp',
			'kolaysmsOtp',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'kolaysms_otp' ),
				'i18n'    => array(
					'sending'    => __( 'Sending code...', 'kolaysms-for-woocommerce' ),
					'sent'       => __( 'Verification code sent.', 'kolaysms-for-woocommerce' ),
					'verifying'  => __( 'Verifying...', 'kolaysms-for-woocommerce' ),
					'verified'   => __( 'Phone number verified.', 'kolaysms-for-woocommerce' ),
					'enterPhone' => __( 'Please enter your phone number first.', 'kolaysms-for-woocommerce' ),
					'enterCode'  => __( 'Please enter the verification code.', 'kolaysms-for-woocommerce' ),
					'error'      => __( 'Something went wrong. Please try again.', 'kolaysms-for-woocommerce' ),
					/* translators: %d: seconds */
					'resendIn'   => __( 'Resend in %ds', 'kolaysms-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Cookie that ties a guest's verification to their browser.
	 *
	 * A dedicated cookie is used instead of a WooCommerce session because creating a WooCommerce
	 * session mid-page changes the logged-out nonce and would invalidate the page's other forms.
	 */
	const CONTEXT_COOKIE = 'kolaysms_ctx';

	/**
	 * Identifier tying a verification to the current visitor.
	 *
	 * @param bool $create Create the cookie when it does not exist (only when sending a code).
	 * @return string Empty string when a guest has no context cookie yet.
	 */
	protected function context_id( $create = false ) {
		if ( is_user_logged_in() ) {
			return 'u' . get_current_user_id();
		}

		$value = isset( $_COOKIE[ self::CONTEXT_COOKIE ] ) ? sanitize_key( wp_unslash( $_COOKIE[ self::CONTEXT_COOKIE ] ) ) : '';
		if ( 32 === strlen( $value ) ) {
			return $value;
		}

		if ( ! $create || headers_sent() ) {
			return '';
		}

		$value = bin2hex( random_bytes( 16 ) );
		setcookie(
			self::CONTEXT_COOKIE,
			$value,
			array(
				'expires'  => 0,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		$_COOKIE[ self::CONTEXT_COOKIE ] = $value;
		return $value;
	}

	/**
	 * Billing phone from the current form post (the registration nonce is verified by WooCommerce).
	 *
	 * @return string
	 */
	private function posted_phone() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce verifies its own nonce before these hooks run.
		return isset( $_POST['billing_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_phone'] ) ) : '';
	}

	/**
	 * Client IP address.
	 *
	 * @return string
	 */
	protected function client_ip() {
		if ( class_exists( 'WC_Geolocation' ) ) {
			return (string) WC_Geolocation::get_ip_address();
		}
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	}

	/**
	 * Whether the phone counts as verified for the purpose.
	 *
	 * @param string $phone   Raw phone.
	 * @param string $purpose registration|checkout.
	 * @return bool
	 */
	protected function is_phone_verified( $phone, $purpose ) {
		$normalized = KolaySMS_Phone::normalize( $phone );
		if ( '' === $normalized ) {
			return false;
		}
		if ( is_user_logged_in() && get_user_meta( get_current_user_id(), 'kolaysms_verified_phone', true ) === $normalized ) {
			return true;
		}
		return $this->otp->is_verified( $normalized, $purpose, $this->context_id() );
	}

	/**
	 * Map an error code to a translated message.
	 *
	 * @param string $error Error code.
	 * @return string
	 */
	private function message_for( $error ) {
		$messages = array(
			'invalid_phone'     => __( 'Please enter a valid Turkish mobile number.', 'kolaysms-for-woocommerce' ),
			'cooldown'          => __( 'Please wait before requesting another code.', 'kolaysms-for-woocommerce' ),
			'rate_limited'      => __( 'Too many codes requested. Please try again later.', 'kolaysms-for-woocommerce' ),
			'send_failed'       => __( 'The code could not be sent. Please try again later.', 'kolaysms-for-woocommerce' ),
			'invalid_format'    => __( 'The code must be 6 digits.', 'kolaysms-for-woocommerce' ),
			'expired'           => __( 'The code has expired. Please request a new one.', 'kolaysms-for-woocommerce' ),
			'too_many_attempts' => __( 'Too many wrong attempts. Please request a new code.', 'kolaysms-for-woocommerce' ),
			'wrong_code'        => __( 'The code is incorrect.', 'kolaysms-for-woocommerce' ),
		);
		return isset( $messages[ $error ] ) ? $messages[ $error ] : __( 'Something went wrong. Please try again.', 'kolaysms-for-woocommerce' );
	}

	/**
	 * Read a sanitised value from an AJAX request (nonce checked in ajax_purpose()).
	 *
	 * @param string $key Field name.
	 * @return string
	 */
	private function ajax_value( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_ajax_referer() runs in ajax_purpose() before any value is used.
		return isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * Read and validate the purpose from the AJAX request.
	 *
	 * @return string Purpose, or '' after sending a JSON error.
	 */
	private function ajax_purpose() {
		check_ajax_referer( 'kolaysms_otp', 'nonce' );

		$purpose = sanitize_key( $this->ajax_value( 'purpose' ) );
		$enabled = array(
			'registration' => 'yes' === $this->settings->get( 'otp_registration' ),
			'checkout'     => 'yes' === $this->settings->get( 'otp_checkout' ),
		);
		if ( empty( $enabled[ $purpose ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Verification is not enabled.', 'kolaysms-for-woocommerce' ) ), 400 );
		}
		return $purpose;
	}

	/**
	 * AJAX: send a verification code.
	 *
	 * @return void
	 */
	public function ajax_send() {
		$purpose = $this->ajax_purpose();
		$phone   = $this->ajax_value( 'phone' );

		// Per-IP limit: 10 send requests per hour.
		$ip_key = 'kolaysms_ip_' . md5( $this->client_ip() );
		$hits   = (int) get_transient( $ip_key );
		if ( $hits >= 10 ) {
			wp_send_json_error( array( 'message' => $this->message_for( 'rate_limited' ) ), 429 );
		}
		set_transient( $ip_key, $hits + 1, HOUR_IN_SECONDS );

		$result = $this->otp->send_code( $phone, $purpose, $this->context_id( true ) );
		if ( ! empty( $result['success'] ) ) {
			wp_send_json_success( array( 'message' => __( 'Verification code sent.', 'kolaysms-for-woocommerce' ) ) );
		}

		$error = isset( $result['error'] ) ? (string) $result['error'] : 'send_failed';
		wp_send_json_error(
			array(
				'message'     => $this->message_for( $error ),
				'retry_after' => isset( $result['retry_after'] ) ? (int) $result['retry_after'] : 0,
			)
		);
	}

	/**
	 * AJAX: verify a code.
	 *
	 * @return void
	 */
	public function ajax_verify() {
		$purpose = $this->ajax_purpose();
		$phone   = $this->ajax_value( 'phone' );
		$code    = $this->ajax_value( 'code' );

		$result = $this->otp->verify_code( $phone, $purpose, $code, $this->context_id() );
		if ( empty( $result['valid'] ) ) {
			wp_send_json_error( array( 'message' => $this->message_for( isset( $result['error'] ) ? (string) $result['error'] : '' ) ) );
		}

		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), 'kolaysms_verified_phone', KolaySMS_Phone::normalize( $phone ) );
		}
		wp_send_json_success( array( 'message' => __( 'Phone number verified.', 'kolaysms-for-woocommerce' ) ) );
	}

	/**
	 * Print the send/verify controls.
	 *
	 * @param string $purpose        registration|checkout.
	 * @param string $phone_selector CSS selector of the phone input.
	 * @return void
	 */
	private function render_controls( $purpose, $phone_selector ) {
		?>
		<div class="kolaysms-otp" data-purpose="<?php echo esc_attr( $purpose ); ?>" data-phone-field="<?php echo esc_attr( $phone_selector ); ?>">
			<button type="button" class="kolaysms-otp-send button"><?php esc_html_e( 'Send verification code', 'kolaysms-for-woocommerce' ); ?></button>
			<input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="kolaysms-otp-code input-text" placeholder="<?php esc_attr_e( '6-digit code', 'kolaysms-for-woocommerce' ); ?>" />
			<button type="button" class="kolaysms-otp-verify button"><?php esc_html_e( 'Verify', 'kolaysms-for-woocommerce' ); ?></button>
			<span class="kolaysms-otp-message" role="status" aria-live="polite"></span>
		</div>
		<?php
	}

	/**
	 * Registration form: phone field plus OTP controls.
	 *
	 * @return void
	 */
	public function render_registration_fields() {
		// WooCommerce verifies its own registration nonce before processing; this only pre-fills the field.
		$value = $this->posted_phone();
		?>
		<p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
			<label for="reg_billing_phone"><?php esc_html_e( 'Mobile phone', 'kolaysms-for-woocommerce' ); ?>&nbsp;<span class="required">*</span></label>
			<input type="tel" class="woocommerce-Input woocommerce-Input--text input-text" name="billing_phone" id="reg_billing_phone" autocomplete="tel" value="<?php echo esc_attr( $value ); ?>" />
		</p>
		<?php
		$this->render_controls( 'registration', '#reg_billing_phone' );
	}

	/**
	 * Registration validation: the phone must have been verified in this session.
	 *
	 * @param WP_Error $errors   Errors.
	 * @return WP_Error
	 */
	public function validate_registration( $errors ) {
		// Nonce is verified by WooCommerce before this filter runs.
		$phone = $this->posted_phone();
		if ( ! $this->is_phone_verified( $phone, 'registration' ) ) {
			$errors->add( 'kolaysms_otp_required', __( 'Please verify your mobile phone number with the SMS code.', 'kolaysms-for-woocommerce' ) );
		}
		return $errors;
	}

	/**
	 * After registration: store the verified phone on the new customer.
	 *
	 * @param int $customer_id New customer ID.
	 * @return void
	 */
	public function on_created_customer( $customer_id ) {
		// Nonce is verified by WooCommerce during registration.
		$raw        = $this->posted_phone();
		$normalized = KolaySMS_Phone::normalize( $raw );
		if ( '' === $normalized ) {
			return;
		}
		update_user_meta( $customer_id, 'billing_phone', $normalized );
		update_user_meta( $customer_id, 'kolaysms_verified_phone', $normalized );
		$this->otp->consume_verified( $normalized, 'registration', $this->context_id() );
	}

	/**
	 * Classic checkout: controls under the billing form (re-uses the standard billing phone field).
	 *
	 * @return void
	 */
	public function render_checkout_fields() {
		$this->render_controls( 'checkout', '#billing_phone' );
	}

	/**
	 * Checkout validation: the billing phone must be verified.
	 *
	 * @param array    $data   Posted checkout data.
	 * @param WP_Error $errors Validation errors.
	 * @return void
	 */
	public function validate_checkout( $data, $errors ) {
		$phone = isset( $data['billing_phone'] ) ? (string) $data['billing_phone'] : '';
		if ( '' === trim( $phone ) ) {
			return; // WooCommerce reports the missing required field.
		}
		if ( ! $this->is_phone_verified( $phone, 'checkout' ) ) {
			$errors->add( 'kolaysms_otp', __( 'Please verify your billing phone number with the SMS code.', 'kolaysms-for-woocommerce' ) );
		}
	}

	/**
	 * After the order is created: the verification is single-use.
	 *
	 * @param int   $order_id    Order ID.
	 * @param array $posted_data Posted data.
	 * @return void
	 */
	public function on_order_processed( $order_id, $posted_data ) {
		$phone      = is_array( $posted_data ) && isset( $posted_data['billing_phone'] ) ? (string) $posted_data['billing_phone'] : '';
		$normalized = KolaySMS_Phone::normalize( $phone );
		if ( '' !== $normalized ) {
			$this->otp->consume_verified( $normalized, 'checkout', $this->context_id() );
		}
	}
}
