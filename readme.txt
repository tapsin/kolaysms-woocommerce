=== KolaySMS for WooCommerce ===
Contributors: satariz
Tags: sms, woocommerce, otp, notifications, turkey
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sends WooCommerce order status SMS and OTP verifications using KolaySMS gateway. Requires KolaySMS account.

== Description ==

KolaySMS for WooCommerce allows you to send SMS notifications to customers when their order status changes and verify users via One-Time Passwords (OTP) at registration or checkout.

**Key Features:**
*   **Order Status Notifications:** Send automatic SMS when an order is processed, completed, put on hold, cancelled, or refunded.
*   **Customizable Templates:** Use placeholders like `{order_id}`, `{total}`, `{status}`, `{customer_name}`, and `{tracking_number}`.
*   **Admin Notifications:** Get notified via SMS when new orders are placed.
*   **Tracking Numbers:** A dedicated field on the order screen to manage tracking numbers, which can be included in SMS.
*   **Turkish Phone Normalization:** Automatically normalizes Turkish mobile numbers to the international format (905XXXXXXXXX).
*   **OTP Verification:**
    *   Verify customer phone numbers during registration.
    *   Verify phone numbers during the classic WooCommerce checkout process.
    *   Configurable expiry, cooldown, and rate limits for security.
*   **HPOS Compatible:** Fully compatible with WooCommerce High-Performance Order Storage.
*   **Logging & Retention:** Logs all SMS attempts (sent/failed) with configurable retention period.
*   **Turkish Support:** The plugin is translatable and includes default Turkish language support.
*   **ASCII mode (on by default):** Turkish characters are transliterated to ASCII before sending, because some mobile operators may not deliver UTF-8. KolaySMS itself accepts UTF-8; you can turn ASCII mode off in the settings if you have confirmed delivery of accented text.

**Important Note on Service:**
This plugin relies on the KolaySMS API provided by **SATARIZ TEKNOLOJI** (https://kolaysms.com.tr). You must have a KolaySMS account with sufficient credits to send messages. This plugin is independent and not affiliated with WooCommerce or Automattic.

**Privacy & Data:**
*   **Message Log:** The plugin stores a log of SMS attempts including the phone number and the message content. OTP verification codes are **not** stored in the log.
*   **Retention:** Logs are purged automatically based on the retention setting (default 30 days).
*   **Uninstall:** Settings, the message log, temporary OTP data and scheduled events are removed when the plugin is deleted. Tracking numbers saved on orders are kept with the orders.

== External services ==

The plugin sends the following data to the external service `https://kolaysms.com.tr/api/send` when an SMS is triggered:
*   The recipient's phone number (normalized).
*   The SMS message text.
*   The API account token.

Please review the terms of service and privacy policy on the KolaySMS website: https://kolaysms.com.tr

== Installation ==

1. Download or install the plugin from the WordPress repository.
2. Activate the "KolaySMS for WooCommerce" plugin.
3. Go to **WooCommerce > KolaySMS**.
4. Enter your KolaySMS API Token.
5. Configure which order statuses should trigger SMS notifications and customize the templates if desired.
6. Enable OTP for registration or checkout if needed.
7. Save changes.

== Frequently Asked Questions ==

**Do I need a KolaySMS account?**
Yes. The plugin acts as a bridge to the KolaySMS API. You must register at https://kolaysms.com.tr, generate an API token, and ensure you have credits to send messages.

**Does it work with the block checkout?**
Order status SMS notifications work with both classic and block checkout. However, the OTP verification feature at checkout currently supports only the **classic checkout** form.

**Which phone numbers are supported?**
Currently, the plugin supports Turkish mobile numbers only. It normalizes inputs like "0532..." or "+90532..." to the standard "905..." format.

**Is data kept on the server?**
The plugin stores a log of sent/failed SMS messages, including phone numbers and message texts (except OTP codes). You can configure the retention period (e.g., 30 days). The log and settings are removed when the plugin is deleted.

== Screenshots ==

1. General settings for KolaySMS API and global toggles.
2. Order status notification settings with template customization.
3. SMS Log view showing recent notifications.

== Changelog ==

= 1.0.1 =
* Treat a KolaySMS body as success only when it contains "ID:<message id>", and store that id in the log.
* On failure, store the truncated raw body as the log error.
* Document ASCII mode (on by default) and the optional UTF-8 setting: KolaySMS accepts UTF-8, but delivery can depend on the operator.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.1 =
Existing log tables gain a message_id column on upgrade.