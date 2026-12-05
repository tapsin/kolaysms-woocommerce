<?php
// Run with: wp eval-file tests/smoke/wp-smoke.php  (real WordPress + WooCommerce, HTTP mocked, no real SMS).
$calls = array();
add_filter( 'pre_http_request', function ( $pre, $args, $url ) use ( &$calls ) {
	if ( false !== strpos( $url, 'kolaysms.com.tr' ) ) {
		$calls[] = array( 'url' => $url, 'body' => $args['body'] );
		return array( 'headers' => array(), 'body' => 'ID:123', 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array(), 'filename' => null );
	}
	return $pre;
}, 10, 3 );

function chk( $label, $cond ) { echo ( $cond ? 'PASS ' : 'FAIL ' ) . $label . "\n"; if ( ! $cond ) { $GLOBALS['fails'] = ( $GLOBALS['fails'] ?? 0 ) + 1; } }


chk( 'class loaded', class_exists( 'KolaySMS_Order_Notifier' ) );

// Order status SMS.
$order = wc_create_order();
$order->set_billing_first_name( 'Ayse' ); $order->set_billing_last_name( 'Yilmaz' ); $order->set_billing_phone( '0532 123 45 67' );
$order->set_total( 150 ); $order->update_meta_data( '_kolaysms_tracking_number', 'TRK123' ); $order->save();
$order->update_status( 'processing' );
chk( 'processing SMS sent once', 1 === count( $calls ) );
chk( 'phone normalised in request', isset( $calls[0] ) && '905321234567' === $calls[0]['body']['numara'] );
chk( 'token posted', isset( $calls[0] ) && 'TESTTOKEN' === $calls[0]['body']['token'] );
echo '  message: ' . ( $calls[0]['body']['mesaj'] ?? '?' ) . "\n";
$order->update_status( 'completed' );
chk( 'completed SMS sent', 2 === count( $calls ) );
$order->update_status( 'cancelled' ); // disabled by default.
chk( 'cancelled not sent by default', 2 === count( $calls ) );
global $wpdb;
$rows = $wpdb->get_results( 'SELECT * FROM ' . KolaySMS_Logger::table_name(), ARRAY_A );
chk( 'log rows = 2 sent', 2 === count( $rows ) && 'sent' === $rows[0]['status'] );

// Admin new-order SMS via the checkout hook path.
$before = count( $calls );
$o2 = wc_create_order(); $o2->set_billing_phone( '5329998877' ); $o2->set_total( 20 ); $o2->save();
do_action( 'woocommerce_checkout_order_processed', $o2->get_id(), array(), $o2 );
do_action( 'woocommerce_checkout_order_processed', $o2->get_id(), array(), $o2 );
chk( 'admin new-order SMS exactly once', 1 === count( $calls ) - $before && '905551112233' === $calls[ $before ]['body']['numara'] );

// OTP flow through the service.
$plugin_otp = null;
$ref = new ReflectionClass( 'KolaySMS_Plugin' ); $p = $ref->getMethod( 'instance' )->invoke( null );
$prop = $ref->getProperty( 'otp' ); $prop->setAccessible( true ); $otp = $prop->getValue( $p );
$b = count( $calls );
$r = $otp->send_code( '0532 111 22 33', 'checkout', 'ctx1' );
chk( 'otp send ok', ! empty( $r['success'] ) );
preg_match( '/(\d{6})/', $calls[ $b ]['body']['mesaj'], $m );
chk( 'otp wrong code rejected', false === $otp->verify_code( '05321112233', 'checkout', '000000' === $m[1] ? '111111' : '000000', 'ctx1' )['valid'] );
chk( 'otp right code accepted', true === $otp->verify_code( '05321112233', 'checkout', $m[1], 'ctx1' )['valid'] );
chk( 'otp log hides message', 0 < (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . KolaySMS_Logger::table_name() . " WHERE context='otp' AND message='[OTP message hidden]'" ) && 0 === (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . KolaySMS_Logger::table_name() . ' WHERE message LIKE %s', '%' . $m[1] . '%' ) ) );

// Admin page rendering.
wp_set_current_user( 1 );
set_current_screen( 'woocommerce_page_kolaysms' );
ob_start(); ( new ReflectionMethod( 'KolaySMS_Admin', 'render_page' ) )->invoke( $GLOBALS['kolaysms_admin_probe'] ?? new KolaySMS_Admin( new KolaySMS_Settings(), new KolaySMS_Logger( new KolaySMS_Settings() ), new KolaySMS_Sender( new KolaySMS_Settings(), new KolaySMS_Logger( new KolaySMS_Settings() ) ) ) ); $html = ob_get_clean();
chk( 'settings page renders', false !== strpos( $html, 'kolaysms_settings[token]' ) && false === strpos( $html, 'TESTTOKEN' ) );
chk( 'token not echoed in page', false === strpos( $html, 'TESTTOKEN' ) );
$_GET['tab'] = 'log'; ob_start(); ( new ReflectionMethod( 'KolaySMS_Admin', 'render_page' ) )->invoke( new KolaySMS_Admin( new KolaySMS_Settings(), new KolaySMS_Logger( new KolaySMS_Settings() ), new KolaySMS_Sender( new KolaySMS_Settings(), new KolaySMS_Logger( new KolaySMS_Settings() ) ) ) ); $html = ob_get_clean();
chk( 'log tab renders rows', false !== strpos( $html, '905321234567' ) );
echo ( empty( $GLOBALS['fails'] ) ? 'ALL PASS' : $GLOBALS['fails'] . ' FAILED' ) . "\n";
