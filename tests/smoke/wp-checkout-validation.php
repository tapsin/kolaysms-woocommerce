<?php
$ref = new ReflectionClass( 'KolaySMS_Plugin' ); $p = $ref->getMethod( 'instance' )->invoke( null );
$g = function ( $n ) use ( $ref, $p ) { $pr = $ref->getProperty( $n ); $pr->setAccessible( true ); return $pr->getValue( $p ); };
$v = $g( 'verification' ); $otp = $g( 'otp' );
$_COOKIE['kolaysms_ctx'] = str_repeat( 'a', 32 );
$e = new WP_Error(); $v->validate_checkout( array( 'billing_phone' => '0532 444 55 66' ), $e );
echo 'unverified -> errors: ' . count( $e->get_error_codes() ) . ' (' . implode( ',', $e->get_error_codes() ) . ")\n";
$otp->send_code( '05324445566', 'checkout', str_repeat( 'a', 32 ) );
preg_match( '/code is (\d{6})/', (string) file_get_contents( '/tmp/wp/sms.log' ) ? array_slice( file( '/tmp/wp/sms.log' ), -1 )[0] : '', $m );
echo 'verify: ' . json_encode( $otp->verify_code( '05324445566', 'checkout', $m[1], str_repeat( 'a', 32 ) ) ) . "\n";
$e = new WP_Error(); $v->validate_checkout( array( 'billing_phone' => '0532 444 55 66' ), $e ); echo 'verified -> errors: ' . count( $e->get_error_codes() ) . "\n";
$e = new WP_Error(); $v->validate_checkout( array( 'billing_phone' => '0532 999 99 99' ), $e ); echo 'other phone -> errors: ' . count( $e->get_error_codes() ) . "\n";
$v->on_order_processed( 1, array( 'billing_phone' => '0532 444 55 66' ) );
$e = new WP_Error(); $v->validate_checkout( array( 'billing_phone' => '0532 444 55 66' ), $e ); echo 'after order processed (consumed) -> errors: ' . count( $e->get_error_codes() ) . "\n";
