<?php
defined( 'ABSPATH' ) || exit;

class TrackingTest extends KolaySMS_TestCase {

	/**
	 * Data provider for get_for_order tests.
	 *
	 * @return array[]
	 */
	public function provider_get_for_order() {
		return array(
			'primary meta wins' => array(
				'meta' => array(
					'_kolaysms_tracking_number' => 'PRIMARY123',
					'_tracking_number'          => 'SECONDARY456',
				),
				'expected' => 'PRIMARY123',
			),
			'fallback to _tracking_number' => array(
				'meta' => array(
					'_tracking_number' => 'TRACK789',
				),
				'expected' => 'TRACK789',
			),
			'fallback to tracking_number (no underscore)' => array(
				'meta' => array(
					'tracking_number' => 'TRACK999',
				),
				'expected' => 'TRACK999',
			),
			'fallback to _aftership_tracking_number' => array(
				'meta' => array(
					'_aftership_tracking_number' => 'AFTERSHIP111',
				),
				'expected' => 'AFTERSHIP111',
			),
			'fallback to _wc_shipment_tracking_items array of arrays' => array(
				'meta' => array(
					'_wc_shipment_tracking_items' => array(
						array( 'tracking_number' => '' ),
						array( 'tracking_number' => 'WCARRAY222' ),
						array( 'tracking_number' => 'WCARRAY333' ),
					),
				),
				'expected' => 'WCARRAY222',
			),
			'fallback to _wc_shipment_tracking_items array of objects' => array(
				'meta' => array(
					'_wc_shipment_tracking_items' => array(
						(object) array( 'tracking_number' => '' ),
						(object) array( 'tracking_number' => 'WCOBJECT444' ),
					),
				),
				'expected' => 'WCOBJECT444',
			),
			'empty when no tracking meta' => array(
				'meta' => array(),
				'expected' => '',
			),
			'empty string when meta exists but empty' => array(
				'meta' => array(
					'_kolaysms_tracking_number' => '',
				),
				'expected' => '',
			),
			'junk array in simple key returns empty' => array(
				'meta' => array(
					'_kolaysms_tracking_number' => array( 'foo' => 'bar' ),
				),
				'expected' => '',
			),
			'junk object in simple key returns empty' => array(
				'meta' => array(
					'_tracking_number' => (object) array( 'foo' => 'bar' ),
				),
				'expected' => '',
			),
			'whitespace trimmed' => array(
				'meta' => array(
					'_kolaysms_tracking_number' => '  TRIMMED555  ',
				),
				'expected' => 'TRIMMED555',
			),
		);
	}

	/**
	 * @dataProvider provider_get_for_order
	 */
	public function test_get_for_order( array $meta, $expected ) {
		$order = new class( $meta ) {
			private $meta;
			public function __construct( array $meta ) {
				$this->meta = $meta;
			}
			public function get_meta( $key ) {
				return isset( $this->meta[ $key ] ) ? $this->meta[ $key ] : '';
			}
		};

		$result = KolaySMS_Tracking::get_for_order( $order );
		$this->assertSame( $expected, $result );
	}
}
