<?php
/**
 * KolaySMS OTP Service
 *
 * Handles one-time password generation, sending, verification and rate limiting.
 * This class has no WooCommerce dependencies and uses only WordPress core functions.
 *
 * @package KolaySMS_For_WooCommerce
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * KolaySMS_OTP class.
 */
class KolaySMS_OTP {

	/**
	 * Sender instance.
	 *
	 * @var object Object with send( $phone, $message, $context = '' ) method.
	 */
	private $sender;

	/**
	 * Configuration options.
	 *
	 * @var array
	 */
	private $options = array();

	/**
	 * Constructor.
	 *
	 * @param object $sender  Sender instance with send() method.
	 * @param array  $options Configuration options.
	 *                        Keys: expiry, cooldown, max_sends, max_attempts, template, site_name, verified_ttl.
	 */
	public function __construct( $sender, array $options = array() ) {
		$this->sender = $sender;

		$defaults = array(
			'expiry'       => 300,   // seconds.
			'cooldown'     => 60,    // seconds.
			'max_sends'    => 5,     // per hour.
			'max_attempts' => 5,     // per code.
			'template'     => '{site_name}: your verification code is {code}. It is valid for {minutes} minutes.',
			'site_name'    => isset( $options['site_name'] ) ? (string) $options['site_name'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'verified_ttl' => 900,   // seconds.
		);

		// Merge and clamp to sane ranges.
		$options = array_merge( $defaults, $options );

		$options['expiry']       = (int) $options['expiry'];
		$options['cooldown']     = (int) $options['cooldown'];
		$options['max_sends']    = (int) $options['max_sends'];
		$options['max_attempts'] = (int) $options['max_attempts'];
		$options['verified_ttl'] = (int) $options['verified_ttl'];

		if ( $options['expiry'] < 60 ) {
			$options['expiry'] = 60;
		} elseif ( $options['expiry'] > 1800 ) {
			$options['expiry'] = 1800;
		}

		if ( $options['cooldown'] < 0 ) {
			$options['cooldown'] = 0;
		} elseif ( $options['cooldown'] > 600 ) {
			$options['cooldown'] = 600;
		}

		if ( $options['max_sends'] < 1 ) {
			$options['max_sends'] = 1;
		} elseif ( $options['max_sends'] > 20 ) {
			$options['max_sends'] = 20;
		}

		if ( $options['max_attempts'] < 1 ) {
			$options['max_attempts'] = 1;
		} elseif ( $options['max_attempts'] > 10 ) {
			$options['max_attempts'] = 10;
		}

		if ( $options['verified_ttl'] < 60 ) {
			$options['verified_ttl'] = 60;
		} elseif ( $options['verified_ttl'] > 86400 ) {
			$options['verified_ttl'] = 86400;
		}

		$this->options = $options;
	}

	/**
	 * Send an OTP code to the given phone number.
	 *
	 * @param string $phone      Phone number in any format.
	 * @param string $purpose    Purpose string, e.g. 'registration' or 'checkout'.
	 * @param string $context_id Optional context identifier (e.g. session id).
	 * @return array Result array with keys: success (bool), error (string), retry_after (int), message_key (string).
	 */
	public function send_code( $phone, $purpose, $context_id = '' ) {
		$normalized = KolaySMS_Phone::normalize( $phone );
		if ( empty( $normalized ) ) {
			return array(
				'success'     => false,
				'error'       => 'invalid_phone',
				'retry_after' => 0,
				'message_key' => 'invalid_phone',
			);
		}

		// Cooldown check.
		$cooldown_key = 'kolaysms_otp_cd_' . md5( $normalized );
		$cooldown_ts  = get_transient( $cooldown_key );
		if ( false !== $cooldown_ts ) {
			$retry_after = (int) $cooldown_ts - $this->now();
			if ( $retry_after > 0 ) {
				return array(
					'success'     => false,
					'error'       => 'cooldown',
					'retry_after' => $retry_after,
					'message_key' => 'cooldown',
				);
			}
		}

		// Hourly rate limit.
		$hourly_key = 'kolaysms_otp_hr_' . md5( $normalized );
		$sent_count = get_transient( $hourly_key );
		$sent_count = false === $sent_count ? 0 : (int) $sent_count;
		if ( $sent_count >= $this->options['max_sends'] ) {
			return array(
				'success'     => false,
				'error'       => 'rate_limited',
				'retry_after' => HOUR_IN_SECONDS,
				'message_key' => 'rate_limited',
			);
		}

		// Generate 6-digit code.
		$code = sprintf( '%06d', random_int( 0, 999999 ) );

		// Store hashed code with attempts and expiry.
		$record_key = $this->key( $normalized, $purpose, $context_id );
		$hash_key   = wp_salt( 'auth' ) . $normalized . $purpose . $context_id;
		$hash       = hash_hmac( 'sha256', $code, $hash_key );

		$record = array(
			'hash'     => $hash,
			'attempts' => 0,
			'expires'  => $this->now() + $this->options['expiry'],
		);

		set_transient( $record_key, $record, $this->options['expiry'] );

		// Render message.
		$minutes = (int) ceil( $this->options['expiry'] / 60 );
		$message = KolaySMS_Template::render(
			$this->options['template'],
			array(
				'code'      => $code,
				'minutes'   => (string) $minutes,
				'site_name' => $this->options['site_name'],
			)
		);

		// Send via sender.
		$result = $this->sender->send( $normalized, $message, 'otp' );

		if ( empty( $result['success'] ) ) {
			// Clean up on send failure.
			delete_transient( $record_key );
			return array(
				'success'     => false,
				'error'       => 'send_failed',
				'retry_after' => 0,
				'message_key' => 'send_failed',
			);
		}

		// Set cooldown.
		if ( $this->options['cooldown'] > 0 ) {
			set_transient( $cooldown_key, $this->now() + $this->options['cooldown'], $this->options['cooldown'] );
		}

		// Increment hourly counter.
		$new_count = $sent_count + 1;
		set_transient( $hourly_key, $new_count, HOUR_IN_SECONDS );

		return array(
			'success'     => true,
			'error'       => '',
			'retry_after' => 0,
			'message_key' => 'sent',
		);
	}

	/**
	 * Verify an OTP code.
	 *
	 * @param string $phone      Phone number in any format.
	 * @param string $purpose    Purpose string.
	 * @param string $code       User provided code.
	 * @param string $context_id Optional context identifier.
	 * @return array Result array with keys: valid (bool), error (string).
	 */
	public function verify_code( $phone, $purpose, $code, $context_id = '' ) {
		$normalized = KolaySMS_Phone::normalize( $phone );
		if ( empty( $normalized ) ) {
			return array(
				'valid' => false,
				'error' => 'invalid_phone',
			);
		}

		$code = trim( (string) $code );
		if ( ! preg_match( '/^\d{6}$/', $code ) ) {
			return array(
				'valid' => false,
				'error' => 'invalid_format',
			);
		}

		$record_key = $this->key( $normalized, $purpose, $context_id );
		$record     = get_transient( $record_key );

		if ( false === $record ) {
			return array(
				'valid' => false,
				'error' => 'expired',
			);
		}

		// Check expiry.
		if ( $this->now() > $record['expires'] ) {
			delete_transient( $record_key );
			return array(
				'valid' => false,
				'error' => 'expired',
			);
		}

		// Check attempts.
		if ( $record['attempts'] >= $this->options['max_attempts'] ) {
			delete_transient( $record_key );
			return array(
				'valid' => false,
				'error' => 'too_many_attempts',
			);
		}

		// Verify hash.
		$hash_key      = wp_salt( 'auth' ) . $normalized . $purpose . $context_id;
		$expected_hash = hash_hmac( 'sha256', $code, $hash_key );

		if ( ! hash_equals( $record['hash'], $expected_hash ) ) {
			// Increment attempts and save with remaining TTL.
			++$record['attempts'];
			$ttl = $record['expires'] - $this->now();
			if ( $ttl < 1 ) {
				$ttl = 1;
			}
			set_transient( $record_key, $record, $ttl );

			if ( $record['attempts'] >= $this->options['max_attempts'] ) {
				delete_transient( $record_key );
				return array(
					'valid' => false,
					'error' => 'too_many_attempts',
				);
			}

			return array(
				'valid' => false,
				'error' => 'wrong_code',
			);
		}

		// Success: delete code record and set verified flag.
		delete_transient( $record_key );

		$verified_key = 'kolaysms_otpv_' . md5( $normalized . '|' . $purpose . '|' . $context_id );
		set_transient( $verified_key, true, $this->options['verified_ttl'] );

		return array(
			'valid' => true,
			'error' => '',
		);
	}

	/**
	 * Check if a phone number has a valid verified flag for the given purpose.
	 *
	 * @param string $phone      Phone number in any format.
	 * @param string $purpose    Purpose string.
	 * @param string $context_id Optional context identifier.
	 * @return bool True if verified, false otherwise.
	 */
	public function is_verified( $phone, $purpose, $context_id = '' ) {
		$normalized = KolaySMS_Phone::normalize( $phone );
		if ( empty( $normalized ) ) {
			return false;
		}

		$verified_key = 'kolaysms_otpv_' . md5( $normalized . '|' . $purpose . '|' . $context_id );
		return (bool) get_transient( $verified_key );
	}

	/**
	 * Consume (delete) the verified flag for a phone number and purpose.
	 *
	 * @param string $phone      Phone number in any format.
	 * @param string $purpose    Purpose string.
	 * @param string $context_id Optional context identifier.
	 * @return void
	 */
	public function consume_verified( $phone, $purpose, $context_id = '' ) {
		$normalized = KolaySMS_Phone::normalize( $phone );
		if ( empty( $normalized ) ) {
			return;
		}

		$verified_key = 'kolaysms_otpv_' . md5( $normalized . '|' . $purpose . '|' . $context_id );
		delete_transient( $verified_key );
	}

	/**
	 * Get current timestamp.
	 * Overridable for testing.
	 *
	 * @return int Current Unix timestamp.
	 */
	protected function now() {
		return time();
	}

	/**
	 * Generate a transient key for storing OTP records.
	 *
	 * @param string $phone      Normalized phone number.
	 * @param string $purpose    Purpose string.
	 * @param string $context_id Context identifier.
	 * @return string Transient key.
	 */
	protected function key( $phone, $purpose, $context_id ) {
		return 'kolaysms_otp_' . md5( $phone . '|' . $purpose . '|' . $context_id );
	}
}
