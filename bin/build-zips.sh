#!/bin/sh
# Package the plugin as a zip for WordPress → Plugins → Add New Plugin → Upload Plugin.
set -e
cd "$(dirname "$0")/.."
mkdir -p dist
rm -f dist/settle-y-lyf-core.zip
(cd wp-content/plugins && zip -rq ../../dist/settle-y-lyf-core.zip settle-y-lyf-core -x '*.DS_Store')
echo "Created dist/settle-y-lyf-core.zip"
