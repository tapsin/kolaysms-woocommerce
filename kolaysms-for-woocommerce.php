<?php
/**
 * Plugin Name:       KolaySMS for WooCommerce
 * Plugin URI:        https://kolaysms.com.tr
 * Description:       Send order status SMS notifications and OTP phone verification from WooCommerce through the KolaySMS service.
 * Version:           1.0.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            SATARIZ TEKNOLOJI
 * Author URI:        https://kolaysms.com.tr
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kolaysms-for-woocommerce
 * Domain Path:       /languages
 *
 * @package KolaySMS_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

define( 'KOLAYSMS_VERSION', '1.0.1' );
define( 'KOLAYSMS_FILE', __FILE__ );
define( 'KOLAYSMS_PATH', plugin_dir_path( __FILE__ ) );
define( 'KOLAYSMS_URL', plugin_dir_url( __FILE__ ) );

require_once KOLAYSMS_PATH . 'includes/class-kolaysms-plugin.php';

register_activation_hook( __FILE__, array( 'KolaySMS_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'KolaySMS_Plugin', 'deactivate' ) );
add_action( 'before_woocommerce_init', array( 'KolaySMS_Plugin', 'declare_hpos_compatibility' ) );
add_action( 'init', array( 'KolaySMS_Plugin', 'init' ), 5 ); // Not earlier: default templates are translated.
