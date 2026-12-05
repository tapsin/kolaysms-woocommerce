<?php
/**
 * Test KolaySMS_Client.
 *
 * @package KolaySMS_For_WooCommerce
 */

use Brain\Monkey;
use Brain\Monkey\Functions;

/**
 * Minimal WP_Error class for tests if not defined.
 */
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		private $message;

		public function __construct( $code = '', $message = '' ) {
			$this->message = $message;
		}

		public function get_error_message() {
			return $this->message;
		}
	}
}

/**
 * Test class for KolaySMS_Client.
 */
class ClientTest extends KolaySMS_TestCase {

	/**
	 * Mock the HTTP layer for wp_remote_post and related functions.
	 *
	 * @param array $response The response array to return from wp_remote_post.
	 * @param array $captured Capture reference for url and args.
	 */
	private function mock_http( $response, &$captured ) {
		$captured = array(
			'url'  => null,
			'args' => null,
			'called' => 0,
		);

		Functions\when( 'wp_remote_post' )->alias(
			function ( $url, $args ) use ( &$captured, $response ) {
				$captured['url']    = $url;
				$captured['args']   = $args;
				$captured['called']++;

				return $response;
			}
		);

		Functions\when( 'is_wp_error' )->alias(
			function ( $response ) {
				return $response instanceof WP_Error;
			}
		);

		Functions\when( 'wp_remote_retrieve_response_code' )->alias(
			function ( $response ) {
				if ( is_array( $response ) && isset( $response['code'] ) ) {
					return $response['code'];
				}
				return 0;
			}
		);

		Functions\when( 'wp_remote_retrieve_body' )->alias(
			function ( $response ) {
				if ( is_array( $response ) && isset( $response['body'] ) ) {
					return $response['body'];
				}
				return '';
			}
		);
	}

	/**
	 * Test success path with 200 and valid body.
	 */
	public function test_send_success() {
		$token    = 'valid_token_123';
		$phone    = '0532 123 45 67';
		$message  = 'Hello World';
		$response = array(
			'code' => 200,
			'body' => 'ID:12345',
		);

		$captured = array();
		$this->mock_http( $response, $captured );

		$client = new KolaySMS_Client( $token );
		$result = $client->send( $phone, $message );

		// Verify structure
		$this->assertTrue( $result['success'] );
		$this->assertSame( 200, $result['http_code'] );
		$this->assertSame( 'ID:12345', $result['body'] );
		$this->assertSame( '12345', $result['message_id'] );
		$this->assertSame( '', $result['error'] );

		// Verify HTTP call details
		$this->assertSame( 1, $captured['called'] );
		$this->assertSame( KolaySMS_Client::ENDPOINT, $captured['url'] );
		$this->assertArrayHasKey( 'body', $captured['args'] );
		$this->assertSame( $token, $captured['args']['body']['token'] );
		$this->assertSame( '905321234567', $captured['args']['body']['numara'] );
		$this->assertSame( $message, $captured['args']['body']['mesaj'] );

		// Verify token is not in the returned result
		$this->assertStringNotContainsString( $token, serialize( $result ) );
	}

	/**
	 * Test empty token returns no_token and no HTTP call.
	 */
	public function test_empty_token() {
		$phone    = '0532 123 45 67';
		$message  = 'Hello';
		$response = array( 'code' => 200, 'body' => 'OK' );

		$captured = array();
		$this->mock_http( $response, $captured );

		$client = new KolaySMS_Client( '' );
		$result = $client->send( $phone, $message );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'no_token', $result['error'] );
		$this->assertSame( 0, $captured['called'] );
	}

	/**
	 * Test invalid phone returns invalid_phone and no HTTP call.
	 */
	public function test_invalid_phone() {
		$token    = 'valid_token';
		$phone    = '123'; // Invalid
		$message  = 'Hello';
		$response = array( 'code' => 200, 'body' => 'OK' );

		$captured = array();
		$this->mock_http( $response, $captured );

		$client = new KolaySMS_Client( $token );
		$result = $client->send( $phone, $message );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'invalid_phone', $result['error'] );
		$this->assertSame( 0, $captured['called'] );
	}

	/**
	 * Test empty message returns empty_message and no HTTP call.
	 */
	public function test_empty_message() {
		$token    = 'valid_token';
		$phone    = '0532 123 45 67';
		$message  = '   '; // Whitespace only
		$response = array( 'code' => 200, 'body' => 'OK' );

		$captured = array();
		$this->mock_http( $response, $captured );

		$client = new KolaySMS_Client( $token );
		$result = $client->send( $phone, $message );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'empty_message', $result['error'] );
		$this->assertSame( 0, $captured['called'] );
	}

	/**
	 * Test HTTP 500 returns http_error.
	 */
	public function test_http_error() {
		$token    = 'valid_token';
		$phone    = '0532 123 45 67';
		$message  = 'Hello';
		$response = array(
			'code' => 500,
			'body' => 'Internal Server Error',
		);

		$captured = array();
		$this->mock_http( $response, $captured );

		$client = new KolaySMS_Client( $token );
		$result = $client->send( $phone, $message );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'http_error', $result['error'] );
		$this->assertSame( 500, $result['http_code'] );
	}


	/**
	 * HTTP 200 without an "ID:" prefix is an API failure.
	 *
	 * @dataProvider provides_error_bodies
	 *
	 * @param string $body The response body.
	 */
	public function test_api_error_body( $body ) {
		$captured = array();
		$this->mock_http( array( 'code' => 200, 'body' => $body ), $captured );

		$result = ( new KolaySMS_Client( 'valid_token' ) )->send( '0532 123 45 67', 'Hello' );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'api_error', $result['error'] );
		$this->assertSame( '', $result['message_id'] );
		$this->assertSame( $body, $result['body'] );
	}

	/**
	 * Bodies that must be treated as failure (no "ID:" prefix).
	 *
	 * @return array
	 */
	public function provides_error_bodies() {
		return array(
			'empty_body'         => array( '' ),
			'plain_ok'           => array( 'OK 12345' ),
			'hata'               => array( 'Hata: yetersiz bakiye' ),
			'json_success_true'  => array( '{"success":true,"id":1}' ),
			'id_without_colon'   => array( 'ID 12345' ),
			'empty_id'           => array( 'ID:' ),
		);
	}

	/**
	 * Successful bodies: "ID:" prefix, including whitespace and a lowercase prefix.
	 *
	 * @dataProvider provides_success_bodies
	 *
	 * @param string $body        Raw body.
	 * @param string $message_id  Expected parsed id.
	 */
	public function test_api_success_body( $body, $message_id ) {
		$captured = array();
		$this->mock_http( array( 'code' => 200, 'body' => $body ), $captured );

		$result = ( new KolaySMS_Client( 'valid_token' ) )->send( '0532 123 45 67', 'Hello' );

		$this->assertTrue( $result['success'] );
		$this->assertSame( '', $result['error'] );
		$this->assertSame( $message_id, $result['message_id'] );
		$this->assertSame( $body, $result['body'] );
	}

	/**
	 * Data provider for success bodies.
	 *
	 * @return array
	 */
	public function provides_success_bodies() {
		return array(
			'plain'       => array( 'ID:12345', '12345' ),
			'whitespace'  => array( "  ID:  98765  \n", '98765' ),
			'lowercase'   => array( 'id:abcdef', 'abcdef' ),
			'mixed_case'  => array( 'Id:XYZ-1', 'XYZ-1' ),
			'leading_ok'  => array( 'OK ID:7788 done', '7788' ),
		);
	}

	/**
	 * A non-2xx response is an HTTP error even if the body contains "ID:".
	 */
	public function test_http_error_ignores_id_in_body() {
		$captured = array();
		$this->mock_http( array( 'code' => 500, 'body' => 'ID:should-not-count' ), $captured );

		$result = ( new KolaySMS_Client( 'valid_token' ) )->send( '0532 123 45 67', 'Hello' );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'http_error', $result['error'] );
		$this->assertSame( 500, $result['http_code'] );
		$this->assertSame( '', $result['message_id'] );
		$this->assertSame( 'ID:should-not-count', $result['body'] );
	}

	/**
	 * parse_message_id extracts and trims the id, or returns empty.
	 *
	 * @dataProvider provides_parse_cases
	 *
	 * @param string $body     Raw body.
	 * @param string $expected Expected id.
	 */
	public function test_parse_message_id( $body, $expected ) {
		$this->assertSame( $expected, KolaySMS_Client::parse_message_id( $body ) );
	}

	/**
	 * Data provider for parse_message_id.
	 *
	 * @return array
	 */
	public function provides_parse_cases() {
		return array(
			'plain'      => array( 'ID:xxxxxx', 'xxxxxx' ),
			'whitespace' => array( "ID:   abc \t", 'abc' ),
			'lowercase'  => array( 'id:AbC123', 'AbC123' ),
			'empty'      => array( '', '' ),
			'none'       => array( 'Hata: yok', '' ),
			'colon_only' => array( 'ID:', '' ),
		);
	}

	/**
	 * Test WP_Error case.
	 */
	public function test_wp_error() {
		$token    = 'valid_token';
		$phone    = '0532 123 45 67';
		$message  = 'Hello';

		$wp_error = new WP_Error( 'timeout', 'Connection timed out' );

		$captured = array();
		$this->mock_http( $wp_error, $captured );

		$client = new KolaySMS_Client( $token );
		$result = $client->send( $phone, $message );

		$this->assertFalse( $result['success'] );
		$this->assertSame( 'wp_error', $result['error'] );
		$this->assertSame( 'Connection timed out', $result['body'] );
	}

	/**
	 * Test that token is never in the returned array.
	 */
	public function test_token_not_in_result() {
		$token    = 'super_secret_token_abc123';
		$phone    = '0532 123 45 67';
		$message  = 'Hello';
		$response = array(
			'code' => 200,
			'body' => 'ID:1',
		);

		$captured = array();
		$this->mock_http( $response, $captured );

		$client = new KolaySMS_Client( $token );
		$result = $client->send( $phone, $message );

		// Check all keys in result do not contain the token
		foreach ( $result as $key => $value ) {
			$this->assertStringNotContainsString( $token, (string) $value, 'Token found in result key: ' . $key );
		}
	}
}
