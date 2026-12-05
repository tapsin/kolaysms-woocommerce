<?php
defined( 'ABSPATH' ) || exit;

class PhoneTest extends KolaySMS_TestCase {

	/**
	 * Data provider for normalize() valid inputs.
	 *
	 * @return array[]
	 */
	public function provider_valid_normalize() {
		return array(
			'with spaces'           => array( '0532 123 45 67', '905321234567' ),
			'without spaces'        => array( '05321234567', '905321234567' ),
			'with +90 and spaces'   => array( '+90 532 123 45 67', '905321234567' ),
			'with 0090 and spaces'  => array( '0090 532 123 45 67', '905321234567' ),
			'full 90 prefix'        => array( '905321234567', '905321234567' ),
			'with dashes'           => array( '532-123-4567', '905321234567' ),
			'with parentheses'      => array( '(532) 123 45 67', '905321234567' ),
			'with spaces only'      => array( '532 123 45 67', '905321234567' ),
			'integer input'         => array( 5321234567, '905321234567' ),
		);
	}

	/**
	 * Data provider for normalize() invalid inputs.
	 *
	 * @return array[]
	 */
	public function provider_invalid_normalize() {
		return array(
			'empty string'      => array( '', '' ),
			'null'              => array( null, '' ),
			'array'             => array( array(), '' ),
			'landline'          => array( '0216 123 45 67', '' ),
			'too short'         => array( '12345', '' ),
			'US number'         => array( '+1 415 555 2671', '' ),
			'9 digits'          => array( '5321234', '' ),
			'too long'          => array( '90532123456789', '' ),
			'non-numeric'       => array( 'abc', '' ),
		);
	}

	/**
	 * Data provider for is_valid().
	 *
	 * @return array[]
	 */
	public function provider_is_valid() {
		return array(
			'valid 1' => array( '0532 123 45 67', true ),
			'valid 2' => array( '905321234567', true ),
			'invalid' => array( '0216 123 45 67', false ),
			'empty'   => array( '', false ),
		);
	}

	/**
	 * Test normalize() with valid inputs.
	 *
	 * @dataProvider provider_valid_normalize
	 */
	public function test_normalize_valid( $input, $expected ) {
		$this->assertSame( $expected, KolaySMS_Phone::normalize( $input ) );
	}

	/**
	 * Test normalize() with invalid inputs.
	 *
	 * @dataProvider provider_invalid_normalize
	 */
	public function test_normalize_invalid( $input, $expected ) {
		$this->assertSame( $expected, KolaySMS_Phone::normalize( $input ) );
	}

	/**
	 * Test is_valid().
	 *
	 * @dataProvider provider_is_valid
	 */
	public function test_is_valid( $input, $expected ) {
		$this->assertSame( $expected, KolaySMS_Phone::is_valid( $input ) );
	}

	public function test_mask() {
		$this->assertSame( '90532****567', KolaySMS_Phone::mask( '905321234567' ) );
		$this->assertSame( '123', KolaySMS_Phone::mask( '123' ) );
	}
}