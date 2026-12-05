<?php
/**
 * KolaySMS_Plugin – bootstrap & wiring.
 *
 * @package KolaySMS_For_WooCommerce
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class – singleton.
 */
class KolaySMS_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var KolaySMS_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings instance.
	 *
	 * @var KolaySMS_Settings
	 */
	private $settings = null;

	/**
	 * Logger instance.
	 *
	 * @var KolaySMS_Logger
	 */
	private $logger = null;

	/**
	 * Sender instance.
	 *
	 * @var KolaySMS_Sender
	 */
	private $sender = null;

	/**
	 * OTP service instance.
	 *
	 * @var KolaySMS_OTP
	 */
	private $otp = null;

	/**
	 * Tracking instance.
	 *
	 * @var KolaySMS_Tracking
	 */
	private $tracking = null;

	/**
	 * Order notifier instance.
	 *
	 * @var KolaySMS_Order_Notifier
	 */
	private $order_notifier = null;

	/**
	 * Verification (front-end OTP) instance.
	 *
	 * @var KolaySMS_Verification
	 */
	private $verification = null;

	/**
	 * Admin UI instance.
	 *
	 * @var KolaySMS_Admin
	 */
	private $admin = null;

	/**
	 * Private constructor – use instance().
	 */
	private function __construct() {
		// Intentionally empty.
	}

	/**
	 * Get singleton instance.
	 *
	 * @return KolaySMS_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Entry point hooked to init (priority 5).
	 *
	 * @return void
	 */
	public static function init() {
		self::instance()->boot();
	}

	/**
	 * Wire up the plugin once WooCommerce is available.
	 *
	 * @return void
	 */
	private function boot() {
		// WooCommerce required.
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					if ( ! current_user_can( 'activate_plugins' ) ) {
						return;
					}
					?>
					<div class="notice notice-error is-dismissible">
						<p><?php esc_html_e( 'KolaySMS for WooCommerce requires WooCommerce to be installed and active.', 'kolaysms-for-woocommerce' ); ?></p>
					</div>
					<?php
				}
			);
			return;
		}

		// Load all class files.
		$classes = array(
			'phone'          => 'class-kolaysms-phone.php',
			'template'       => 'class-kolaysms-template.php',
			'client'         => 'class-kolaysms-client.php',
			'sender'         => 'class-kolaysms-sender.php',
			'settings'       => 'class-kolaysms-settings.php',
			'logger'         => 'class-kolaysms-logger.php',
			'tracking'       => 'class-kolaysms-tracking.php',
			'otp'            => 'class-kolaysms-otp.php',
			'order-notifier' => 'class-kolaysms-order-notifier.php',
			'verification'   => 'class-kolaysms-verification.php',
			'admin'          => 'class-kolaysms-admin.php',
		);

		foreach ( $classes as $file ) {
			require_once KOLAYSMS_PATH . 'includes/' . $file;
		}

		// Core services.
		$this->settings = new KolaySMS_Settings();
		$this->logger   = new KolaySMS_Logger( $this->settings );
		$this->sender   = new KolaySMS_Sender( $this->settings, $this->logger );

		// OTP service – options from settings.
		$otp_options = array(
			'expiry'       => (int) $this->settings->get( 'otp_expiry', 300 ),
			'cooldown'     => (int) $this->settings->get( 'otp_cooldown', 60 ),
			'max_sends'    => (int) $this->settings->get( 'otp_max_sends', 5 ),
			'max_attempts' => (int) $this->settings->get( 'otp_max_attempts', 5 ),
			'template'     => $this->settings->get( 'otp_template', '' ),
			'site_name'    => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'verified_ttl' => 900,
		);
		$this->otp   = new KolaySMS_OTP( $this->sender, $otp_options );

		// Feature components.
		$this->tracking       = new KolaySMS_Tracking();
		$this->order_notifier = new KolaySMS_Order_Notifier( $this->settings, $this->sender );
		$this->verification   = new KolaySMS_Verification( $this->settings, $this->otp );
		$this->admin          = new KolaySMS_Admin( $this->settings, $this->logger, $this->sender );

		// Register hooks for each component.
		$this->tracking->register();
		$this->order_notifier->register();
		$this->verification->register();
		$this->admin->register();

		// Logger cron hook.
		add_action( 'kolaysms_purge_log', array( $this->logger, 'purge_old' ) );

		// DB version upgrade check.
		$db_version = get_option( 'kolaysms_db_version', '0' );
		if ( version_compare( (string) $db_version, KOLAYSMS_VERSION, '<' ) ) {
			KolaySMS_Logger::create_table();
			KolaySMS_Logger::schedule();
			update_option( 'kolaysms_db_version', KOLAYSMS_VERSION );
		}
	}

	/**
	 * Activation hook.
	 *
	 * @return void
	 */
	public static function activate() {
		require_once KOLAYSMS_PATH . 'includes/class-kolaysms-logger.php';
		KolaySMS_Logger::create_table();
		KolaySMS_Logger::schedule();
		update_option( 'kolaysms_db_version', KOLAYSMS_VERSION );
	}

	/**
	 * Deactivation hook.
	 *
	 * @return void
	 */
	public static function deactivate() {
		require_once KOLAYSMS_PATH . 'includes/class-kolaysms-logger.php';
		KolaySMS_Logger::unschedule();
	}

	/**
	 * Declare HPOS compatibility – hooked to before_woocommerce_init.
	 *
	 * @return void
	 */
	public static function declare_hpos_compatibility() {
		if ( class_exists( 'Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				KOLAYSMS_FILE,
				true
			);
		}
	}
}
