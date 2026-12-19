#!/usr/bin/env bash
# Run on Pi; the existing actual reporter remains private. Nothing is sent to GitHub.
set -euo pipefail
umask 077
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DEST="${STP_TEST_DIR:-$HOME/stadtrat-wordpress-test}"
if [[ $# -lt 2 || $# -gt 3 ]]; then
    echo "Aufruf: $0 <Actual-Reporter-Verzeichnis> <Schlüssel-deines-Budgettopfs> [Jahr]" >&2; exit 2
fi
REPORTER="$(cd "$1" && pwd)"
FUND="$2"
YEAR="${3:-$(TZ=Europe/Berlin date +%Y)}"
[[ "$YEAR" =~ ^20[0-9]{2}$ ]] || { echo 'Ungültiges Jahr' >&2; exit 2; }
[[ -f "$DEST/.stadtrat-lan-test" && -r "$DEST/.env" && -f "$DEST/compose.yaml" ]] || { echo 'LAN-Teststack nicht gefunden' >&2; exit 1; }
[[ -f "$REPORTER/compose.yaml" && -f "$REPORTER/config.cjs" ]] || { echo 'Actual-Reporter-Verzeichnis nicht gefunden' >&2; exit 1; }
if docker info >/dev/null 2>&1; then DOCKER=(docker); elif sudo docker info >/dev/null 2>&1; then DOCKER=(sudo docker); else echo 'Docker nicht erreichbar' >&2; exit 1; fi
# Use existing API integration and its local secret mounts. Do not copy its configuration.
# Run the CLI only, leaving running finance services untouched.
(cd "$REPORTER" && "${DOCKER[@]}" compose --profile cli run --rm --no-deps -T reporter "$YEAR" >/dev/null)
SNAPSHOT="$(python3 "$HERE/../tools/actual-budget-snapshot.py" "$REPORTER/reports/AG-Mittelverwendungsnachweis-$YEAR.json" "$FUND")"
# Only validated non-sensitive JSON is passed as CLI argument. Avoid shell evaluation
# of input, and keep the raw report on the host. Require installed plugin 1.7.9+.
"${DOCKER[@]}" compose --project-name stadtrat-wp-test --project-directory "$DEST" --env-file "$DEST/.env" -f "$DEST/compose.yaml" run --rm --no-deps -T cli eval-file /var/www/html/wp-content/plugins/stadtrat-transparenz/includes/budget-sync-cli.php "$SNAPSHOT"
