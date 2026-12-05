<?php
/**
 * Tests for KolaySMS_Settings.
 *
 * @package KolaySMS_For_WooCommerce\Tests
 */

defined( 'ABSPATH' ) || exit;

use Brain\Monkey\Functions;

class SettingsTest extends KolaySMS_TestCase {

	/**
	 * Test that defaults() returns the expected structure and keys.
	 */
	public function test_defaults_structure() {
		$defaults = KolaySMS_Settings::defaults();

		$this->assertIsArray( $defaults );
		$this->assertArrayHasKey( 'token', $defaults );
		$this->assertArrayHasKey( 'enable_customer', $defaults );
		$this->assertArrayHasKey( 'enable_admin', $defaults );
		$this->assertArrayHasKey( 'admin_phone', $defaults );
		$this->assertArrayHasKey( 'statuses', $defaults );
		$this->assertArrayHasKey( 'admin_template', $defaults );
		$this->assertArrayHasKey( 'otp_registration', $defaults );
		$this->assertArrayHasKey( 'otp_checkout', $defaults );
		$this->assertArrayHasKey( 'otp_template', $defaults );
		$this->assertArrayHasKey( 'otp_expiry', $defaults );
		$this->assertArrayHasKey( 'otp_cooldown', $defaults );
		$this->assertArrayHasKey( 'otp_max_sends', $defaults );
		$this->assertArrayHasKey( 'otp_max_attempts', $defaults );
		$this->assertArrayHasKey( 'ascii_mode', $defaults );
		$this->assertArrayHasKey( 'log_enabled', $defaults );
		$this->assertArrayHasKey( 'log_retention_days', $defaults );

		// Check some default values.
		$this->assertSame( '', $defaults['token'] );
		$this->assertSame( 'yes', $defaults['enable_customer'] );
		$this->assertSame( 'no', $defaults['enable_admin'] );
		$this->assertSame( '', $defaults['admin_phone'] );
		$this->assertSame( 'yes', $defaults['ascii_mode'] );
		$this->assertSame( 'yes', $defaults['log_enabled'] );
		$this->assertSame( 30, $defaults['log_retention_days'] );
		$this->assertSame( 300, $defaults['otp_expiry'] );
		$this->assertSame( 60, $defaults['otp_cooldown'] );
		$this->assertSame( 5, $defaults['otp_max_sends'] );
		$this->assertSame( 5, $defaults['otp_max_attempts'] );

		// Statuses default structure.
		$this->assertIsArray( $defaults['statuses'] );
		$this->assertArrayHasKey( 'processing', $defaults['statuses'] );
		$this->assertArrayHasKey( 'completed', $defaults['statuses'] );
		$this->assertArrayHasKey( 'on-hold', $defaults['statuses'] );
		$this->assertArrayHasKey( 'cancelled', $defaults['statuses'] );
		$this->assertArrayHasKey( 'refunded', $defaults['statuses'] );
		foreach ( $defaults['statuses'] as $status ) {
			$this->assertArrayHasKey( 'enabled', $status );
			$this->assertArrayHasKey( 'template', $status );
		}
	}

	/**
	 * Test that all() merges stored options over defaults.
	 */
	public function test_all_merges_stored_over_defaults() {
		$stored = array(
			'token'            => 'test-token',
			'enable_customer'  => 'no',
			'statuses'         => array(
				'processing' => array( 'enabled' => 'no', 'template' => 'Custom processing template' ),
				'custom'     => array( 'enabled' => 'yes', 'template' => 'Custom status template' ),
			),
		);

		Functions\when( 'get_option' )->justReturn( $stored );

		$settings = new KolaySMS_Settings();
		$all = $settings->all();

		// Token should be from stored.
		$this->assertSame( 'test-token', $all['token'] );
		// enable_customer should be from stored.
		$this->assertSame( 'no', $all['enable_customer'] );
		// enable_admin should be from defaults (since not in stored).
		$this->assertSame( 'no', $all['enable_admin'] ); // default is 'no'
		// Statuses: processing should be overridden, completed should remain default, custom should be added.
		$this->assertSame( 'no', $all['statuses']['processing']['enabled'] );
		$this->assertSame( 'Custom processing template', $all['statuses']['processing']['template'] );
		$this->assertSame( 'yes', $all['statuses']['completed']['enabled'] ); // default
		$this->assertSame( 'yes', $all['statuses']['custom']['enabled'] );
		$this->assertSame( 'Custom status template', $all['statuses']['custom']['template'] );
	}

	/**
	 * Test get_status_config for known and unknown slugs.
	 */
	public function test_get_status_config() {
		$stored = array(
			'statuses' => array(
				'processing' => array( 'enabled' => 'no', 'template' => 'Proc template' ),
			),
		);
		Functions\when( 'get_option' )->justReturn( $stored );

		$settings = new KolaySMS_Settings();

		// Known slug (processing) - should return stored config.
		$config = $settings->get_status_config( 'processing' );
		$this->assertSame( 'no', $config['enabled'] );
		$this->assertSame( 'Proc template', $config['template'] );

		// Known slug (completed) - not in stored, should return default.
		$config = $settings->get_status_config( 'completed' );
		$this->assertSame( 'yes', $config['enabled'] );
		$this->assertNotEmpty( $config['template'] );

		// Unknown slug - should return generic default (enabled 'no', non-empty template).
		$config = $settings->get_status_config( 'unknown-status' );
		$this->assertSame( 'no', $config['enabled'] );
		$this->assertNotEmpty( $config['template'] );
	}

	/**
	 * Data provider for sanitize tests.
	 *
	 * @return array
	 */
	public function sanitize_data_provider() {
		return array(
			'empty_token_keeps_stored' => array(
				'input'    => array( 'token' => '' ),
				'stored'   => array( 'token' => 'stored-token' ),
				'expected' => array( 'token' => 'stored-token' ),
			),
			'new_token_overwrites' => array(
				'input'    => array( 'token' => 'new-token' ),
				'stored'   => array( 'token' => 'stored-token' ),
				'expected' => array( 'token' => 'new-token' ),
			),
			'invalid_phone_becomes_empty' => array(
				'input'    => array( 'admin_phone' => '123' ),
				'stored'   => array(),
				'expected' => array( 'admin_phone' => '' ),
			),
			'valid_phone_normalized' => array(
				'input'    => array( 'admin_phone' => '0532 123 45 67' ),
				'stored'   => array(),
				'expected' => array( 'admin_phone' => '905321234567' ),
			),
			'otp_expiry_clamped_max' => array(
				'input'    => array( 'otp_expiry' => 99999 ),
				'stored'   => array(),
				'expected' => array( 'otp_expiry' => 1800 ),
			),
			'otp_expiry_clamped_min' => array(
				'input'    => array( 'otp_expiry' => 10 ),
				'stored'   => array(),
				'expected' => array( 'otp_expiry' => 60 ),
			),
			'otp_cooldown_clamped_max' => array(
				'input'    => array( 'otp_cooldown' => 9999 ),
				'stored'   => array(),
				'expected' => array( 'otp_cooldown' => 600 ),
			),
			'otp_cooldown_clamped_min' => array(
				'input'    => array( 'otp_cooldown' => 1 ),
				'stored'   => array(),
				'expected' => array( 'otp_cooldown' => 30 ),
			),
			'log_retention_clamped_max' => array(
				'input'    => array( 'log_retention_days' => 9999 ),
				'stored'   => array(),
				'expected' => array( 'log_retention_days' => 365 ),
			),
			'log_retention_clamped_min' => array(
				'input'    => array( 'log_retention_days' => -5 ),
				'stored'   => array(),
				'expected' => array( 'log_retention_days' => 0 ),
			),
			'toggles_normalised_yes' => array(
				'input'    => array( 'enable_customer' => 'on', 'enable_admin' => 'true', 'ascii_mode' => '1' ),
				'stored'   => array(),
				'expected' => array( 'enable_customer' => 'yes', 'enable_admin' => 'yes', 'ascii_mode' => 'yes' ),
			),
			'toggles_normalised_no' => array(
				'input'    => array( 'enable_customer' => 'off', 'enable_admin' => 'false', 'ascii_mode' => '0' ),
				'stored'   => array(),
				'expected' => array( 'enable_customer' => 'no', 'enable_admin' => 'no', 'ascii_mode' => 'no' ),
			),
			'status_slug_sanitized' => array(
				'input'    => array( 'statuses' => array( 'Wc Foo!' => array( 'enabled' => 'yes', 'template' => 'Test' ) ) ),
				'stored'   => array(),
				'expected' => array( 'statuses' => array( 'wcfoo' => array( 'enabled' => 'yes', 'template' => 'Test' ) ) ),
			),
			'template_truncated_to_480' => array(
				'input'    => array( 'admin_template' => str_repeat( 'a', 500 ) ),
				'stored'   => array(),
				'expected' => array( 'admin_template' => str_repeat( 'a', 480 ) ),
			),
		);
	}

	/**
	 * @dataProvider sanitize_data_provider
	 */
	public function test_sanitize( $input, $stored, $expected ) {
		// Mock get_option to return stored options when the sanitizer calls it (for token fallback).
		Functions\when( 'get_option' )->justReturn( $stored );

		$settings = new KolaySMS_Settings();
		$sanitized = $settings->sanitize( $input );

		foreach ( $expected as $key => $value ) {
			$this->assertArrayHasKey( $key, $sanitized );
			$this->assertSame( $value, $sanitized[ $key ], "Key '$key' mismatch" );
		}
	}

	/**
	 * Test that default_template returns a non-empty string for known slugs.
	 */
	public function test_default_template() {
		$slugs = array( 'processing', 'completed', 'on-hold', 'cancelled', 'refunded', 'generic' );
		foreach ( $slugs as $slug ) {
			$template = KolaySMS_Settings::default_template( $slug );
			$this->assertIsString( $template );
			$this->assertNotEmpty( $template );
		}
	}
}
