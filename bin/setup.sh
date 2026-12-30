#!/bin/sh
# One-time setup for the local Docker stack (see docker-compose.yml):
# installs WordPress, Hello Elementor, Elementor, WooCommerce and Razorpay for WooCommerce,
# activates Business Deal Karo Core and creates its pages and WooCommerce products.
# Set SEED=1 to add demo staff, members and listings (never on the live site).
set -e

URL="${SITE_URL:-http://localhost:8080}"

echo "Waiting for the database..."
i=0
until wp db check >/dev/null 2>&1; do
	i=$((i + 1))
	[ "$i" -gt 30 ] && echo "Database not reachable." && exit 1
	sleep 2
done

if ! wp core is-installed 2>/dev/null; then
	wp core install \
		--url="$URL" \
		--title="Business Deal Karo" \
		--admin_user=admin \
		--admin_password=admin \
		--admin_email=admin@example.com \
		--skip-email
fi

wp option update blogdescription "Buy, sell and invest in businesses"
wp option update timezone_string "Asia/Kolkata"
wp rewrite structure '/%postname%/' --hard

wp theme install hello-elementor --activate
# WooCommerce before Elementor: activating WooCommerce from WP-CLI while Elementor is
# already active stops with a fatal error inside Elementor.
wp plugin install woocommerce woo-razorpay --activate
wp plugin install elementor --activate

# WooCommerce basics for India; skip its set-up wizard.
wp option update woocommerce_default_country "IN"
wp option update woocommerce_currency "INR"
wp option update woocommerce_onboarding_profile '{"skipped":true}' --format=json
# New stores start in "Coming soon" mode, which hides the checkout from visitors.
wp option update woocommerce_coming_soon no

wp plugin activate settle-y-lyf-core
wp syl install
wp syl products

if [ "${SEED:-0}" = "1" ]; then
	wp syl seed
fi

echo ""
echo "Done. Open $URL  (admin: $URL/wp-admin  user: admin  password: admin)"
echo "Next: WooCommerce → Settings → Payments → Razorpay (add your keys), then Business Deal Karo → Settings."
echo "Change the admin password before putting this anywhere public."
