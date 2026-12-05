<?php
/**
 * KolaySMS Logger class.
 *
 * Handles logging of SMS messages to a custom database table.
 *
 * @package KolaySMS_For_WooCommerce
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Custom log table; the name is built from $wpdb->prefix and values are prepared.

/**
 * KolaySMS_Logger class.
 */
class KolaySMS_Logger {

	/**
	 * Settings instance.
	 *
	 * @var KolaySMS_Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param KolaySMS_Settings $settings Settings instance.
	 */
	public function __construct( $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Get the database table name.
	 *
	 * @return string Table name.
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'kolaysms_log';
	}

	/**
	 * Create the log table.
	 *
	 * Uses dbDelta to create or update the table schema.
	 *
	 * @return void
	 */
	public static function create_table() {
		global $wpdb;

		$table_name      = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table_name (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			phone varchar(20) NOT NULL DEFAULT '',
			message text NOT NULL,
			status varchar(10) NOT NULL DEFAULT '',
			context varchar(30) NOT NULL DEFAULT '',
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			error_code varchar(40) NOT NULL DEFAULT '',
			response text NOT NULL,
			message_id varchar(64) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY created_at (created_at)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Log an SMS attempt.
	 *
	 * @param string $phone      Normalized phone number.
	 * @param string $message    Message content (or placeholder for OTP).
	 * @param string $status     'sent' or 'failed'.
	 * @param string $context    Context identifier (e.g., 'order_status', 'admin_new_order', 'otp').
	 * @param int    $order_id   Related order ID, 0 if none.
	 * @param string $error      Error code if failed.
	 * @param string $response    Raw API response (truncated to 1000 chars). On failure this is the error body.
	 * @param string $message_id  KolaySMS message ID parsed from a successful body.
	 * @return void
	 */
	public function log( $phone, $message, $status, $context = '', $order_id = 0, $error = '', $response = '', $message_id = '' ) {
		if ( 'yes' !== $this->settings->get( 'log_enabled', 'yes' ) ) {
			return;
		}

		global $wpdb;

		$phone      = sanitize_text_field( $phone );
		$message    = (string) $message;
		$status     = sanitize_text_field( $status );
		$context    = sanitize_text_field( $context );
		$order_id   = absint( $order_id );
		$error      = sanitize_text_field( $error );
		$response   = (string) $response;
		$message_id = sanitize_text_field( $message_id );

		// Truncate response to 1000 characters (failure bodies are stored here as the error).
		$response   = mb_substr( $response, 0, 1000 );
		$message    = mb_substr( $message, 0, 1000 );
		$message_id = mb_substr( $message_id, 0, 64 );

		$wpdb->insert(
			self::table_name(),
			array(
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
				'phone'      => $phone,
				'message'    => $message,
				'status'     => $status,
				'context'    => $context,
				'order_id'   => $order_id,
				'error_code' => $error,
				'response'   => $response,
				'message_id' => $message_id,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);
	}

	/**
	 * Retrieve recent log entries.
	 *
	 * @param int $limit  Number of entries to retrieve (1-200).
	 * @param int $offset Offset for pagination.
	 * @return array Array of log entries (ARRAY_A), newest first.
	 */
	public function get_recent( $limit = 50, $offset = 0 ) {
		global $wpdb;

		$limit  = absint( $limit );
		$offset = absint( $offset );

		if ( $limit < 1 ) {
			$limit = 1;
		} elseif ( $limit > 200 ) {
			$limit = 200;
		}

		$sql = $wpdb->prepare(
			"SELECT * FROM {$wpdb->prefix}kolaysms_log ORDER BY created_at DESC LIMIT %d OFFSET %d",
			$limit,
			$offset
		);

		return $wpdb->get_results( $sql, ARRAY_A );
	}

	/**
	 * Get total count of log entries.
	 *
	 * @return int Total number of rows.
	 */
	public function count() {
		global $wpdb;

		$count = $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}kolaysms_log" );

		return absint( $count );
	}

	/**
	 * Purge log entries older than retention period.
	 *
	 * @return int Number of rows deleted.
	 */
	public function purge_old() {
		$retention_days = absint( $this->settings->get( 'log_retention_days', 30 ) );

		if ( 0 === $retention_days ) {
			return 0;
		}

		if ( $retention_days > 365 ) {
			$retention_days = 365;
		}

		global $wpdb;

		$threshold = gmdate( 'Y-m-d H:i:s', time() - ( $retention_days * DAY_IN_SECONDS ) );

		$sql = $wpdb->prepare(
			"DELETE FROM {$wpdb->prefix}kolaysms_log WHERE created_at < %s",
			$threshold
		);

		$result = $wpdb->query( $sql );

		return ( false === $result ) ? 0 : absint( $result );
	}

	/**
	 * Clear all log entries.
	 *
	 * Uses DELETE instead of TRUNCATE to comply with coding standards.
	 *
	 * @return void
	 */
	public function clear() {
		global $wpdb;

		$wpdb->query( "DELETE FROM {$wpdb->prefix}kolaysms_log" );
	}

	/**
	 * Schedule the daily purge cron event.
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'kolaysms_purge_log' ) ) {
			wp_schedule_event( time(), 'daily', 'kolaysms_purge_log' );
		}
	}

	/**
	 * Unschedule the daily purge cron event.
	 *
	 * @return void
	 */
	public static function unschedule() {
		$timestamp = wp_next_scheduled( 'kolaysms_purge_log' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'kolaysms_purge_log' );
		}
	}
}
// phpcs:enable
