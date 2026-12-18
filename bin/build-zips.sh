#!/bin/sh
# Package the theme and plugin as zip files for upload via
# WordPress → Appearance → Themes → Add New → Upload, and Plugins → Add New → Upload.
set -e
cd "$(dirname "$0")/.."
mkdir -p dist
rm -f dist/dealharbor.zip dist/bizmarket-core.zip
(cd wp-content/themes && zip -rq ../../dist/dealharbor.zip dealharbor -x '*.DS_Store')
(cd wp-content/plugins && zip -rq ../../dist/bizmarket-core.zip bizmarket-core -x '*.DS_Store')
echo "Created dist/dealharbor.zip and dist/bizmarket-core.zip"
