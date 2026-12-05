#!/bin/bash
# Build the installable zip into release/ (never dist/build/out).
set -e
cd "$(dirname "$0")/.."
rm -rf release/kolaysms-for-woocommerce release/kolaysms-for-woocommerce.zip
mkdir -p release/kolaysms-for-woocommerce
cp kolaysms-for-woocommerce.php uninstall.php readme.txt release/kolaysms-for-woocommerce/
cp -r includes assets languages release/kolaysms-for-woocommerce/
find release/kolaysms-for-woocommerce -name '*.router' -delete
(cd release && zip -qr kolaysms-for-woocommerce.zip kolaysms-for-woocommerce)
unzip -l release/kolaysms-for-woocommerce.zip | tail -30
