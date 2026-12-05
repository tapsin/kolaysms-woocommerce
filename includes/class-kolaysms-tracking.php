<?php
/**
 * KolaySMS Tracking Number handling.
 *
 * @package KolaySMS_For_WooCommerce
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles storage and retrieval of tracking numbers for orders.
 *
 * @since 1.0.0
 */
class KolaySMS_Tracking {

	/**
	 * Meta key used to store the tracking number on the order.
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const META_KEY = '_kolaysms_tracking_number';

	/**
	 * Retrieves a tracking number for the given order.
	 *
	 * Checks multiple possible meta keys in order of preference.
	 *
	 * @since 1.0.0
	 *
	 * @param WC_Order|object $order Order object (must have get_meta method).
	 * @return string Tracking number or empty string if none found.
	 */
	public static function get_for_order( $order ) {
		$keys = array(
			self::META_KEY,
			'_tracking_number',
			'tracking_number',
			'_aftership_tracking_number',
		);

		foreach ( $keys as $key ) {
			$value = '';
			if ( method_exists( $order, 'get_meta' ) ) {
				$value = $order->get_meta( $key, true );
			}

			if ( is_string( $value ) && '' !== trim( $value ) ) {
				return sanitize_text_field( $value );
			}
		}

		// Check _wc_shipment_tracking_items (array of items with tracking_number).
		$shipment_items = '';
		if ( method_exists( $order, 'get_meta' ) ) {
			$shipment_items = $order->get_meta( '_wc_shipment_tracking_items', true );
		}

		if ( is_array( $shipment_items ) ) {
			foreach ( $shipment_items as $item ) {
				$tracking = '';
				if ( is_array( $item ) && isset( $item['tracking_number'] ) ) {
					$tracking = $item['tracking_number'];
				} elseif ( is_object( $item ) && isset( $item->tracking_number ) ) {
					$tracking = $item->tracking_number;
				}

				if ( is_string( $tracking ) && '' !== trim( $tracking ) ) {
					return sanitize_text_field( $tracking );
				}
			}
		}

		return '';
	}

	/**
	 * Registers the meta box and save handler for the tracking number.
	 *
	 * @since 1.0.0
	 */
	public function register() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'save_meta_box' ), 10, 1 );
	}

	/**
	 * Adds the tracking number meta box to the order edit screen.
	 *
	 * @since 1.0.0
	 */
	public function add_meta_box() {
		$screen = 'shop_order';

		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screen = wc_get_page_screen_id( 'shop-order' );
		}

		add_meta_box(
			'kolaysms_tracking',
			__( 'KolaySMS tracking number', 'kolaysms-for-woocommerce' ),
			array( $this, 'render_meta_box' ),
			$screen,
			'side',
			'default'
		);
	}

	/**
	 * Renders the meta box HTML.
	 *
	 * @since 1.0.0
	 *
	 * @param WP_Post|WC_Order $post_or_order Post or order object.
	 */
	public function render_meta_box( $post_or_order ) {
		$order_id = 0;
		if ( $post_or_order instanceof WP_Post ) {
			$order_id = $post_or_order->ID;
		} elseif ( method_exists( $post_or_order, 'get_id' ) ) {
			$order_id = $post_or_order->get_id();
		}

		if ( ! $order_id ) {
			return;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$value = $order->get_meta( self::META_KEY, true );
		$value = is_string( $value ) ? $value : '';

		wp_nonce_field( 'kolaysms_tracking_save', 'kolaysms_tracking_nonce' );
		?>
		<p>
			<label for="kolaysms_tracking_number"><?php esc_html_e( 'Tracking number', 'kolaysms-for-woocommerce' ); ?></label>
			<input
				type="text"
				id="kolaysms_tracking_number"
				name="kolaysms_tracking_number"
				value="<?php echo esc_attr( $value ); ?>"
				style="width: 100%;"
				placeholder="<?php esc_attr_e( 'Enter tracking number', 'kolaysms-for-woocommerce' ); ?>"
			/>
			<span class="description"><?php esc_html_e( 'Used in SMS templates via {tracking_number}.', 'kolaysms-for-woocommerce' ); ?></span>
		</p>
		<?php
	}

	/**
	 * Saves the tracking number from the meta box.
	 *
	 * @since 1.0.0
	 *
	 * @param int $order_id Order ID.
	 */
	public function save_meta_box( $order_id ) {
		// Verify nonce.
		$nonce = isset( $_POST['kolaysms_tracking_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['kolaysms_tracking_nonce'] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'kolaysms_tracking_save' ) ) {
			return;
		}

		// Check capability.
		if ( ! current_user_can( 'edit_shop_order', $order_id ) ) {
			return;
		}

		// Sanitize input.
		$value = '';
		// Nonce verified above.
		if ( isset( $_POST['kolaysms_tracking_number'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$value = sanitize_text_field( wp_unslash( $_POST['kolaysms_tracking_number'] ) );
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$order->update_meta_data( self::META_KEY, $value );
		$order->save_meta_data();
	}
}
