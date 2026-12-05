<?php
/**
 * OtpTest for KolaySMS_OTP.
 *
 * @package KolaySMS_For_WooCommerce\Tests
 */

defined( 'ABSPATH' ) || exit;

use Brain\Monkey\Functions;

/**
 * Fake sender capturing sent messages.
 */
class OtpTest_FakeSender {
	public $sent = array();
	public $succeed = true;

	public function send( $phone, $message, $context = '' ) {
		$this->sent[] = array(
			'phone'    => $phone,
			'message'  => $message,
			'context'  => $context,
		);
		return array( 'success' => $this->succeed );
	}
}

/**
 * Clock-controllable OTP subclass.
 */
class OtpTest_Clock extends KolaySMS_OTP {
	public $time = 1000000;

	protected function now() {
		return $this->time;
	}
}

/**
 * Test case for KolaySMS_OTP.
 */
class OtpTest extends KolaySMS_TestCase {

	/**
	 * @var OtpTest_FakeSender
	 */
	private $fake_sender;

	/**
	 * @var OtpTest_Clock
	 */
	private $otp;

	protected function setUp(): void {
		parent::setUp();
		$this->fake_sender = new OtpTest_FakeSender();
		$this->otp         = new OtpTest_Clock(
			$this->fake_sender,
			array(
				'expiry'        => 300,
				'cooldown'      => 60,
				'max_sends'     => 5,
				'max_attempts'  => 5,
				'template'      => '{site_name}: your verification code is {code}. It is valid for {minutes} minutes.',
				'site_name'     => 'TestSite',
				'verified_ttl'  => 900,
			)
		);
		// Reset transients.
		self::$transients = array();
	}

	/**
	 * Helper to extract the 6-digit code from the last sent message.
	 *
	 * @return string|null
	 */
	private function extract_last_code() {
		if ( empty( $this->fake_sender->sent ) ) {
			return null;
		}
		$last = end( $this->fake_sender->sent );
		if ( preg_match( '/\b(\d{6})\b/', $last['message'], $m ) ) {
			return $m[1];
		}
		return null;
	}

	/**
	 * Data provider for invalid phone numbers.
	 *
	 * @return array
	 */
	public function invalid_phones() {
		return array(
			'empty'          => array( '' ),
			'landline'       => array( '02161234567' ),
			'too_short'      => array( '532123' ),
			'other_country'  => array( '+15551234567' ),
			'letters'        => array( 'abc' ),
		);
	}

	/**
	 * Data provider for invalid code formats.
	 *
	 * @return array
	 */
	public function invalid_code_formats() {
		return array(
			'letters'     => array( 'abcdef' ),
			'too_short'   => array( '12345' ),
			'too_long'    => array( '1234567' ),
			'with_space'  => array( '12 3456' ),
			'empty'       => array( '' ),
		);
	}

	/**
	 * Test successful send_code stores only hash and sends with normalized phone and context 'otp'.
	 */
	public function test_send_code_success() {
		$phone = '05321234567';
		$result = $this->otp->send_code( $phone, 'registration' );

		$this->assertTrue( $result['success'] );
		$this->assertSame( '', $result['error'] );
		$this->assertCount( 1, $this->fake_sender->sent );
		$sent = $this->fake_sender->sent[0];
		$this->assertSame( '905321234567', $sent['phone'] );
		$this->assertSame( 'otp', $sent['context'] );

		// Ensure no plain code exists in any transient.
		$all_transients = json_encode( self::$transients );
		$code = $this->extract_last_code();
		$this->assertNotNull( $code );
		$this->assertStringNotContainsString( $code, $all_transients );
	}

	/**
	 * @dataProvider invalid_phones
	 */
	public function test_send_code_invalid_phone( $phone ) {
		$result = $this->otp->send_code( $phone, 'registration' );
		$this->assertFalse( $result['success'] );
		$this->assertSame( 'invalid_phone', $result['error'] );
		$this->assertEmpty( $this->fake_sender->sent );
	}

	public function test_send_code_cooldown() {
		$phone = '05321234567';
		// First send.
		$result1 = $this->otp->send_code( $phone, 'registration' );
		$this->assertTrue( $result1['success'] );

		// Immediate second send should be blocked by cooldown.
		$result2 = $this->otp->send_code( $phone, 'registration' );
		$this->assertFalse( $result2['success'] );
		$this->assertSame( 'cooldown', $result2['error'] );
		$this->assertGreaterThan( 0, $result2['retry_after'] );

		// Advance clock beyond cooldown and clear cooldown transient.
		$this->otp->time += 61;
		$cooldown_key = 'kolaysms_otp_cooldown_' . md5( '905321234567' );
		delete_transient( $cooldown_key );

		$result3 = $this->otp->send_code( $phone, 'registration' );
		$this->assertTrue( $result3['success'] );
	}

	public function test_send_code_rate_limited() {
		// Use a fresh OTP with max_sends=2 and cooldown=0 to test hourly limit.
		$otp = new OtpTest_Clock(
			$this->fake_sender,
			array(
				'expiry'       => 300,
				'cooldown'     => 0,
				'max_sends'    => 2,
				'max_attempts' => 5,
				'template'     => '{site_name}: your verification code is {code}.',
				'site_name'    => 'TestSite',
			)
		);
		$phone = '05321234567';

		// Send up to max_sends.
		for ( $i = 0; $i < 2; $i++ ) {
			$result = $otp->send_code( $phone, 'registration' );
			$this->assertTrue( $result['success'] );
		}

		// Next send should be rate limited.
		$result = $otp->send_code( $phone, 'registration' );
		$this->assertFalse( $result['success'] );
		$this->assertSame( 'rate_limited', $result['error'] );
	}

	public function test_send_code_send_failed() {
		$this->fake_sender->succeed = false;
		$phone = '05321234567';

		$result = $this->otp->send_code( $phone, 'registration' );
		$this->assertFalse( $result['success'] );
		$this->assertSame( 'send_failed', $result['error'] );

		// Stored code should be deleted (no OTP transient for this phone/purpose).
		$key = 'kolaysms_otp_' . md5( '905321234567|registration|' );
		$this->assertFalse( get_transient( $key ) );

		// No cooldown set, so immediate retry allowed (if sender succeeds).
		$this->fake_sender->succeed = true;
		$result2 = $this->otp->send_code( $phone, 'registration' );
		$this->assertTrue( $result2['success'] );
	}

	public function test_verify_code_correct() {
		$phone = '05321234567';
		$this->otp->send_code( $phone, 'registration' );
		$code = $this->extract_last_code();
		$this->assertNotNull( $code );

		$result = $this->otp->verify_code( $phone, 'registration', $code );
		$this->assertTrue( $result['valid'] );
		$this->assertSame( '', $result['error'] );

		// is_verified should be true.
		$this->assertTrue( $this->otp->is_verified( $phone, 'registration' ) );

		// Second verify with same code should fail (code consumed).
		$result2 = $this->otp->verify_code( $phone, 'registration', $code );
		$this->assertFalse( $result2['valid'] );
		$this->assertSame( 'expired', $result2['error'] );
	}

	public function test_verify_code_wrong() {
		$phone = '05321234567';
		$this->otp->send_code( $phone, 'registration' );
		$code = $this->extract_last_code();

		// Wrong code.
		$result = $this->otp->verify_code( $phone, 'registration', '000000' );
		$this->assertFalse( $result['valid'] );
		$this->assertSame( 'wrong_code', $result['error'] );
	}

	public function test_verify_code_max_attempts() {
		$phone = '05321234567';
		$this->otp->send_code( $phone, 'registration' );
		$code = $this->extract_last_code();

		// Make max_attempts wrong guesses.
		for ( $i = 0; $i < 5; $i++ ) {
			$result = $this->otp->verify_code( $phone, 'registration', '111111' );
			$this->assertFalse( $result['valid'] );
			if ( $i < 4 ) {
				$this->assertSame( 'wrong_code', $result['error'] );
			} else {
				$this->assertSame( 'too_many_attempts', $result['error'] );
			}
		}

		// Now even correct code should fail (record deleted).
		$result = $this->otp->verify_code( $phone, 'registration', $code );
		$this->assertFalse( $result['valid'] );
		$this->assertSame( 'expired', $result['error'] );
	}

	public function test_verify_code_expiry() {
		$phone = '05321234567';
		$this->otp->send_code( $phone, 'registration' );
		$code = $this->extract_last_code();

		// Advance time past expiry (300 seconds).
		$this->otp->time += 301;

		$result = $this->otp->verify_code( $phone, 'registration', $code );
		$this->assertFalse( $result['valid'] );
		$this->assertSame( 'expired', $result['error'] );
	}

	/**
	 * @dataProvider invalid_code_formats
	 */
	public function test_verify_code_invalid_format( $code ) {
		$phone = '05321234567';
		$this->otp->send_code( $phone, 'registration' );

		$result = $this->otp->verify_code( $phone, 'registration', $code );
		$this->assertFalse( $result['valid'] );
		$this->assertSame( 'invalid_format', $result['error'] );
	}

	public function test_verification_bound_to_purpose_and_context() {
		$phone = '05321234567';
		$this->otp->send_code( $phone, 'checkout' );
		$code = $this->extract_last_code();

		// Verify for checkout.
		$result = $this->otp->verify_code( $phone, 'checkout', $code );
		$this->assertTrue( $result['valid'] );

		// Should not be verified for registration.
		$this->assertFalse( $this->otp->is_verified( $phone, 'registration' ) );
	}

	public function test_consume_verified_clears_flag() {
		$phone = '05321234567';
		$this->otp->send_code( $phone, 'registration' );
		$code = $this->extract_last_code();

		$this->otp->verify_code( $phone, 'registration', $code );
		$this->assertTrue( $this->otp->is_verified( $phone, 'registration' ) );

		$this->otp->consume_verified( $phone, 'registration' );
		$this->assertFalse( $this->otp->is_verified( $phone, 'registration' ) );
	}
}