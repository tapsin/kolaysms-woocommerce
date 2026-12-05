# KolaySMS for WooCommerce — development notes

- `composer install` then `vendor/bin/phpunit` (unit tests, no WordPress needed) and `vendor/bin/phpcs` (WPCS).
- `tools/build.sh` builds `release/kolaysms-for-woocommerce.zip` (`release/` is git-ignored).
- `tests/smoke/*.php` are meant to run with `wp eval-file` on a WordPress + WooCommerce site with HTTP mocked (no real SMS).
