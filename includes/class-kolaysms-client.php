<?php
/**
 * KolaySMS API client.
 *
 * @package KolaySMS_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * KolaySMS Client
 *
 * Wraps the KolaySMS API for sending SMS messages.
 */
class KolaySMS_Client {

	/**
	 * API endpoint.
	 *
	 * @var string
	 */
	const ENDPOINT = 'https://kolaysms.com.tr/api/send';

	/**
	 * API token (never logged or returned).
	 *
	 * @var string
	 */
	private $token;

	/**
	 * KolaySMS_Client constructor.
	 *
	 * @param string $token API token.
	 */
	public function __construct( $token ) {
		$this->token = trim( (string) $token );
	}

	/**
	 * Send an SMS message via the KolaySMS API.
	 *
	 * @param string $phone Phone number.
	 * @param string $message SMS message body.
	 * @return array
	 */
	public function send( $phone, $message ) {
		// Token check.
		if ( '' === $this->token ) {
			return self::failure( 'no_token' );
		}

		// Normalize phone.
		$phone = KolaySMS_Phone::normalize( $phone );
		if ( '' === $phone ) {
			return self::failure( 'invalid_phone' );
		}

		// Message check.
		$message = trim( (string) $message );
		if ( '' === $message ) {
			return self::failure( 'empty_message' );
		}

		// POST to API.
		$response = wp_remote_post(
			self::ENDPOINT,
			array(
				'timeout' => 15,
				'body'    => array(
					'token'  => $this->token,
					'numara' => $phone,
					'mesaj'  => $message,
				),
			)
		);

		// Check for WordPress error.
		if ( is_wp_error( $response ) ) {
			return self::failure( 'wp_error', 0, substr( $response->get_error_message(), 0, 1000 ) );
		}

		$http_code = wp_remote_retrieve_response_code( $response );
		$body      = wp_remote_retrieve_body( $response );

		// Truncate body to 1000 chars.
		if ( strlen( $body ) > 1000 ) {
			$body = substr( $body, 0, 1000 );
		}

		// Non-2xx response.
		if ( $http_code < 200 || $http_code >= 300 ) {
			return self::failure( 'http_error', $http_code, $body );
		}

		// Success is a body containing "ID:<message id>" (confirmed API format).
		$message_id = self::parse_message_id( $body );
		if ( '' === $message_id ) {
			return array(
				'success'    => false,
				'http_code'  => $http_code,
				'body'       => $body,
				'error'      => 'api_error',
				'message_id' => '',
			);
		}

		return array(
			'success'    => true,
			'http_code'  => $http_code,
			'body'       => $body,
			'error'      => '',
			'message_id' => $message_id,
		);
	}


	/**
	 * Build a failure result. The token is never included.
	 *
	 * @param string $error     Machine error code.
	 * @param int    $http_code HTTP status, or 0.
	 * @param string $body      Raw body or error message (truncated by the caller).
	 * @return array
	 */
	private static function failure( $error, $http_code = 0, $body = '' ) {
		return array(
			'success'    => false,
			'http_code'  => (int) $http_code,
			'body'       => $body,
			'error'      => $error,
			'message_id' => '',
		);
	}

	/**
	 * Extract the message ID from a KolaySMS API body.
	 *
	 * A successful send returns a body containing "ID:xxxxxx". The prefix is
	 * matched case-insensitively so "id:" is also accepted. The captured id is
	 * trimmed. An empty capture is treated as missing (failure).
	 *
	 * @param string $body Raw response body.
	 * @return string Message ID, or an empty string when the body is not a success.
	 */
	public static function parse_message_id( $body ) {
		if ( ! is_string( $body ) || '' === $body ) {
			return '';
		}
		if ( ! preg_match( '/ID:\s*(\S+)/i', $body, $matches ) ) {
			return '';
		}
		return trim( $matches[1], " \t\n\r\0\x0B.,;" );
	}

	// TODO: balance query and delivery reports. The endpoints are not publicly documented.
	// Add get_balance() and get_report( $message_id ) once KolaySMS documents them.
}
