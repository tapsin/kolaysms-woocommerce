<?php
/**
 * Sender service: normalisation, transliteration, API call and logging.
 *
 * @package KolaySMS_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * KolaySMS_Sender - Glue service connecting settings, logger, and API client.
 *
 * @package    KolaySMS_for_WooCommerce
 * @since      1.0.0
 */
class KolaySMS_Sender {

	/**
	 * Settings.
	 *
	 * @var KolaySMS_Settings
	 */
	protected $settings;

	/**
	 * Logger.
	 *
	 * @var KolaySMS_Logger
	 */
	protected $logger;

	/**
	 * API client (built lazily).
	 *
	 * @var KolaySMS_Client|null
	 */
	protected $client;

	/**
	 * Constructor.
	 *
	 * @param KolaySMS_Settings $settings Setting instance.
	 * @param KolaySMS_Logger   $logger   Logger instance.
	 * @param KolaySMS_Client   $client     Optional client instance. If null, built lazily at send time.
	 */
	public function __construct( KolaySMS_Settings $settings, KolaySMS_Logger $logger, $client = null ) {
		$this->settings = $settings;
		$this->logger   = $logger;
		$this->client   = $client;
	}

	/**
	 * Send an SMS message.
	 *
	 * @param string $phone  Phone number to send to.
	 * @param string $message SMS message body.
	 * @param string $context Context identifier (e.g. 'otp', 'admin_new_order').
	 * @param int    $order_id Order ID, if applicable.
	 *
	 * @return array SMS send result array.
	 */
	public function send( string $phone, string $message, string $context = '', int $order_id = 0 ): array {
		// Normalize the phone number.
		$normalized_phone = KolaySMS_Phone::normalize( $phone );

		// Apply ASCII transliteration if enabled in settings.
		if ( 'yes' === $this->settings->get( 'ascii_mode' ) ) {
			$message = KolaySMS_Template::to_ascii( $message );
		}

		// Lazily instantiate the KolaySMS_Client if not already provided.
		if ( null === $this->client ) {
			$token        = $this->settings->get( 'token' );
			$this->client = new KolaySMS_Client( $token );
		}

		// Send via the client.
		$result = $this->client->send( $normalized_phone, $message );

		// Determine success and extract error code and raw body.
		$success    = ! empty( $result['success'] ) && true === $result['success'];
		$error_code = isset( $result['error'] ) ? $result['error'] : '';
		$raw_body   = isset( $result['body'] ) ? $result['body'] : '';
		$message_id = isset( $result['message_id'] ) ? $result['message_id'] : '';

		// Prepare the log message (hide OTP content per spec).
		$log_message = 'otp' === $context ? '[OTP message hidden]' : $message;

		// Log the attempt via the logger (respects log_enabled setting internally).
		$this->logger->log(
			'' !== $normalized_phone ? $normalized_phone : substr( preg_replace( '/[^0-9+]/', '', $phone ), 0, 20 ),
			$log_message,
			$success ? 'sent' : 'failed',
			$context,
			$order_id,
			$error_code,
			substr( $raw_body, 0, 1000 ),
			$message_id
		);

		return $result;
	}
}
