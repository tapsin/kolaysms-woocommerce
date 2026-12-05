<?php
/**
 * Test class for KolaySMS_Sender.
 *
 * @package KolaySMS_For_WooCommerce
 */

use Brain\Monkey\Functions;

/**
 * Class SenderTest.
 */
class SenderTest extends KolaySMS_TestCase {

	/**
	 * Settings instance.
	 *
	 * @var KolaySMS_Settings
	 */
	protected $settings;

	/**
	 * Logger test double.
	 *
	 * @var SenderTest_Logger
	 */
	protected $logger;

	/**
	 * Client test double.
	 *
	 * @var SenderTest_Client
	 */
	protected $client;

	/**
	 * Sender instance.
	 *
	 * @var KolaySMS_Sender
	 */
	protected $sender;

	/**
	 * Set up test environment.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'get_option' )->justReturn(
			array(
				'ascii_mode'  => 'yes',
				'log_enabled' => 'yes',
			)
		);

		$this->settings = new KolaySMS_Settings();
		$this->logger   = new SenderTest_Logger( $this->settings );
		$this->client   = new SenderTest_Client();

		$this->sender = new KolaySMS_Sender( $this->settings, $this->logger, $this->client );
	}

	/**
	 * Test that ASCII mode transliterates the message before sending.
	 *
	 * @return void
	 */
	public function test_ascii_mode_transliterates_message() {
		$result = $this->sender->send( '905321234567', 'Sipariş çok güzel', 'test' );

		$this->assertTrue( $result['success'] );
		$this->assertNotEmpty( $this->client->calls );
		$this->assertSame( 'Siparis cok guzel', $this->client->calls[0]['message'] );
	}

	/**
	 * Test that with ASCII mode off, the message is untouched.
	 *
	 * @return void
	 */
	public function test_no_ascii_mode_leaves_message_untouched() {
		// Re-create settings with ascii_mode no.
		Functions\when( 'get_option' )->justReturn(
			array(
				'ascii_mode'  => 'no',
				'log_enabled' => 'yes',
			)
		);

		$settings = new KolaySMS_Settings();
		$logger   = new SenderTest_Logger( $settings );
		$client   = new SenderTest_Client();
		$sender   = new KolaySMS_Sender( $settings, $logger, $client );

		$message = 'Sipariş çok güzel';
		$sender->send( '905321234567', $message, 'test' );

		$this->assertNotEmpty( $client->calls );
		$this->assertSame( $message, $client->calls[0]['message'] );
	}

	/**
	 * Test that phone number is normalized before reaching the client.
	 *
	 * @return void
	 */
	public function test_phone_normalization() {
		$this->sender->send( '0532 123 45 67', 'Test message', 'test' );

		$this->assertNotEmpty( $this->client->calls );
		$this->assertSame( '905321234567', $this->client->calls[0]['phone'] );
	}

	/**
	 * Test that successful send is logged with status 'sent'.
	 *
	 * @return void
	 */
	public function test_success_logged_as_sent() {
		$this->sender->send( '905321234567', 'Hello', 'order_status' );

		$this->assertCount( 1, $this->logger->rows );
		$row = $this->logger->rows[0];
		$this->assertSame( 'sent', $row['status'] );
		$this->assertSame( 'Hello', $row['message'] );
		$this->assertSame( 'order_status', $row['context'] );
		$this->assertSame( '', $row['error'] );
	}

	/**
	 * Test that failed send is logged with status 'failed' and error code.
	 *
	 * @return void
	 */
	public function test_failure_logged_as_failed_with_error_code() {
		$this->client->result = array(
			'success'   => false,
			'http_code' => 500,
			'body'      => 'Hata',
			'error'     => 'api_error',
		);

		$this->sender->send( '905321234567', 'Hello', 'order_status' );

		$this->assertCount( 1, $this->logger->rows );
		$row = $this->logger->rows[0];
		$this->assertSame( 'failed', $row['status'] );
		$this->assertSame( 'api_error', $row['error'] );
		$this->assertSame( 'Hata', $row['response'] );
	}

	/**
	 * Test that OTP context hides the message in logs.
	 *
	 * @return void
	 */
	public function test_otp_context_hides_message_in_log() {
		$real_message = 'Your code is 123456';
		$this->sender->send( '905321234567', $real_message, 'otp' );

		$this->assertCount( 1, $this->logger->rows );
		$row = $this->logger->rows[0];
		$this->assertSame( '[OTP message hidden]', $row['message'] );
		$this->assertNotSame( $real_message, $row['message'] );
	}

	/**
	 * Test that invalid phone logs cleaned raw string and fails.
	 *
	 * @return void
	 */
	public function test_invalid_phone_logs_cleaned_string_and_fails() {
		$this->client->result = array(
			'success'   => false,
			'http_code' => 0,
			'body'      => '',
			'error'     => 'invalid_phone',
		);

		$raw_phone = '0216 123-45 (x)';
		$this->sender->send( $raw_phone, 'Hello', 'test' );

		$this->assertCount( 1, $this->logger->rows );
		$row = $this->logger->rows[0];
		$this->assertSame( '021612345', $row['phone'] );
		$this->assertSame( 'failed', $row['status'] );
		$this->assertSame( 'invalid_phone', $row['error'] );
	}

	/**
	 * Test that order_id and context are passed to the logger.
	 *
	 * @return void
	 */
	public function test_order_id_and_context_passed_to_logger() {
		$this->sender->send( '905321234567', 'Hello', 'processing', 12345 );

		$this->assertCount( 1, $this->logger->rows );
		$row = $this->logger->rows[0];
		$this->assertSame( 'processing', $row['context'] );
		$this->assertSame( 12345, $row['order_id'] );
	}

	/**
	 * Logger test double.
	 */
}

/**
 * Logger test double.
 */
class SenderTest_Logger extends KolaySMS_Logger {

	/**
	 * Recorded log rows.
	 *
	 * @var array
	 */
	public $rows = array();

	/**
	 * Override log method to record arguments instead of writing to database.
	 *
	 * @param string $phone    Phone number.
	 * @param string $message  Message content.
	 * @param string $status   Status (sent/failed).
	 * @param string $context  Context string.
	 * @param int    $order_id Order ID.
	 * @param string $error    Error code.
	 * @param string $response  Raw response.
	 *
	 * @return void
	 */
	public function log( $phone, $message, $status, $context = '', $order_id = 0, $error = '', $response = '', $message_id = '' ) {
		$this->rows[] = array(
			'phone'    => $phone,
			'message'  => $message,
			'status'   => $status,
			'context'  => $context,
			'order_id' => $order_id,
			'error'    => $error,
			'response' => $response,
		);
	}
}

/**
 * Client test double.
 */
class SenderTest_Client {

	/**
	 * Recorded calls.
	 *
	 * @var array
	 */
	public $calls = array();

	/**
	 * Result to return.
	 *
	 * @var array
	 */
	public $result = array(
		'success'   => true,
		'http_code' => 200,
		'body'      => 'ID:1',
		'message_id' => '1',
		'error'     => '',
	);

	/**
	 * Simulate send call.
	 *
	 * @param string $phone   Phone number.
	 * @param string $message Message.
	 *
	 * @return array Result.
	 */
	public function send( $phone, $message ) {
		$this->calls[] = array(
			'phone'   => $phone,
			'message' => $message,
		);

		return $this->result;
	}
}