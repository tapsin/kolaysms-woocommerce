<?php
/**
 * Admin class for KolaySMS for WooCommerce.
 *
 * @package KolaySMS_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles admin interface, settings, and actions for KolaySMS.
 */
class KolaySMS_Admin {

	/**
	 * Settings instance.
	 *
	 * @var KolaySMS_Settings
	 */
	protected $settings;

	/**
	 * Logger instance.
	 *
	 * @var KolaySMS_Logger
	 */
	protected $logger;

	/**
	 * Sender instance.
	 *
	 * @var KolaySMS_Sender
	 */
	protected $sender;

	/**
	 * Constructor.
	 *
	 * @param KolaySMS_Settings $settings Settings instance.
	 * @param KolaySMS_Logger   $logger   Logger instance.
	 * @param KolaySMS_Sender   $sender   Sender instance.
	 */
	public function __construct( KolaySMS_Settings $settings, KolaySMS_Logger $logger, KolaySMS_Sender $sender ) {
		$this->settings = $settings;
		$this->logger   = $logger;
		$this->sender   = $sender;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_kolaysms_test_sms', array( $this, 'handle_test_sms' ) );
		add_action( 'admin_post_kolaysms_clear_log', array( $this, 'handle_clear_log' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( KOLAYSMS_FILE ), array( $this, 'add_action_links' ) );
		add_filter( 'option_page_capability_kolaysms_group', array( $this, 'option_page_capability' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
	}

	/**
	 * Let shop managers save the settings through options.php.
	 *
	 * @return string
	 */
	public function option_page_capability() {
		return 'manage_woocommerce';
	}

	/**
	 * Register admin menu.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			'KolaySMS',
			'KolaySMS',
			'manage_woocommerce',
			'kolaysms',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'kolaysms_group',
			'kolaysms_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this->settings, 'sanitize' ),
				'default'           => KolaySMS_Settings::defaults(),
			)
		);
	}

	/**
	 * Handle test SMS request.
	 *
	 * @return void
	 */
	public function handle_test_sms() {
		check_admin_referer( 'kolaysms_test_sms' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'kolaysms-for-woocommerce' ) );
		}

		$phone = isset( $_POST['kolaysms_test_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['kolaysms_test_phone'] ) ) : '';
		$phone = KolaySMS_Phone::normalize( $phone );

		$redirect = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=kolaysms&tab=settings' );

		if ( '' === $phone ) {
			$redirect = add_query_arg( 'kolaysms_notice', 'invalid_phone', $redirect );
			wp_safe_redirect( $redirect );
			exit;
		}

		$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: site name */
		$message = sprintf( __( 'KolaySMS test message from %s', 'kolaysms-for-woocommerce' ), $site_name );

		$result = $this->sender->send( $phone, $message, 'test_sms' );

		if ( $result['success'] ) {
			$redirect = add_query_arg( 'kolaysms_notice', 'sent', $redirect );
		} else {
			$redirect = add_query_arg( 'kolaysms_notice', 'failed', $redirect );
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Handle clear log request.
	 *
	 * @return void
	 */
	public function handle_clear_log() {
		check_admin_referer( 'kolaysms_clear_log' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'kolaysms-for-woocommerce' ) );
		}

		$this->logger->clear();

		$redirect = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=kolaysms&tab=log' );
		$redirect = add_query_arg( 'kolaysms_notice', 'log_cleared', $redirect );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Add action links to plugin row.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function add_action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=kolaysms' ) ) . '">' . esc_html__( 'Settings', 'kolaysms-for-woocommerce' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Display admin notices.
	 *
	 * @return void
	 */
	public function admin_notices() {
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( $screen->id, 'kolaysms' ) ) {
			return;
		}

		$notice = isset( $_GET['kolaysms_notice'] ) ? sanitize_key( wp_unslash( $_GET['kolaysms_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.

		if ( 'sent' === $notice ) {
			?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'Test SMS sent successfully.', 'kolaysms-for-woocommerce' ); ?></p>
			</div>
			<?php
		} elseif ( 'failed' === $notice ) {
			?>
			<div class="notice notice-error is-dismissible">
				<p><?php esc_html_e( 'Test SMS failed to send. Check the API token and the Log tab for details.', 'kolaysms-for-woocommerce' ); ?></p>
			</div>
			<?php
		} elseif ( 'invalid_phone' === $notice ) {
			?>
			<div class="notice notice-error is-dismissible">
				<p><?php esc_html_e( 'Invalid phone number provided.', 'kolaysms-for-woocommerce' ); ?></p>
			</div>
			<?php
		} elseif ( 'log_cleared' === $notice ) {
			?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'Log cleared successfully.', 'kolaysms-for-woocommerce' ); ?></p>
			</div>
			<?php
		}
	}

	/**
	 * Render main admin page.
	 *
	 * @return void
	 */
	public function render_page() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( ! in_array( $tab, array( 'settings', 'log' ), true ) ) {
			$tab = 'settings';
		}

		?>
		<div class="wrap kolaysms-wrap">
			<h1><?php esc_html_e( 'KolaySMS for WooCommerce', 'kolaysms-for-woocommerce' ); ?></h1>

			<nav class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=kolaysms&tab=settings' ) ); ?>" class="nav-tab <?php echo 'settings' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Settings', 'kolaysms-for-woocommerce' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=kolaysms&tab=log' ) ); ?>" class="nav-tab <?php echo 'log' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Log', 'kolaysms-for-woocommerce' ); ?></a>
			</nav>

			<?php if ( 'settings' === $tab ) : ?>
				<?php $this->render_settings_tab(); ?>
			<?php else : ?>
				<?php $this->render_log_tab(); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render settings tab.
	 *
	 * @return void
	 */
	protected function render_settings_tab() {
		$settings = $this->settings->all();
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'kolaysms_group' ); ?>

			<h2><?php esc_html_e( 'API Settings', 'kolaysms-for-woocommerce' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="kolaysms_settings_token"><?php esc_html_e( 'API Token', 'kolaysms-for-woocommerce' ); ?></label></th>
					<td>
						<input type="password" id="kolaysms_settings_token" name="kolaysms_settings[token]" class="widefat" placeholder="<?php echo '' !== $settings['token'] ? esc_attr__( 'Saved (leave blank to keep)', 'kolaysms-for-woocommerce' ) : ''; ?>" value="" autocomplete="off">
						<p class="description">
							<?php
							/* translators: %s: URL */
							echo wp_kses(
								/* translators: %s: link to kolaysms.com.tr */
								sprintf( __( 'Get your token from %s. Leaving it blank keeps the saved value.', 'kolaysms-for-woocommerce' ), '<a href="https://kolaysms.com.tr" target="_blank" rel="noopener">kolaysms.com.tr</a>' ),
								array(
									'a' => array(
										'href'   => array(),
										'target' => array(),
										'rel'    => array(),
									),
								)
							);
							?>
						</p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Customer Notifications', 'kolaysms-for-woocommerce' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Customer Notifications', 'kolaysms-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="kolaysms_settings[enable_customer]" value="yes" <?php checked( $settings['enable_customer'], 'yes' ); ?>>
							<?php esc_html_e( 'Send SMS to customers on status changes', 'kolaysms-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
			</table>

			<h3><?php esc_html_e( 'Status Templates', 'kolaysms-for-woocommerce' ); ?></h3>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Status', 'kolaysms-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Enabled', 'kolaysms-for-woocommerce' ); ?></th>
						<th><?php esc_html_e( 'Template', 'kolaysms-for-woocommerce' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$statuses = wc_get_order_statuses();
					foreach ( $statuses as $slug => $status_name ) :
						$slug_no_prefix = preg_replace( '/^wc-/', '', $slug );
						$status_config  = $settings['statuses'][ $slug_no_prefix ] ?? array(
							'enabled'  => 'no',
							'template' => KolaySMS_Settings::default_template( $slug_no_prefix ),
						);
						?>
						<tr>
							<td>
								<strong><?php echo esc_html( $status_name ); ?></strong>
								<code><?php echo esc_html( $slug ); ?></code>
							</td>
							<td>
								<input type="hidden" name="kolaysms_settings[statuses][<?php echo esc_attr( $slug_no_prefix ); ?>][enabled]" value="no">
								<input type="checkbox" name="kolaysms_settings[statuses][<?php echo esc_attr( $slug_no_prefix ); ?>][enabled]" value="yes" <?php checked( $status_config['enabled'], 'yes' ); ?>>
							</td>
							<td>
								<textarea name="kolaysms_settings[statuses][<?php echo esc_attr( $slug_no_prefix ); ?>][template]" rows="3" class="widefat" style="max-width: 400px; height: 100px;"><?php echo esc_textarea( $status_config['template'] ); ?></textarea>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description">
				<?php esc_html_e( 'Available placeholders: {order_id}, {customer_name}, {total}, {status}, {site_name}, {tracking_number}', 'kolaysms-for-woocommerce' ); ?>
			</p>

			<h2><?php esc_html_e( 'Admin Notifications', 'kolaysms-for-woocommerce' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Admin Notifications', 'kolaysms-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="kolaysms_settings[enable_admin]" value="yes" <?php checked( $settings['enable_admin'], 'yes' ); ?>>
							<?php esc_html_e( 'Send SMS to admin on new orders', 'kolaysms-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kolaysms_settings_admin_phone"><?php esc_html_e( 'Admin Phone Number', 'kolaysms-for-woocommerce' ); ?></label></th>
					<td>
						<input type="text" id="kolaysms_settings_admin_phone" name="kolaysms_settings[admin_phone]" class="widefat" value="<?php echo esc_attr( $settings['admin_phone'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. 0532 123 45 67', 'kolaysms-for-woocommerce' ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kolaysms_settings_admin_template"><?php esc_html_e( 'Admin Template', 'kolaysms-for-woocommerce' ); ?></label></th>
					<td>
						<textarea id="kolaysms_settings_admin_template" name="kolaysms_settings[admin_template]" rows="3" class="widefat" style="max-width: 400px; height: 100px;"><?php echo esc_textarea( $settings['admin_template'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Placeholders: {order_id}, {customer_name}, {total}, {site_name}', 'kolaysms-for-woocommerce' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'OTP Verification', 'kolaysms-for-woocommerce' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Checkout verification works with the classic (shortcode) checkout only. Registration verification adds a phone field to the My Account registration form.', 'kolaysms-for-woocommerce' ); ?></p>
			<?php if ( $this->checkout_uses_blocks() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Your checkout page appears to use the block checkout. Checkout OTP will not be shown there; order SMS notifications are not affected.', 'kolaysms-for-woocommerce' ); ?></p></div>
			<?php endif; ?>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Registration OTP', 'kolaysms-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="kolaysms_settings[otp_registration]" value="yes" <?php checked( $settings['otp_registration'], 'yes' ); ?>>
							<?php esc_html_e( 'Require SMS code for new account registration', 'kolaysms-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Enable Checkout OTP', 'kolaysms-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="kolaysms_settings[otp_checkout]" value="yes" <?php checked( $settings['otp_checkout'], 'yes' ); ?>>
							<?php esc_html_e( 'Require SMS code at checkout', 'kolaysms-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kolaysms_settings_otp_template"><?php esc_html_e( 'OTP Template', 'kolaysms-for-woocommerce' ); ?></label></th>
					<td>
						<textarea id="kolaysms_settings_otp_template" name="kolaysms_settings[otp_template]" rows="3" class="widefat" style="max-width: 400px; height: 100px;"><?php echo esc_textarea( $settings['otp_template'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Placeholders: {code}, {minutes}, {site_name}', 'kolaysms-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kolaysms_settings_otp_expiry"><?php esc_html_e( 'OTP Expiry (seconds)', 'kolaysms-for-woocommerce' ); ?></label></th>
					<td>
						<input type="number" id="kolaysms_settings_otp_expiry" name="kolaysms_settings[otp_expiry]" min="60" max="1800" value="<?php echo esc_attr( $settings['otp_expiry'] ); ?>" class="small-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kolaysms_settings_otp_cooldown"><?php esc_html_e( 'OTP Cooldown (seconds)', 'kolaysms-for-woocommerce' ); ?></label></th>
					<td>
						<input type="number" id="kolaysms_settings_otp_cooldown" name="kolaysms_settings[otp_cooldown]" min="30" max="600" value="<?php echo esc_attr( $settings['otp_cooldown'] ); ?>" class="small-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kolaysms_settings_otp_max_sends"><?php esc_html_e( 'Max Sends/Hour', 'kolaysms-for-woocommerce' ); ?></label></th>
					<td>
						<input type="number" id="kolaysms_settings_otp_max_sends" name="kolaysms_settings[otp_max_sends]" min="1" max="20" value="<?php echo esc_attr( $settings['otp_max_sends'] ); ?>" class="small-text">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kolaysms_settings_otp_max_attempts"><?php esc_html_e( 'Max Attempts', 'kolaysms-for-woocommerce' ); ?></label></th>
					<td>
						<input type="number" id="kolaysms_settings_otp_max_attempts" name="kolaysms_settings[otp_max_attempts]" min="1" max="10" value="<?php echo esc_attr( $settings['otp_max_attempts'] ); ?>" class="small-text">
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Advanced', 'kolaysms-for-woocommerce' ); ?></h2>
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'ASCII Mode', 'kolaysms-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="kolaysms_settings[ascii_mode]" value="yes" <?php checked( $settings['ascii_mode'], 'yes' ); ?>>
							<?php esc_html_e( 'Transliterate Turkish characters to ASCII (recommended default)', 'kolaysms-for-woocommerce' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'KolaySMS accepts UTF-8, but some mobile operators may not deliver messages that contain Turkish characters. Leave this enabled unless you have confirmed delivery of accented text. Uncheck it to send UTF-8 unchanged.', 'kolaysms-for-woocommerce' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Logging', 'kolaysms-for-woocommerce' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="kolaysms_settings[log_enabled]" value="yes" <?php checked( $settings['log_enabled'], 'yes' ); ?>>
							<?php esc_html_e( 'Enable SMS logging', 'kolaysms-for-woocommerce' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="kolaysms_settings_log_retention_days"><?php esc_html_e( 'Log Retention (days)', 'kolaysms-for-woocommerce' ); ?></label></th>
					<td>
						<input type="number" id="kolaysms_settings_log_retention_days" name="kolaysms_settings[log_retention_days]" min="0" max="365" value="<?php echo esc_attr( $settings['log_retention_days'] ); ?>" class="small-text">
						<p class="description"><?php esc_html_e( '0 = keep forever', 'kolaysms-for-woocommerce' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>

		<hr>

		<h2><?php esc_html_e( 'Send Test SMS', 'kolaysms-for-woocommerce' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="kolaysms_test_sms">
			<?php wp_nonce_field( 'kolaysms_test_sms' ); ?>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="kolaysms_test_phone"><?php esc_html_e( 'Phone Number', 'kolaysms-for-woocommerce' ); ?></label></th>
					<td>
						<input type="text" id="kolaysms_test_phone" name="kolaysms_test_phone" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. 0532 123 45 67', 'kolaysms-for-woocommerce' ); ?>">
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Send Test', 'kolaysms-for-woocommerce' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Whether the checkout page contains the WooCommerce Checkout block.
	 *
	 * @return bool
	 */
	protected function checkout_uses_blocks() {
		if ( ! function_exists( 'wc_get_page_id' ) || ! function_exists( 'has_block' ) ) {
			return false;
		}
		$page_id = (int) wc_get_page_id( 'checkout' );
		return $page_id > 0 && has_block( 'woocommerce/checkout', $page_id );
	}

	/**
	 * Render log tab.
	 *
	 * @return void
	 */
	protected function render_log_tab() {
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$limit  = 50;
		$offset = ( $paged - 1 ) * $limit;

		$logs        = $this->logger->get_recent( $limit, $offset );
		$total       = $this->logger->count();
		$total_pages = (int) ceil( $total / $limit );

		?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Date', 'kolaysms-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Phone', 'kolaysms-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Status', 'kolaysms-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Context', 'kolaysms-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Order', 'kolaysms-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Message', 'kolaysms-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Message ID', 'kolaysms-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Error', 'kolaysms-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $logs ) ) : ?>
					<tr>
						<td colspan="8"><?php esc_html_e( 'No log entries found.', 'kolaysms-for-woocommerce' ); ?></td>
					</tr>
				<?php else : ?>
					<?php foreach ( $logs as $log ) : ?>
						<tr>
							<td><?php echo esc_html( get_date_from_gmt( $log['created_at'], 'Y-m-d H:i' ) ); ?></td>
							<td><?php echo esc_html( $log['phone'] ); ?></td>
							<td>
								<span class="status-<?php echo esc_attr( $log['status'] ); ?>"><?php echo esc_html( $log['status'] ); ?></span>
							</td>
							<td><?php echo esc_html( $log['context'] ); ?></td>
							<td><?php echo esc_html( $log['order_id'] ); ?></td>
							<td>
								<?php
								$message_display = $log['message'];
								if ( 'otp' === $log['context'] ) {
									$message_display = '[OTP message hidden]';
								}
								echo esc_html( $message_display );
								?>
							</td>
							<td><?php echo esc_html( isset( $log['message_id'] ) ? $log['message_id'] : '' ); ?></td>
							<td>
								<?php
								if ( 'failed' === $log['status'] && ! empty( $log['response'] ) ) {
									echo esc_html( $log['response'] );
								} else {
									echo esc_html( $log['error_code'] );
								}
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<?php if ( $total_pages > 1 ) : ?>
			<nav>
				<ul class="pagination" style="display:flex;gap:8px;list-style:none;padding:0;">
					<?php for ( $i = 1; $i <= $total_pages; $i++ ) : ?>
						<li class="<?php echo $i === $paged ? 'current' : ''; ?>">
							<a href="
							<?php
							echo esc_url(
								add_query_arg(
									array(
										'page'  => 'kolaysms',
										'tab'   => 'log',
										'paged' => $i,
									),
									admin_url( 'admin.php' )
								)
							);
							?>
										"><?php echo esc_html( $i ); ?></a>
						</li>
					<?php endfor; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<hr>

		<h3><?php esc_html_e( 'Clear Log', 'kolaysms-for-woocommerce' ); ?></h3>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="kolaysms_clear_log">
			<?php wp_nonce_field( 'kolaysms_clear_log' ); ?>
			<?php submit_button( __( 'Clear Log', 'kolaysms-for-woocommerce' ), 'secondary' ); ?>
		</form>
		<?php
	}
}