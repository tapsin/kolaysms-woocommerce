<?php
/**
 * KolaySMS Template class for rendering SMS templates.
 *
 * @package KolaySMS_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * KolaySMS_Template - Pure PHP template rendering for SMS messages.
 *
 * Provides placeholder replacement, ASCII transliteration, and placeholder listing.
 *
 * @package KolaySMS_for_WooCommerce
 * @since  1.0.0
 */
class KolaySMS_Template {

	/**
	 * List of available placeholder tags (with braces).
	 *
	 * @return array
	 * @since  1.0.0
	 */
	public static function placeholders(): array {
		return array(
			'{order_id}',
			'{customer_name}',
			'{total}',
			'{status}',
			'{site_name}',
			'{tracking_number}',
		);
	}

	/**
	 * Render a template string by replacing placeholders with provided values.
	 *
	 * Single-pass replacement: each placeholder is replaced at most once,
	 * and values containing literal braces are not re-substituted.
	 *
	 * Control characters and newlines in values are converted to a single space.
	 * After all replacements, runs of spaces/tabs are collapsed into one space,
	 * and the result is trimmed.
	 *
	 * @param string $template Template containing {placeholders}.
	 * @param array  $vars     Map of placeholder names (with braces) to scalar values.
	 *
	 * @return string Rendered template.
	 * @since  1.0.0
	 */
	public static function render( string $template, array $vars ): string {
		$result = preg_replace_callback(
			'/\{([a-z_]+)\}/',
			function ( $matches ) use ( $vars ) {
				$key = $matches[1];

				if ( array_key_exists( $key, $vars ) ) {
					$value = (string) $vars[ $key ];
					// Convert control characters and newlines to a single space.
					$value = preg_replace( '/[\x00-\x1F\x7F]/', ' ', $value );

					return $value;
				}

				// Unknown placeholder left as-is.
				return $matches[0];
			},
			$template
		);

		// Collapse runs of spaces/tabs into a single space.
		$result = preg_replace( '/[ \t]+/', ' ', $result );

		// Trim the final result.
		$result = trim( $result );

		return $result;
	}

	/**
	 * Transliterate Turkish (and extended) characters to ASCII equivalents.
	 *
	 * Uses strtr with a UTF-8 safe table. No iconv usage.
	 *
	 * @param string $text Input text.
	 *
	 * @return string Transliterated text containing only ASCII equivalents.
	 * @since  1.0.0
	 */
	public static function to_ascii( string $text ): string {
		$table = array(
			'ç' => 'c',
			'Ç' => 'C',
			'ğ' => 'g',
			'Ğ' => 'G',
			'ı' => 'i',
			'İ' => 'I',
			'ö' => 'o',
			'Ö' => 'O',
			'ş' => 's',
			'Ş' => 'S',
			'ü' => 'u',
			'Ü' => 'U',
		);

		return strtr( $text, $table );
	}
}
