#!/usr/bin/env bash
#
# Build a production release zip from a clean copy of the plugin.
# Excludes dev/test tooling; runs composer install --no-dev in the package.
#

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
PLUGIN_SLUG="saykoai-companion"

cd "$PLUGIN_ROOT"

VERSION="$(grep -i '^[[:space:]]*\*[[:space:]]*Version:' saykoai-companion.php | head -1 | sed -E 's/^[^:]*:[[:space:]]*//;s/[[:space:]]*$//')"
if [ -z "$VERSION" ]; then
	echo "Could not read Version from saykoai-companion.php" >&2
	exit 1
fi

STAGING="$PLUGIN_ROOT/dist/$PLUGIN_SLUG"
ZIP_PATH="$PLUGIN_ROOT/dist/${PLUGIN_SLUG}-${VERSION}.zip"

rm -rf "$STAGING"
mkdir -p "$PLUGIN_ROOT/dist"

RSYNC_EXCLUDES=(
	--exclude='.git'
	--exclude='.github'
	--exclude='.gitignore'
	--exclude='.distignore'
	--exclude='.gitattributes'
	--exclude='.wp-tests'
	--exclude='.phpunit.result.cache'
	--exclude='.cursor'
	--exclude='.vscode'
	--exclude='.idea'
	--exclude='.env'
	--exclude='.env.*'
	--exclude='tests'
	--exclude='node_modules'
	--exclude='vendor'
	--exclude='dist'
	--exclude='bin'
	--exclude='phpunit.xml'
	--exclude='phpunit.xml.dist'
	--exclude='phpcs.xml'
	--exclude='phpcs.xml.dist'
	--exclude='wp-cli.phar'
	--exclude='resources'
	--exclude='package.json'
	--exclude='package-lock.json'
	--exclude='vite.config.js'
	--exclude='postcss.config.cjs'
	--exclude='tailwind.config.cjs'
	--exclude='*.zip'
	--exclude='*.tar.gz'
	--exclude='*.log'
	--exclude='.DS_Store'
	--exclude='Thumbs.db'
)

rsync -a "${RSYNC_EXCLUDES[@]}" ./ "$STAGING/"

if [ ! -f "$STAGING/composer.json" ] || [ ! -f "$STAGING/composer.lock" ]; then
	echo "composer.json and composer.lock must be present in the release copy." >&2
	exit 1
fi

if ! command -v composer >/dev/null 2>&1; then
	echo "composer is required to build the release zip." >&2
	exit 1
fi

(
	cd "$STAGING"
	composer install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist
)

if [ ! -f "$STAGING/vendor/autoload.php" ]; then
	echo "composer install did not produce vendor/autoload.php" >&2
	exit 1
fi

rm -f "$ZIP_PATH"
(
	cd "$PLUGIN_ROOT/dist"
	if command -v zip >/dev/null 2>&1; then
		zip -r "${PLUGIN_SLUG}-${VERSION}.zip" "$PLUGIN_SLUG"
	else
		powershell.exe -NoProfile -Command "Compress-Archive -Path '${PLUGIN_SLUG}' -DestinationPath '${PLUGIN_SLUG}-${VERSION}.zip' -Force"
	fi
)

echo "Built: $ZIP_PATH"
