<?php
/**
 * Phone normalisation and validation utilities.
 *
 * @package KolaySMS_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pure helper for Turkish mobile phone numbers (no WordPress functions).
 */
class KolaySMS_Phone {

	/**
	 * Normalise a phone number to the 905XXXXXXXXX format.
	 *
	 * Accepts inputs such as "0532 123 45 67", "+90 532 123 45 67",
	 * "0090 532 123 45 67", "532-123-4567" and "905321234567".
	 *
	 * @param mixed $input Raw phone number.
	 * @return string Normalised 12-digit number, or an empty string when invalid.
	 */
	public static function normalize( $input ) {
		if ( ! is_scalar( $input ) || is_bool( $input ) ) {
			return '';
		}

		$digits = preg_replace( '/\D+/', '', (string) $input );

		if ( 0 === strpos( $digits, '00' ) ) {
			$digits = substr( $digits, 2 ); // International "00" prefix.
		}

		if ( 12 === strlen( $digits ) && 0 === strpos( $digits, '90' ) ) {
			$national = substr( $digits, 2 );
		} elseif ( 11 === strlen( $digits ) && 0 === strpos( $digits, '0' ) ) {
			$national = substr( $digits, 1 );
		} elseif ( 10 === strlen( $digits ) ) {
			$national = $digits;
		} else {
			return '';
		}

		if ( ! preg_match( '/^5\d{9}$/', $national ) ) {
			return ''; // Not a mobile number (landlines start with 2, 3, 4).
		}

		return '90' . $national;
	}

	/**
	 * Whether the input is a valid Turkish mobile number.
	 *
	 * @param mixed $input Raw phone number.
	 * @return bool
	 */
	public static function is_valid( $input ) {
		return '' !== self::normalize( $input );
	}

	/**
	 * Mask the middle of a normalised number, e.g. 90532****567.
	 *
	 * @param string $normalized Normalised number.
	 * @return string
	 */
	public static function mask( $normalized ) {
		$normalized = (string) $normalized;
		if ( ! preg_match( '/^\d{12}$/', $normalized ) ) {
			return $normalized;
		}
		return substr( $normalized, 0, 5 ) . '****' . substr( $normalized, 9 );
	}
}
