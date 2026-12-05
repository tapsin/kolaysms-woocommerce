<?php
/**
 * Uninstall routine: removes settings, log table, transients and cron events.
 * Order meta (tracking numbers) is intentionally kept.
 *
 * @package KolaySMS_For_WooCommerce
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

delete_option( 'kolaysms_settings' );
delete_option( 'kolaysms_db_version' );

$kolaysms_table = $wpdb->prefix . 'kolaysms_log';
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Dropping our own table on uninstall.
$wpdb->query( "DROP TABLE IF EXISTS `{$kolaysms_table}`" );

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Removing our own transients on uninstall.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_kolaysms_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_kolaysms_' ) . '%'
	)
);

wp_clear_scheduled_hook( 'kolaysms_purge_log' );
