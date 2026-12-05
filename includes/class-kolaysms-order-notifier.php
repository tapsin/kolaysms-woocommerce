<?php
/**
 * Order status and new-order SMS notifications.
 *
 * @package KolaySMS_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * KolaySMS Order Notifier
 *
 * Handles SMS notifications for WooCommerce order status changes and new orders.
 *
 * @package    KolaySMS_for_WooCommerce
 * @subpackage Includes
 * @author     KolaySMS Team
 * @license    GPL-2.0-or-later
 * @link       https://kolaysms.com.tr
 */
class KolaySMS_Order_Notifier {

	/**
	 * Settings.
	 *
	 * @var KolaySMS_Settings
	 */
	protected $settings;

	/**
	 * Sender service.
	 *
	 * @var KolaySMS_Sender
	 */
	protected $sender;

	/**
	 * KolaySMS_Order_Notifier constructor.
	 *
	 * @param KolaySMS_Settings $settings Settings instance.
	 * @param KolaySMS_Sender   $sender   Sender instance.
	 */
	public function __construct( KolaySMS_Settings $settings, KolaySMS_Sender $sender ) {
		$this->settings = $settings;
		$this->sender   = $sender;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_status_changed' ), 10, 4 );
		// Fire after items and totals exist (woocommerce_new_order can fire before the order is complete).
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'on_new_order' ), 10, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'on_new_order_object' ), 10, 1 );
	}

	/**
	 * Handle order status change notification.
	 *
	 * @param int           $order_id Order ID.
	 * @param string        $from     From status slug (without 'wc-' prefix).
	 * @param string        $to       To status slug (without 'wc-' prefix).
	 * @param WC_Order|null $order Order object.
	 * @return void
	 */
	public function on_status_changed( $order_id, $from, $to, $order = null ) {
		// If enable_customer !== 'yes' return.
		if ( 'yes' !== $this->settings->get( 'enable_customer' ) ) {
			return;
		}

		$config = $this->settings->get_status_config( $to );
		if ( 'yes' !== $config['enabled'] ) {
			return;
		}

		$order = $order ? $order : wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$phone   = $order->get_billing_phone();
		$message = KolaySMS_Template::render( $config['template'], $this->build_vars( $order, $to ) );

		/**
		 * Filters the customer SMS text. Return an empty string to skip sending.
		 *
		 * @param string   $message Rendered message.
		 * @param WC_Order $order   Order.
		 * @param string   $to      New status slug.
		 */
		$message = (string) apply_filters( 'kolaysms_order_message', $message, $order, $to );
		if ( '' === $message ) {
			return;
		}

		// An invalid phone is still passed on so the failure shows up in the log.
		$result = $this->sender->send( (string) $phone, $message, 'customer', (int) $order_id );

		$order->add_order_note(
			! empty( $result['success'] )
				? __( 'KolaySMS: customer SMS sent.', 'kolaysms-for-woocommerce' )
				: __( 'KolaySMS: customer SMS failed. See the KolaySMS log.', 'kolaysms-for-woocommerce' )
		);
	}

	/**
	 * Store API (block checkout) entry point.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public function on_new_order_object( $order ) {
		if ( $order instanceof WC_Order ) {
			$this->on_new_order( $order->get_id(), array(), $order );
		}
	}

	/**
	 * Send the admin "new order" SMS once per order.
	 *
	 * @param int           $order_id    Order ID.
	 * @param array         $posted_data Posted checkout data (unused).
	 * @param WC_Order|null $order       Order object.
	 * @return void
	 */
	public function on_new_order( $order_id, $posted_data = array(), $order = null ) {
		if ( 'yes' !== $this->settings->get( 'enable_admin' ) ) {
			return;
		}

		$admin_phone = KolaySMS_Phone::normalize( $this->settings->get( 'admin_phone' ) );
		if ( '' === $admin_phone ) {
			return;
		}

		$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order || $order->get_meta( '_kolaysms_admin_notified' ) ) {
			return;
		}

		$template = $this->settings->get( 'admin_template' );
		if ( '' === trim( (string) $template ) ) {
			$template = KolaySMS_Settings::defaults()['admin_template'];
		}
		$message = KolaySMS_Template::render( $template, $this->build_vars( $order, $order->get_status() ) );

		$result = $this->sender->send( $admin_phone, $message, 'admin_new_order', (int) $order->get_id() );

		if ( ! empty( $result['success'] ) ) {
			$order->update_meta_data( '_kolaysms_admin_notified', '1' );
			$order->save_meta_data();
		}
	}

	/**
	 * Build variables for template rendering.
	 *
	 * @param WC_Order $order Order object.
	 * @param string   $status_slug Status slug.
	 * @return array
	 */
	public function build_vars( $order, $status_slug ): array {
		$customer_name = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		if ( empty( $customer_name ) ) {
			$customer_name = __( 'Customer', 'kolaysms-for-woocommerce' );
		}

		$total = trim( str_replace( "\xC2\xA0", ' ', wp_strip_all_tags( html_entity_decode( $order->get_formatted_order_total(), ENT_QUOTES, 'UTF-8' ) ) ) );

		$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		$tracking_number = KolaySMS_Tracking::get_for_order( $order );

		return array(
			'order_id'        => $order->get_order_number(),
			'customer_name'   => $customer_name,
			'total'           => $total,
			'status'          => wc_get_order_status_name( $status_slug ),
			'site_name'       => $site_name,
			'tracking_number' => $tracking_number,
		);
	}
}
