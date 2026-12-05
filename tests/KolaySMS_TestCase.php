<?php
/**
 * Base test case: Brain Monkey + in-memory WordPress stubs.
 *
 * @package KolaySMS_For_WooCommerce
 */

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

/**
 * Base class for plugin tests.
 */
abstract class KolaySMS_TestCase extends TestCase {

	/**
	 * In-memory transient store.
	 *
	 * @var array
	 */
	public static $transients = array();

	/**
	 * Set up Brain Monkey and common stubs.
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		self::$transients = array();

		Functions\stubs(
			array(
				'__'                  => null,
				'esc_html__'          => null,
				'esc_attr__'          => null,
				'sanitize_text_field' => static function ( $value ) {
					return trim( preg_replace( '/[\r\n\t ]+/', ' ', wp_strip_all_tags_stub( (string) $value ) ) );
				},
				'sanitize_textarea_field' => static function ( $value ) {
					return trim( wp_strip_all_tags_stub( (string) $value ) );
				},
				'sanitize_key'        => static function ( $value ) {
					return strtolower( preg_replace( '/[^a-zA-Z0-9_\-]/', '', (string) $value ) );
				},
				'wp_unslash'          => static function ( $value ) {
					return is_string( $value ) ? stripslashes( $value ) : $value;
				},
				'wp_salt'             => 'unit-test-salt',
			)
		);

		Functions\when( 'wp_parse_args' )->alias(
			static function ( $args, $defaults = array() ) {
				return array_merge( $defaults, is_array( $args ) ? $args : array() );
			}
		);
		Functions\when( 'absint' )->alias(
			static function ( $value ) {
				return abs( (int) $value );
			}
		);

		Functions\when( 'get_transient' )->alias(
			static function ( $key ) {
				return array_key_exists( $key, KolaySMS_TestCase::$transients ) ? KolaySMS_TestCase::$transients[ $key ] : false;
			}
		);
		Functions\when( 'set_transient' )->alias(
			static function ( $key, $value ) {
				KolaySMS_TestCase::$transients[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'delete_transient' )->alias(
			static function ( $key ) {
				unset( KolaySMS_TestCase::$transients[ $key ] );
				return true;
			}
		);
	}

	/**
	 * Tear down Brain Monkey.
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}
}

if ( ! function_exists( 'wp_strip_all_tags_stub' ) ) {
	/**
	 * Tiny stand-in for wp_strip_all_tags.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	function wp_strip_all_tags_stub( $text ) {
		return strip_tags( $text );
	}
}
