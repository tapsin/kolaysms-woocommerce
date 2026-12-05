<?php
/**
 * PHPUnit bootstrap (no WordPress needed; WP functions are stubbed per test).
 *
 * @package KolaySMS_For_WooCommerce
 */

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'MINUTE_IN_SECONDS', 60 );

require_once __DIR__ . '/KolaySMS_TestCase.php';
foreach ( glob( dirname( __DIR__ ) . '/includes/class-kolaysms-*.php' ) as $kolaysms_file ) {
	require_once $kolaysms_file;
}
