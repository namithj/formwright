#!/usr/bin/env bash
#
# The browser-test release gate, run locally instead of on GitHub runners.
#
#   bin/e2e-gate.sh            (or: npm run test:e2e:gate)
#
# For each WordPress/PHP pair in FW_E2E_MATRIX it builds a throwaway site with bin/setup-e2e-local-site.sh,
# serves it with PHP's built-in server (bin/e2e-router.php), then runs the four feature specs and the user-config browser checks (configs
# 01-21; 19 is multisite and runs in PHPUnit only). When every run passes it records the commit in
# .cache/e2e-gate/<sha>.txt. bin/git-hooks/pre-push refuses to push a v* tag whose commit has no such record.
#
# The working tree must be clean, so the record names exactly what was tested. FW_E2E_ALLOW_DIRTY=1 runs the
# tests on uncommitted changes but records nothing.
#
# Environment (all optional):
#   FW_E2E_MATRIX   "6.8:php8.2 latest:php"   WordPress version:PHP binary pairs. PHP 7.4 is not used locally:
#                                            PHPUnit on PHP 7.4 still runs in CI (tests.yml).
#   FW_E2E_DIR      ${TMPDIR:-/tmp}/formwright-e2e   where the throwaway sites are built (outside the repo: they link back to it)
#   FW_E2E_PORT     8889                      local port for the test server
#   DB_HOST DB_USER DB_PASSWORD               passed to bin/setup-e2e-local-site.sh (defaults: db, root, root)
#   PLAYWRIGHT_BROWSERS_PATH                  where `npx playwright install chromium` put the browser
#
# Each site uses its own database (formwright_e2e_<version>), which is dropped and created: never reuse a name.

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."
root="$PWD"

dirty=0
if [[ -n "$(git status --porcelain)" ]]; then
	if [[ "${FW_E2E_ALLOW_DIRTY:-}" != 1 ]]; then
		echo "e2e-gate: the working tree has changes. Commit or stash them first, so the pass record names what was tested" >&2
		echo "e2e-gate: (or set FW_E2E_ALLOW_DIRTY=1 to run the tests without recording a pass)." >&2
		exit 1
	fi
	dirty=1
fi
sha="$(git rev-parse HEAD)"

matrix="${FW_E2E_MATRIX:-6.8:php8.2 latest:php}"
sites="${FW_E2E_DIR:-${TMPDIR:-/tmp}/formwright-e2e}"
port="${FW_E2E_PORT:-8889}"
base="http://localhost:${port}"
log_dir="$root/.cache/e2e-gate/logs"
mkdir -p "$sites" "$log_dir" "$root/tests/e2e/.state"

server_pid=''
stop_server() {
	if [[ -n "$server_pid" ]]; then
		kill "$server_pid" 2> /dev/null || true
		wait "$server_pid" 2> /dev/null || true
		server_pid=''
	fi
}
trap stop_server EXIT

echo "e2e-gate: building assets"
npm run -s build > "$log_dir/build.log" 2>&1 || { echo "e2e-gate: npm run build failed, see $log_dir/build.log" >&2; exit 1; }

wp_cli="$(command -v wp)" || { echo "e2e-gate: WP-CLI (wp) is not installed." >&2; exit 1; }
base_path="$PATH"
results=()
for pair in $matrix; do
	wp_version="${pair%%:*}"
	php_bin="${pair#*:}"
	if ! command -v "$php_bin" > /dev/null; then
		echo "e2e-gate: $php_bin is not installed (FW_E2E_MATRIX pair $pair)." >&2
		exit 1
	fi
	php_version="$("$php_bin" -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')"
	label="WP ${wp_version} / PHP ${php_version}"
	site="$sites/wp-${wp_version}"
	# Run WP-CLI on the chosen PHP too (site setup and the config runner call `wp`): a `wp` shim first on PATH.
	shim="$sites/bin-${php_version}"
	mkdir -p "$shim"
	printf '#!/usr/bin/env bash\nexec %q %q "$@"\n' "$(command -v "$php_bin")" "$wp_cli" > "$shim/wp"
	chmod +x "$shim/wp"
	export PATH="$shim:$base_path"

	echo "e2e-gate: [$label] building the site"
	WP_VERSION="$wp_version" WP_BASE_URL="$base" DB_NAME="formwright_e2e_${wp_version//./_}" \
		bash bin/setup-e2e-local-site.sh "$site" > "$log_dir/setup-${wp_version}.log" 2>&1 \
		|| { echo "e2e-gate: site setup failed, see $log_dir/setup-${wp_version}.log" >&2; exit 1; }
	actual="$(wp --path="$site" core version)"

	if curl -s -o /dev/null "$base/"; then
		echo "e2e-gate: something is already listening on $base. Stop it or set FW_E2E_PORT." >&2
		exit 1
	fi
	# PHP's built-in server with our router: `wp server` refuses files reached through the plugin symlink.
	"$php_bin" -S "localhost:${port}" -t "$site" "$root/bin/e2e-router.php" > "$log_dir/server-${wp_version}.log" 2>&1 &
	server_pid=$!
	for _ in $(seq 1 30); do
		curl -fs -o /dev/null "$base/" && break
		sleep 1
	done
	curl -fs -o /dev/null "$base/" || { echo "e2e-gate: the server on $base did not answer." >&2; exit 1; }

	echo "e2e-gate: [$label] feature specs"
	FW_WP_PATH="$site" FW_E2E_NOW_FILE="$root/tests/e2e/.state/now" WP_BASE_URL="$base" \
		npx playwright test tests/e2e/editor.spec.js tests/e2e/front-end.spec.js tests/e2e/admin.spec.js tests/e2e/settings.spec.js \
		--reporter=line > "$log_dir/features-${wp_version}.log" 2>&1 \
		|| { tail -40 "$log_dir/features-${wp_version}.log" >&2; echo "e2e-gate: [$label] feature specs failed, see $log_dir/features-${wp_version}.log" >&2; exit 1; }

	echo "e2e-gate: [$label] user configs"
	FW_E2E_WP_PATH="$site" WP_BASE_URL="$base" npm run -s test:e2e:configs > "$log_dir/configs-${wp_version}.log" 2>&1 \
		|| { grep -E 'FAIL' "$log_dir/configs-${wp_version}.log" >&2 || true; echo "e2e-gate: [$label] user configs failed, see $log_dir/configs-${wp_version}.log" >&2; exit 1; }

	stop_server
	results+=( "WP ${actual} / PHP ${php_version}: feature specs and user configs passed" )
done

if [[ "$dirty" == 1 ]]; then
	printf '%s\n' "${results[@]}"
	echo "e2e-gate: PASS on a working tree with changes; nothing recorded."
	exit 0
fi
record="$root/.cache/e2e-gate/${sha}.txt"
{
	echo "commit: $sha"
	echo "date: $(date -u +%Y-%m-%dT%H:%M:%SZ)"
	printf '%s\n' "${results[@]}"
} > "$record"
echo "e2e-gate: PASS. Recorded in ${record#"$root"/}"
