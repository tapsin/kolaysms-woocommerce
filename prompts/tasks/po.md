OUTPUT languages/kolaysms-for-woocommerce-tr_TR.po
(Override of the plugin spec: this task is a TRANSLATION task. Ignore the PHP rules above.)
Below is a gettext .pot file (inside the marker lines). Produce the complete Turkish (tr_TR) .po file: same entries and same #: / #. comments, with every msgstr translated into natural, polite Turkish for a WooCommerce admin UI and customer-facing SMS. Rules: keep placeholders EXACTLY as written ({order_id}, {customer_name}, {total}, {status}, {site_name}, {tracking_number}, {code}, {minutes}, %s, %d, #{order_id}); keep brand names (KolaySMS, WooCommerce, OTP can be "OTP" or "doğrulama kodu"); SMS template strings must be short. Header: replace with a proper header: Project-Id-Version "KolaySMS for WooCommerce 1.0.0", "Language: tr_TR", "MIME-Version: 1.0", "Content-Type: text/plain; charset=UTF-8", "Content-Transfer-Encoding: 8bit", "Plural-Forms: nplurals=2; plural=(n > 1);", "Last-Translator: SATARIZ TEKNOLOJI", "Language-Team: Turkish". Do not add or remove entries. No fuzzy flags.
=== POT START ===
# Copyright (C) 2026 SATARIZ TEKNOLOJI
# This file is distributed under the GPL-2.0-or-later license.
msgid ""
msgstr ""
"Project-Id-Version: KolaySMS for WooCommerce 1.0.0\n"
"Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/kolaysms-for-"
"woocommerce/\n"
"POT-Creation-Date: 2026-12-05 21:17+0300\n"
"Language: \n"
"X-Domain: kolaysms-for-woocommerce\n"
"MIME-Version: 1.0\n"
"Content-Type: text/plain; charset=UTF-8\n"
"Content-Transfer-Encoding: 8bit\n"

#: includes/class-kolaysms-admin.php:114 includes/class-kolaysms-admin.php:152
msgid "You do not have permission to do this."
msgstr ""

#. translators: %s: site name
#: includes/class-kolaysms-admin.php:130
#, php-format
msgid "KolaySMS test message from %s"
msgstr ""

#: includes/class-kolaysms-admin.php:172 includes/class-kolaysms-admin.php:233
msgid "Settings"
msgstr ""

#: includes/class-kolaysms-admin.php:193
msgid "Test SMS sent successfully."
msgstr ""

#: includes/class-kolaysms-admin.php:199
msgid ""
"Test SMS failed to send. Check the API token and the Log tab for details."
msgstr ""

#: includes/class-kolaysms-admin.php:205
msgid "Invalid phone number provided."
msgstr ""

#: includes/class-kolaysms-admin.php:211
msgid "Log cleared successfully."
msgstr ""

#: includes/class-kolaysms-admin.php:230
msgid "KolaySMS for WooCommerce"
msgstr ""

#: includes/class-kolaysms-admin.php:234
msgid "Log"
msgstr ""

#: includes/class-kolaysms-admin.php:257
msgid "API Settings"
msgstr ""

#: includes/class-kolaysms-admin.php:260
msgid "API Token"
msgstr ""

#: includes/class-kolaysms-admin.php:262
msgid "Saved (leave blank to keep)"
msgstr ""

#. translators: %s: link to kolaysms.com.tr
#: includes/class-kolaysms-admin.php:268
#, php-format
msgid "Get your token from %s. Leaving it blank keeps the saved value."
msgstr ""

#: includes/class-kolaysms-admin.php:283
msgid "Customer Notifications"
msgstr ""

#: includes/class-kolaysms-admin.php:286
msgid "Enable Customer Notifications"
msgstr ""

#: includes/class-kolaysms-admin.php:290
msgid "Send SMS to customers on status changes"
msgstr ""

#: includes/class-kolaysms-admin.php:296
msgid "Status Templates"
msgstr ""

#: includes/class-kolaysms-admin.php:300 includes/class-kolaysms-admin.php:502
msgid "Status"
msgstr ""

#: includes/class-kolaysms-admin.php:301
msgid "Enabled"
msgstr ""

#: includes/class-kolaysms-admin.php:302
msgid "Template"
msgstr ""

#: includes/class-kolaysms-admin.php:332
msgid ""
"Available placeholders: {order_id}, {customer_name}, {total}, {status}, "
"{site_name}, {tracking_number}"
msgstr ""

#: includes/class-kolaysms-admin.php:335
msgid "Admin Notifications"
msgstr ""

#: includes/class-kolaysms-admin.php:338
msgid "Enable Admin Notifications"
msgstr ""

#: includes/class-kolaysms-admin.php:342
msgid "Send SMS to admin on new orders"
msgstr ""

#: includes/class-kolaysms-admin.php:347
msgid "Admin Phone Number"
msgstr ""

#: includes/class-kolaysms-admin.php:349 includes/class-kolaysms-admin.php:460
msgid "e.g. 0532 123 45 67"
msgstr ""

#: includes/class-kolaysms-admin.php:353
msgid "Admin Template"
msgstr ""

#: includes/class-kolaysms-admin.php:356
msgid "Placeholders: {order_id}, {customer_name}, {total}, {site_name}"
msgstr ""

#: includes/class-kolaysms-admin.php:361
msgid "OTP Verification"
msgstr ""

#: includes/class-kolaysms-admin.php:362
msgid ""
"Checkout verification works with the classic (shortcode) checkout only. "
"Registration verification adds a phone field to the My Account registration "
"form."
msgstr ""

#: includes/class-kolaysms-admin.php:364
msgid ""
"Your checkout page appears to use the block checkout. Checkout OTP will not "
"be shown there; order SMS notifications are not affected."
msgstr ""

#: includes/class-kolaysms-admin.php:368
msgid "Enable Registration OTP"
msgstr ""

#: includes/class-kolaysms-admin.php:372
msgid "Require SMS code for new account registration"
msgstr ""

#: includes/class-kolaysms-admin.php:377
msgid "Enable Checkout OTP"
msgstr ""

#: includes/class-kolaysms-admin.php:381
msgid "Require SMS code at checkout"
msgstr ""

#: includes/class-kolaysms-admin.php:386
msgid "OTP Template"
msgstr ""

#: includes/class-kolaysms-admin.php:389
msgid "Placeholders: {code}, {minutes}, {site_name}"
msgstr ""

#: includes/class-kolaysms-admin.php:393
msgid "OTP Expiry (seconds)"
msgstr ""

#: includes/class-kolaysms-admin.php:399
msgid "OTP Cooldown (seconds)"
msgstr ""

#: includes/class-kolaysms-admin.php:405
msgid "Max Sends/Hour"
msgstr ""

#: includes/class-kolaysms-admin.php:411
msgid "Max Attempts"
msgstr ""

#: includes/class-kolaysms-admin.php:418
msgid "Advanced"
msgstr ""

#: includes/class-kolaysms-admin.php:421
msgid "ASCII Mode"
msgstr ""

#: includes/class-kolaysms-admin.php:425
msgid "Transliterate Turkish characters to ASCII"
msgstr ""

#: includes/class-kolaysms-admin.php:430
msgid "Logging"
msgstr ""

#: includes/class-kolaysms-admin.php:434
msgid "Enable SMS logging"
msgstr ""

#: includes/class-kolaysms-admin.php:439
msgid "Log Retention (days)"
msgstr ""

#: includes/class-kolaysms-admin.php:442
msgid "0 = keep forever"
msgstr ""

#: includes/class-kolaysms-admin.php:452
msgid "Send Test SMS"
msgstr ""

#: includes/class-kolaysms-admin.php:458
msgid "Phone Number"
msgstr ""

#: includes/class-kolaysms-admin.php:464
msgid "Send Test"
msgstr ""

#: includes/class-kolaysms-admin.php:500
msgid "Date"
msgstr ""

#: includes/class-kolaysms-admin.php:501
msgid "Phone"
msgstr ""

#: includes/class-kolaysms-admin.php:503
msgid "Context"
msgstr ""

#: includes/class-kolaysms-admin.php:504
msgid "Order"
msgstr ""

#: includes/class-kolaysms-admin.php:505
msgid "Message"
msgstr ""

#: includes/class-kolaysms-admin.php:506
msgid "Error"
msgstr ""

#: includes/class-kolaysms-admin.php:512
msgid "No log entries found."
msgstr ""

#: includes/class-kolaysms-admin.php:567 includes/class-kolaysms-admin.php:571
msgid "Clear Log"
msgstr ""

#: includes/class-kolaysms-order-notifier.php:105
msgid "KolaySMS: customer SMS sent."
msgstr ""

#: includes/class-kolaysms-order-notifier.php:106
msgid "KolaySMS: customer SMS failed. See the KolaySMS log."
msgstr ""

#: includes/class-kolaysms-order-notifier.php:169
msgid "Customer"
msgstr ""

#: includes/class-kolaysms-plugin.php:123
msgid ""
"KolaySMS for WooCommerce requires WooCommerce to be installed and active."
msgstr ""

#: includes/class-kolaysms-settings.php:35
msgid "{site_name}: Order #{order_id} is now {status}. Total: {total}."
msgstr ""

#: includes/class-kolaysms-settings.php:36
msgid "New order #{order_id} from {customer_name}. Total: {total}."
msgstr ""

#: includes/class-kolaysms-settings.php:37
msgid ""
"{site_name}: your verification code is {code}. It is valid for {minutes} "
"minutes."
msgstr ""

#: includes/class-kolaysms-tracking.php:103
msgid "KolaySMS tracking number"
msgstr ""

#: includes/class-kolaysms-tracking.php:141
msgid "Tracking number"
msgstr ""

#: includes/class-kolaysms-tracking.php:148
msgid "Enter tracking number"
msgstr ""

#: includes/class-kolaysms-tracking.php:150
msgid "Used in SMS templates via {tracking_number}."
msgstr ""

#: includes/class-kolaysms-verification.php:91
msgid "Sending code..."
msgstr ""

#: includes/class-kolaysms-verification.php:92
#: includes/class-kolaysms-verification.php:229
msgid "Verification code sent."
msgstr ""

#: includes/class-kolaysms-verification.php:93
msgid "Verifying..."
msgstr ""

#: includes/class-kolaysms-verification.php:94
#: includes/class-kolaysms-verification.php:259
msgid "Phone number verified."
msgstr ""

#: includes/class-kolaysms-verification.php:95
msgid "Please enter your phone number first."
msgstr ""

#: includes/class-kolaysms-verification.php:96
msgid "Please enter the verification code."
msgstr ""

#: includes/class-kolaysms-verification.php:97
#: includes/class-kolaysms-verification.php:177
msgid "Something went wrong. Please try again."
msgstr ""

#. translators: %d: seconds
#: includes/class-kolaysms-verification.php:99
#, php-format
msgid "Resend in %ds"
msgstr ""

#: includes/class-kolaysms-verification.php:168
msgid "Please enter a valid Turkish mobile number."
msgstr ""

#: includes/class-kolaysms-verification.php:169
msgid "Please wait before requesting another code."
msgstr ""

#: includes/class-kolaysms-verification.php:170
msgid "Too many codes requested. Please try again later."
msgstr ""

#: includes/class-kolaysms-verification.php:171
msgid "The code could not be sent. Please try again later."
msgstr ""

#: includes/class-kolaysms-verification.php:172
msgid "The code must be 6 digits."
msgstr ""

#: includes/class-kolaysms-verification.php:173
msgid "The code has expired. Please request a new one."
msgstr ""

#: includes/class-kolaysms-verification.php:174
msgid "Too many wrong attempts. Please request a new code."
msgstr ""

#: includes/class-kolaysms-verification.php:175
msgid "The code is incorrect."
msgstr ""

#: includes/class-kolaysms-verification.php:205
msgid "Verification is not enabled."
msgstr ""

#: includes/class-kolaysms-verification.php:272
msgid "Send verification code"
msgstr ""

#: includes/class-kolaysms-verification.php:273
msgid "6-digit code"
msgstr ""

#: includes/class-kolaysms-verification.php:274
msgid "Verify"
msgstr ""

#: includes/class-kolaysms-verification.php:290
msgid "Mobile phone"
msgstr ""

#: includes/class-kolaysms-verification.php:307
msgid "Please verify your mobile phone number with the SMS code."
msgstr ""

#: includes/class-kolaysms-verification.php:352
msgid "Please verify your billing phone number with the SMS code."
msgstr ""
=== POT END ===
