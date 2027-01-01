#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
DEST="${STP_PROD_DIR:-$HOME/stadtrat-wordpress-production}"
[[ -f "$DEST/.stadtrat-production-ready" && -f "$DEST/.env" && -f "$DEST/compose.yaml" ]] || { echo "Produktionsstack nicht gefunden." >&2; exit 1; }
if docker info >/dev/null 2>&1; then DOCKER=(docker); elif sudo docker info >/dev/null 2>&1; then DOCKER=(sudo docker); else exit 1; fi
c() { "${DOCKER[@]}" compose --project-name stadtrat-wp-prod --project-directory "$DEST" --env-file "$DEST/.env" -f "$DEST/compose.yaml" "$@"; }
dir="$(mktemp -d "$DEST/backups/prod-$(date -u +%Y%m%dT%H%M%SZ)-XXXXXX")"
c exec -T db sh -ec 'exec mariadb-dump --single-transaction --quick --skip-lock-tables -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' | gzip > "$dir/database.sql.gz"
c exec -T wordpress tar -C /var/www/html -cf - wp-content | gzip > "$dir/wp-content.tar.gz"
gzip -t "$dir/database.sql.gz" "$dir/wp-content.tar.gz"
printf 'Sicherung gespeichert: %s\n' "$dir"
