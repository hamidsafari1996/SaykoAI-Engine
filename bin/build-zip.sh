#!/usr/bin/env bash
#
# Build a production release zip from a clean copy of the plugin.
# Excludes dev/test tooling and dotfiles; runs composer install --no-dev in the package.
#

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PLUGIN_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
PLUGIN_SLUG="saykoai-companion"
DISTIGNORE="$PLUGIN_ROOT/.distignore"

cd "$PLUGIN_ROOT"

VERSION="${SAYKOAI_BUILD_VERSION:-}"
if [ -z "$VERSION" ]; then
	VERSION="$(grep -i '^[[:space:]]*\*[[:space:]]*Version:' saykoai-companion.php | head -1 | sed -E 's/^[^:]*:[[:space:]]*//;s/[[:space:]]*$//')"
fi
if [ -z "$VERSION" ]; then
	echo "Could not read Version from saykoai-companion.php (or set SAYKOAI_BUILD_VERSION)." >&2
	exit 1
fi

STAGING="$PLUGIN_ROOT/dist/$PLUGIN_SLUG"
ZIP_PATH="$PLUGIN_ROOT/dist/${PLUGIN_SLUG}-${VERSION}.zip"
VERIFY_ROOT=""

cleanup() {
	if [ -n "$VERIFY_ROOT" ] && [ -d "$VERIFY_ROOT" ]; then
		rm -rf "$VERIFY_ROOT"
	fi
}
trap cleanup EXIT

# Fail if any path under $1 is a dotfile/dot-dir basename or a *.sh file.
verify_no_hidden_or_shell_scripts() {
	local root=$1
	local label=$2
	local forbidden

	forbidden="$(find "$root" -mindepth 1 \( -name '.*' -o -name '*.sh' \) 2>/dev/null || true)"
	if [ -n "$forbidden" ]; then
		echo "ERROR: ${label} must not contain dotfiles/dot-directories or *.sh files:" >&2
		echo "$forbidden" >&2
		exit 1
	fi
}

rm -rf "$STAGING"
mkdir -p "$PLUGIN_ROOT/dist"

if [ ! -f "$DISTIGNORE" ]; then
	echo "Missing .distignore at $DISTIGNORE" >&2
	exit 1
fi

rsync -a \
	--exclude-from="$DISTIGNORE" \
	--exclude='.*' \
	--exclude='*/.*' \
	--exclude='*.sh' \
	./ "$STAGING/"

# Remove anything rsync may have copied despite exclude rules (nested dot paths, stray scripts).
find "$STAGING" -depth -mindepth 1 \( -name '.*' -o -name '*.sh' \) -exec rm -rf {} + 2>/dev/null || true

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

# Runtime loads vendor/autoload.php (saykoai-companion.php); keep vendor/ with composer.json.
if [ ! -f "$STAGING/vendor/autoload.php" ]; then
	echo "composer install did not produce vendor/autoload.php" >&2
	exit 1
fi

if [ ! -f "$STAGING/composer.json" ]; then
	echo "composer.json missing after composer install." >&2
	exit 1
fi

verify_no_hidden_or_shell_scripts "$STAGING" "staging directory"

rm -f "$ZIP_PATH"
(
	cd "$PLUGIN_ROOT/dist"
	if command -v zip >/dev/null 2>&1; then
		zip -r "${PLUGIN_SLUG}-${VERSION}.zip" "$PLUGIN_SLUG"
	else
		powershell.exe -NoProfile -Command "Compress-Archive -Path '${PLUGIN_SLUG}' -DestinationPath '${PLUGIN_SLUG}-${VERSION}.zip' -Force"
	fi
)

if [ ! -f "$ZIP_PATH" ]; then
	echo "Failed to create zip: $ZIP_PATH" >&2
	exit 1
fi

VERIFY_ROOT="$(mktemp -d)"
if command -v unzip >/dev/null 2>&1; then
	unzip -q "$ZIP_PATH" -d "$VERIFY_ROOT"
else
	powershell.exe -NoProfile -Command "Expand-Archive -Path '${ZIP_PATH//\//\\}' -DestinationPath '${VERIFY_ROOT//\//\\}' -Force"
fi

if [ ! -d "$VERIFY_ROOT/$PLUGIN_SLUG" ]; then
	echo "ERROR: Zip must contain a top-level folder named ${PLUGIN_SLUG}/" >&2
	find "$VERIFY_ROOT" -maxdepth 2 -type d >&2 || true
	exit 1
fi

verify_no_hidden_or_shell_scripts "$VERIFY_ROOT/$PLUGIN_SLUG" "release zip"

if [ -d "$VERIFY_ROOT/$PLUGIN_SLUG/vendor" ] && [ ! -f "$VERIFY_ROOT/$PLUGIN_SLUG/composer.json" ]; then
	echo "ERROR: vendor/ is present but composer.json is missing in the zip." >&2
	exit 1
fi

echo "Built: $ZIP_PATH"
echo "Verified: no dotfiles/dot-directories or *.sh under ${PLUGIN_SLUG}/"
