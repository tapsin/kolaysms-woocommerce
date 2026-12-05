<?php
defined( 'ABSPATH' ) || exit;

class TemplateTest extends KolaySMS_TestCase {

	/**
	 * Test that placeholders() returns the expected six order tags.
	 */
	public function test_placeholders_contains_six_order_tags() {
		$tags = KolaySMS_Template::placeholders();
		$this->assertIsArray( $tags );
		$this->assertCount( 6, $tags );
		$expected = array(
			'{order_id}',
			'{customer_name}',
			'{total}',
			'{status}',
			'{site_name}',
			'{tracking_number}',
		);
		$this->assertSame( $expected, $tags );
	}

	/**
	 * Data provider for render tests.
	 *
	 * @return array
	 */
	public function render_data_provider() {
		return array(
			// Basic replacement of all six placeholders.
			'basic_all_placeholders' => array(
				'{order_id} {customer_name} {total} {status} {site_name} {tracking_number}',
				array(
					'order_id'        => '123',
					'customer_name'   => 'John Doe',
					'total'           => '$100.00',
					'status'          => 'Processing',
					'site_name'       => 'My Shop',
					'tracking_number' => 'TRACK123',
				),
				'123 John Doe $100.00 Processing My Shop TRACK123',
			),
			// Unknown tag left as-is.
			'unknown_tag' => array(
				'Hello {unknown} world',
				array(),
				'Hello {unknown} world',
			),
			// Empty tracking_number collapses double spaces and trims.
			'empty_tracking_collapses_spaces' => array(
				'Order {order_id} tracking: {tracking_number}  end',
				array(
					'order_id'        => '456',
					'tracking_number' => '',
				),
				'Order 456 tracking: end',
			),
			// Value containing '{status}' is not re-substituted (single pass).
			'value_with_placeholder_not_resubstituted' => array(
				'Status: {status}',
				array(
					'status' => 'This is {status} inside',
				),
				'Status: This is {status} inside',
			),
			// Newline/control chars in value become one space.
			'newline_and_control_chars' => array(
				'Message: {message}',
				array(
					'message' => "Line1\nLine2\tLine3\rLine4",
				),
				'Message: Line1 Line2 Line3 Line4',
			),
			// Non-string scalar values (int, float) cast to string.
			'non_string_scalars' => array(
				'Count: {count}, Price: {price}',
				array(
					'count' => 42,
					'price' => 19.99,
				),
				'Count: 42, Price: 19.99',
			),
			// Multiple spaces and tabs collapsed.
			'multiple_spaces_and_tabs' => array(
				'{a}   {b}',
				array(
					'a' => 'foo',
					'b' => 'bar',
				),
				'foo bar',
			),
			// Trim leading/trailing spaces.
			'trim' => array(
				'  {a}  ',
				array( 'a' => 'x' ),
				'x',
			),
		);
	}

	/**
	 * @dataProvider render_data_provider
	 */
	public function test_render( $template, $vars, $expected ) {
		$result = KolaySMS_Template::render( $template, $vars );
		$this->assertSame( $expected, $result );
	}

	/**
	 * Test to_ascii transliteration for Turkish characters.
	 */
	public function test_to_ascii_turkish() {
		$input  = 'Çağrı İşlem Öğüt Şükür ığ';
		$expected = 'Cagri Islem Ogut Sukur ig';
		$result = KolaySMS_Template::to_ascii( $input );
		$this->assertSame( $expected, $result );
	}

	/**
	 * Test to_ascii with mixed case and non-Turkish characters unchanged.
	 */
	public function test_to_ascii_mixed() {
		$input  = 'ABC çĞıİöŞüÜ xyz';
		$expected = 'ABC cGiIoSuU xyz';
		$result = KolaySMS_Template::to_ascii( $input );
		$this->assertSame( $expected, $result );
	}

	/**
	 * Test to_ascii with empty string.
	 */
	public function test_to_ascii_empty() {
		$this->assertSame( '', KolaySMS_Template::to_ascii( '' ) );
	}
}