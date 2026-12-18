#!/bin/sh
# One-time setup for the local Docker stack: installs WordPress, activates the
# DealHarbor theme and BizMarket Core plugin, and loads demo listings.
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
		--title="DealHarbor" \
		--admin_user=admin \
		--admin_password=admin \
		--admin_email=admin@example.com \
		--skip-email
fi

wp option update blogdescription "India's marketplace to buy, sell and invest in businesses"
wp rewrite structure '/%postname%/' --hard
wp theme activate dealharbor
wp plugin activate bizmarket-core
wp bizmarket seed || true

echo ""
echo "Done. Open $URL  (admin: $URL/wp-admin  user: admin  password: admin)"
echo "Change the admin password before putting this anywhere public."
