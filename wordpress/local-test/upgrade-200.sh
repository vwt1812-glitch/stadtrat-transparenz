#!/usr/bin/env bash
# Upgrade only an existing isolated LAN test, no reinstall/sync/production changes.
set -Eeuo pipefail
umask 077
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SOURCE="$HERE/../stadtrat-transparenz"
DEST="${STP_TEST_DIR:-$HOME/stadtrat-wordpress-test}"
PROJECT=stadtrat-wp-test
fail(){ echo "Fehler: $*" >&2; exit 1; }
[[ -d "$DEST" && ! -L "$DEST" && -f "$DEST/.stadtrat-lan-test" && -f "$DEST/compose.yaml" && -f "$DEST/.env" ]] || fail "Keine bestehende LAN-Testinstallation gefunden."
grep -Eq '^ \* Version: 2\.0\.[0-9]+$' "$SOURCE/stadtrat-transparenz.php" || fail "Falscher Quellcode."
if docker info >/dev/null 2>&1; then DOCKER=(docker); elif sudo docker info >/dev/null; then DOCKER=(sudo docker); else fail "Docker nicht erreichbar."; fi
compose(){ "${DOCKER[@]}" compose --project-name "$PROJECT" --project-directory "$DEST" --env-file "$DEST/.env" -f "$DEST/compose.yaml" "$@"; }
wp(){ compose run --rm --no-deps -T cli "$@"; }
# Existing running containers must belong to this exact Compose directory.
for service in wordpress db proxy; do
  cid="$(compose ps -q "$service")"
  [[ -n "$cid" ]] || fail "$service läuft nicht; bitte vorhandenen Teststack starten."
  dir="$("${DOCKER[@]}" inspect -f '{{index .Config.Labels "com.docker.compose.project.working_dir"}}' "$cid")"
  [[ "$(realpath "$dir")" == "$(realpath "$DEST")" ]] || fail "Container gehört nicht zu diesem Testverzeichnis."
done
wp eval 'if(wp_get_environment_type()!=="local"||!defined("STP_LAN_LEGAL_PREVIEW")||!STP_LAN_LEGAL_PREVIEW||!stp_portal_multipage()) WP_CLI::error("Kein bestehendes lokales Portal.");'
# Double-check published port: only the existing private LAN bind, no WP or DB port.
LAN_IP="$(sed -n 's/^LAN_IP=//p' "$DEST/.env")"
HOST_PORT="$(sed -n 's/^HOST_PORT=//p' "$DEST/.env")"
export LAN_IP HOST_PORT
for service in wordpress db proxy; do
  cid="$(compose ps -q "$service")"
  "${DOCKER[@]}" inspect -f '{{json .HostConfig.PortBindings}}' "$cid" | SERVICE="$service" python3 -c 'import json,sys,os,ipaddress; b={k:v for k,v in (json.load(sys.stdin) or {}).items() if v}; ip=os.environ["LAN_IP"]; a=ipaddress.ip_address(ip); assert any(a in ipaddress.ip_network(n) for n in ("10.0.0.0/8","172.16.0.0/12","192.168.0.0/16")); assert b==({"80/tcp":[{"HostIp":ip,"HostPort":os.environ["HOST_PORT"]}]} if os.environ["SERVICE"]=="proxy" else {}), "Unerwartete Portbindung"'
done
if [[ "${STP_TEST_YES:-0}" != 1 ]]; then
  read -r -p "Bestehenden LAN-Test auf Version 2.0 aktualisieren? [j/N] " answer
  [[ "$answer" =~ ^[jJyY]$ ]] || exit 0
fi
BACKUP="$DEST/backups/v200-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$BACKUP"
echo "Sichere lokale Datenbank und bisheriges Plugin nach $BACKUP"
compose exec -T db sh -ec 'exec mariadb-dump --single-transaction --quick --user=root --password="$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' | gzip > "$BACKUP/database.sql.gz"
gzip -t "$BACKUP/database.sql.gz"
compose exec -T wordpress tar -czf - -C /var/www/html/wp-content/plugins stadtrat-transparenz > "$BACKUP/plugin.tar.gz"
tar -tzf "$BACKUP/plugin.tar.gz" >/dev/null
# Fingerprint existing content/options without outputting private details.
fingerprint(){
  wp eval 'global $wpdb; $p=$wpdb->get_results("SELECT ID,post_type,post_status,post_password,post_title,post_content,post_excerpt FROM {$wpdb->posts} WHERE post_type IN (\"page\",\"stp_antrag\",\"stp_bericht\",\"stp_gremium\",\"stp_ausgabe\") ORDER BY ID",ARRAY_A); echo hash("sha256",serialize([$p,get_option("stp_calendar"),get_option("stp_budget"),get_option("stp_multipage_pages"),get_option("stp_launch_pages"),get_option("active_plugins")]));' 
}
before="$(fingerprint)"
old_design="$(wp option get stp_design_200_enabled 2>/dev/null || true)"
echo "Prüfe PHP-Syntax im laufenden WordPress-Container."
stage="$(compose exec -T wordpress mktemp -d /tmp/stp-v200.XXXXXX | tr -d '\r')"
[[ "$stage" == /tmp/stp-v200.* ]] || fail "Temporärer Pfad ungültig."
tar -cf - -C "$SOURCE" . | compose exec -T wordpress tar -xf - -C "$stage"
compose exec -T wordpress sh -ec 'find "$1" -name "*.php" -exec php -l {} \;' sh "$stage"
# php -l with find -exec alone doesn't propagate every failure; explicitly fail.
compose exec -T wordpress sh -ec 'find "$1" -name "*.php" -print0 | xargs -0 -n1 php -l >/dev/null' sh "$stage"
restore_plugin(){
  echo "Upgrade fehlgeschlagen – stelle bisheriges Plugin wieder her. Backup: $BACKUP" >&2
  compose exec -T wordpress sh -ec 'rm -rf /var/www/html/wp-content/plugins/stadtrat-transparenz; tar -xzf - -C /var/www/html/wp-content/plugins' < "$BACKUP/plugin.tar.gz" || true
  if [[ "$old_design" == 1 ]]; then wp option update stp_design_200_enabled 1 >/dev/null 2>&1 || true; else wp option delete stp_design_200_enabled >/dev/null 2>&1 || true; fi
  compose restart wordpress || true
}
trap restore_plugin ERR
compose exec -T wordpress sh -ec 'cp -R "$1"/. /var/www/html/wp-content/plugins/stadtrat-transparenz/; chown -R www-data:www-data /var/www/html/wp-content/plugins/stadtrat-transparenz; rm -rf "$1"' sh "$stage"
wp eval '$r=stp_200_enable(); if(is_wp_error($r)) WP_CLI::error($r->get_error_message()); WP_CLI::success("Design 2.0 aktiviert.");'
wp rewrite flush
after="$(fingerprint)"
[[ "$before" == "$after" ]] || { restore_plugin; fail "Bestehende Seiten, Beiträge oder Einstellungen haben sich geändert. Backup: $BACKUP"; }
compose restart wordpress
ready=0
for attempt in $(seq 1 30); do
  if compose exec -T proxy wget -qO- http://127.0.0.1/ > "$BACKUP/home-check.html" && grep -q 'stp-v200' "$BACKUP/home-check.html"; then ready=1; break; fi
  sleep 2
done
[[ "$ready" == 1 ]] || { restore_plugin; fail "Lokale Startseite nicht erreichbar."; }
compose exec -T proxy wget -qO- http://127.0.0.1/feed/stadtratsarbeit/ > "$BACKUP/feed-check.xml"
grep -q '<rss' "$BACKUP/feed-check.xml"
wp eval 'echo "Budget-Anbindung: ".(stp_ag_budget_provider() ? (stp_ag_budget_summary()!==null?"Daten übernommen":"Provider aktiv, Datenstand nicht verfügbar"):"Kein externer Provider gefunden").PHP_EOL;'
wp plugin get stadtrat-transparenz --field=version
# Mirror code for later setup runs, retaining existing unrelated plugins/data.
mkdir -p "$DEST/plugin"
cp -R "$SOURCE/." "$DEST/plugin/"
chmod 755 "$DEST/plugin"
find "$DEST/plugin" -type d -exec chmod 755 {} +
find "$DEST/plugin" -type f -exec chmod 644 {} +
trap - ERR
echo "Fertig: http://$LAN_IP:$HOST_PORT/ | Datenbank und vorhandene Inhalte unverändert. Backup: $BACKUP"
