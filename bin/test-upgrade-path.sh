#!/usr/bin/env bash
# Test the previous public ZIP and working tree against the same stored site.
# FW_PREVIOUS_VERSION tests the upgrade from an older public release (for example 1.0.3).
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."
repo="$PWD"
core="${WP_TESTS_ABSPATH:-}"
if [[ -z "$core" ]]; then
	core="$(bash bin/install-wp-core.sh "${WP_CORE_VERSION:-latest}" "$repo/.cache/wp-core/${WP_CORE_VERSION:-latest}")"
fi
export WP_TESTS_ABSPATH="$core"

tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
export FW_PREVIOUS_VERSION="${FW_PREVIOUS_VERSION:-1.1.0}"
FW_UPGRADE_VERSION="$(sed -n 's/^ \* Version: *//p' formwright.php)"
export FW_UPGRADE_VERSION
zip="${FW_PREVIOUS_ZIP:-$tmp/formwright.zip}"
if [[ -z "${FW_PREVIOUS_ZIP:-}" ]]; then
	curl -fsSL --retry 2 "https://downloads.wordpress.org/plugin/formwright.${FW_PREVIOUS_VERSION}.zip" -o "$zip"
fi
unzip -q "$zip" -d "$tmp/previous"
previous="$tmp/previous/formwright/formwright.php"
test -f "$previous"
# The previous build's Composer autoloader classes are named from the same lock hash as this checkout's dev
# vendor/, which the test bootstrap has already loaded: rename them so both builds can load in one process.
grep -rlE 'Composer(AutoloaderInit|StaticInit)[0-9a-f]{32}' "$tmp/previous/formwright" --include='*.php' \
	| xargs -r sed -i -E 's/(Composer(AutoloaderInit|StaticInit)[0-9a-f]{32})/\1FwPrevious/g'

FW_UPGRADE_CACHE="$repo/tests/user-configs/snapshots/_previous"
mkdir -p "$FW_UPGRADE_CACHE"
export FW_UPGRADE_CACHE

run_phase() {
	local phase="$1" plugin="$2"
	FW_UPGRADE_PHASE="$phase" FW_UPGRADE_PLUGIN_FILE="$plugin" \
		"${PHP:-php}" vendor/phpunit/phpunit/phpunit --bootstrap tests/phpunit/bootstrap-user-configs.php \
		--colors=never tests/phpunit/includes/UpgradePathTest.php
}

mutation="${FW_UPGRADE_MUTATION:-0}"
matched=0
for fixture in tests/user-configs/{0[1-9],1[0-9],20}-*.php; do
	slug="$(basename "$fixture" .php)"
	if [[ $# -gt 0 && "$slug" != "$1"* ]]; then
		continue
	fi
	matched=1
	export FW_UPGRADE_CONFIG="$slug"
	unset WP_TESTS_SKIP_INSTALL WP_TESTS_MULTISITE
	if [[ "$slug" == 19-* ]]; then
		export WP_TESTS_MULTISITE=1
	fi
	echo "$slug — previous public release, upgrade and downgrade"
	run_phase previous "$previous"
	export WP_TESTS_SKIP_INSTALL=1
	run_phase upgraded "$repo/formwright.php"
	if [[ "$mutation" == 1 && "$slug" == 02-* ]]; then
		sed 's/if ( ! isset( self::FORMATS\[ \$m\[1\] \] ) )/if ( "v1" === $m[1] || ! isset( self::FORMATS[ $m[1] ] ) )/' \
			includes/class-render-token.php > "$tmp/class-render-token.php"
		grep -Fq '"v1" === $m[1]' "$tmp/class-render-token.php"
		if FW_UPGRADE_TOKEN_FILE="$tmp/class-render-token.php" run_phase mutated "$repo/formwright.php" > "$tmp/mutation.log" 2>&1; then
			echo 'Mutation 11 survived.' >&2
			exit 1
		fi
		grep -F 'S15: cached render token refused' "$tmp/mutation.log"
	fi
	run_phase downgraded "$previous"
done
test "$matched" -eq 1
