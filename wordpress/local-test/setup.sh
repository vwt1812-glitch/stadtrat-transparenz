#!/usr/bin/env bash
# Installs only a new, isolated local Docker Compose project.
set -Eeuo pipefail
umask 077

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SOURCE="$HERE/../stadtrat-transparenz"
DEST="${STP_TEST_DIR:-$HOME/stadtrat-wordpress-test}"
PROJECT="stadtrat-wp-test"
HOST_PORT="${HOST_PORT:-8765}"
LAN_IP="${LAN_IP:-}"
MARKER="$DEST/.stadtrat-lan-test"
fail() { printf 'Fehler: %s\n' "$*" >&2; exit 1; }

trap 'echo "Einrichtung unterbrochen. Nur der Teststack ist betroffen. Prüfe die Meldung oben; danach setup.sh erneut starten." >&2' ERR

for command in docker ip python3; do
    command -v "$command" >/dev/null || fail "Programm fehlt: $command"
done
[[ "$(getconf LONG_BIT)" == "64" ]] || fail "Bitte ein 64-Bit-System (ARM64/aarch64 auf dem Pi) verwenden."
[[ -f "$SOURCE/stadtrat-transparenz.php" ]] || fail "Plugin-Quellcode fehlt."
[[ ! -L "$DEST" ]] || fail "Das Testverzeichnis darf kein Symlink sein."
if docker info >/dev/null 2>&1; then
    DOCKER=(docker)
elif command -v sudo >/dev/null && sudo docker info >/dev/null; then
    DOCKER=(sudo docker)
else
    fail "Docker ist nicht erreichbar."
fi
"${DOCKER[@]}" compose version >/dev/null || fail "Docker Compose v2 wird benötigt."

if [[ -d "$DEST" && ! -f "$MARKER" ]]; then
    fail "$DEST existiert bereits und wurde nicht von diesem Setup angelegt. Nichts wurde überschrieben."
fi
if [[ -f "$MARKER" ]]; then
    [[ -f "$DEST/.env" && -f "$DEST/.admin-password" ]] || fail "Testverzeichnis ist unvollständig; bitte nicht manuell überschreiben."
    LAN_IP="$(sed -n 's/^LAN_IP=//p' "$DEST/.env")"
    HOST_PORT="$(sed -n 's/^HOST_PORT=//p' "$DEST/.env")"
else
    [[ -z "$("${DOCKER[@]}" ps -aq --filter "label=com.docker.compose.project=$PROJECT")" ]] || fail "Docker-Projekt $PROJECT existiert bereits außerhalb dieses Testverzeichnisses."
fi

# Nur RFC1918-Adressen physischer (Ethernet/WLAN) Interfaces ermitteln.
# Bei LAN_IP=… muss diese Adresse tatsächlich auf einem solchen Interface existieren.
read -r LAN_IP LAN_CIDR < <(LAN_IP="$LAN_IP" python3 - <<'PY'
import os, json, ipaddress, subprocess, sys
private = [ipaddress.ip_network(x) for x in ('10.0.0.0/8','172.16.0.0/12','192.168.0.0/16')]
requested = os.environ.get('LAN_IP','')
links = json.loads(subprocess.check_output(['ip','-j','-4','addr','show','up']))
defaults = json.loads(subprocess.check_output(['ip','-j','-4','route','show','default']))
default_devices = {x.get('dev') for x in defaults}
candidates = []
for link in links:
    dev = link.get('ifname','')
    if not dev.startswith(('eth','en','wl')):
        continue
    for addr in link.get('addr_info',[]):
        if addr.get('family') != 'inet':
            continue
        ip = ipaddress.ip_interface(f"{addr['local']}/{addr['prefixlen']}")
        if any(ip.network.subnet_of(net) for net in private):
            candidates.append((str(ip.ip),str(ip.network),dev))
if requested:
    candidates = [x for x in candidates if x[0]==requested]
else:
    preferred = [x for x in candidates if x[2] in default_devices]
    candidates = preferred or candidates
if len(candidates) != 1:
    print('Keine eindeutige private LAN-Adresse. Kandidaten:', candidates, file=sys.stderr)
    print('Ggf. LAN_IP=<private IPv4 von eth0/wlan0> bash setup.sh ausführen.', file=sys.stderr)
    sys.exit(1)
print(candidates[0][0],candidates[0][1])
PY
) || fail "Private LAN-Adresse konnte nicht eindeutig ermittelt werden."
[[ "$HOST_PORT" =~ ^[0-9]+$ && "${#HOST_PORT}" -le 5 ]] || fail "Ungültiger Port."
HOST_PORT=$((10#$HOST_PORT))
(( HOST_PORT >= 1024 && HOST_PORT <= 65535 )) || fail "Bitte einen freien Port zwischen 1024 und 65535 wählen."
URL="http://$LAN_IP:$HOST_PORT"
echo "Separater LAN-Test: $URL (nur Netz $LAN_CIDR)"
echo "Projekt: $PROJECT | Datenverzeichnis: $DEST"
echo "Keine Änderungen an vorhandenen Diensten, Portfreigaben, DNS, IPv6 oder Reverse-Proxys."
if [[ "${STP_TEST_YES:-0}" != "1" ]]; then
    read -r -p "Teststack starten? [j/N] " answer
    [[ "$answer" =~ ^[jJyY]$ ]] || { echo "Abgebrochen."; exit 0; }
fi

if [[ ! -f "$MARKER" ]]; then
    # Nur vor Erstinstallation auf Portkonflikt prüfen.
    LAN_IP="$LAN_IP" HOST_PORT="$HOST_PORT" python3 - <<'PY'
import socket, os
s=socket.socket()
try:
    s.bind((os.environ['LAN_IP'],int(os.environ['HOST_PORT'])))
except OSError as e:
    raise SystemExit(f"Port bereits belegt oder nicht bindbar: {e}; anderen HOST_PORT wählen.")
finally:
    s.close()
PY
    mkdir -p "$DEST"
    LAN_IP="$LAN_IP" HOST_PORT="$HOST_PORT" DEST="$DEST" python3 - <<'PY'
import os, secrets, pathlib
dest = pathlib.Path(os.environ['DEST'])
env=(
    f"LAN_IP={os.environ['LAN_IP']}\n"
    f"HOST_PORT={os.environ['HOST_PORT']}\n"
    f"DB_PASSWORD={secrets.token_hex(24)}\n"
    f"DB_ROOT_PASSWORD={secrets.token_hex(24)}\n"
)
(dest/'.env').write_text(env)
(dest/'.admin-password').write_text(secrets.token_hex(16)+'\n')
PY
    touch "$MARKER"
fi
mkdir -p "$DEST/plugin"
cp "$HERE/compose.yaml" "$DEST/compose.yaml"
cp "$HERE/disable-mail.php" "$DEST/disable-mail.php"
rm -f "$DEST/plugin/includes/budget-sync-cli.php"
cp -R "$SOURCE/." "$DEST/plugin/"
sed -e "s|__LAN_CIDR__|$LAN_CIDR|g" -e "s|__LAN_IP__|$LAN_IP|g" -e "s|__HOST_PORT__|$HOST_PORT|g" "$HERE/nginx.conf.template" > "$DEST/nginx.conf"
# Container muss Konfiguration und strikt öffentliche Plugin-Dateien lesen können.
chmod 755 "$DEST/plugin"
find "$DEST/plugin" -type d -exec chmod 755 {} +
find "$DEST/plugin" -type f -exec chmod 644 {} +
chmod 644 "$DEST/nginx.conf" "$DEST/disable-mail.php"
chmod 600 "$DEST/.env" "$DEST/.admin-password"

compose() { "${DOCKER[@]}" compose --project-name "$PROJECT" --project-directory "$DEST" --env-file "$DEST/.env" -f "$DEST/compose.yaml" "$@"; }
wp() { compose run --rm --no-deps -T cli "$@"; }

compose config --quiet
compose up -d db wordpress
ready=0
for attempt in $(seq 1 60); do
    if compose exec -T wordpress test -f /var/www/html/wp-config.php; then ready=1; break; fi
    sleep 2
done
[[ "$ready" == 1 ]] || fail "WordPress hat wp-config.php nicht rechtzeitig erzeugt. Prüfe die Container-Logs."

# Dateien nur in das eigene, vom Teststack erzeugte WordPress-Volume kopieren.
compose exec -T wordpress sh -ec '
  mkdir -p /var/www/html/wp-content/plugins/stadtrat-transparenz /var/www/html/wp-content/mu-plugins
  rm -f /var/www/html/wp-content/plugins/stadtrat-transparenz/includes/budget-sync-cli.php
  cp -R /opt/stadtrat-plugin/. /var/www/html/wp-content/plugins/stadtrat-transparenz/
  cp /opt/stadtrat-disable-mail.php /var/www/html/wp-content/mu-plugins/stp-local-test.php
  chown -R www-data:www-data /var/www/html/wp-content/plugins/stadtrat-transparenz /var/www/html/wp-content/mu-plugins
'
if ! wp core is-installed; then
    wp core install --url="$URL" --title='Stadtrat-Transparenz – LAN-Test' \
        --admin_user=stadtrat-test --admin_password="$(cat "$DEST/.admin-password")" \
        --admin_email='stadtrat-test@example.invalid' --skip-email
fi
# Das Setup verwendet ausschließlich die lokale Test-Datenbank.
wp option update blog_public 0
wp option update timezone_string Europe/Berlin
wp plugin activate stadtrat-transparenz
wp eval '
if (!get_option("stp_imported")) {
    $message=stp_initial_import();
    if (!get_option("stp_imported")) WP_CLI::error($message);
    WP_CLI::log($message);
}
if (!get_option("stp_local_test_ready")) {
    $id=(int)get_option("stp_portal_page");
    if (!$id) WP_CLI::error("Test-Startseite nicht vorhanden.");
    $updated=wp_update_post(["ID"=>$id,"post_status"=>"publish"],true);
    if (is_wp_error($updated) || !$updated) WP_CLI::error("Test-Startseite konnte nicht veröffentlicht werden.");
    update_option("page_on_front",$id);
    update_option("show_on_front","page");
    update_option("stp_local_test_ready",true,false);
}
if (!stp_page_map()) {
    $result=stp_migrate_portal_pages(true);
    if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
    WP_CLI::log($result);
} elseif (!get_option("stp_multipage_published")) {
    $result=stp_publish_portal_pages();
    if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
    WP_CLI::log($result);
}
if (!get_option("stp_editorial_ready")) {
    $result=stp_prepare_editorial_pages(true);
    if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
    WP_CLI::log($result);
}
$result=stp_migrate_mandate_identity();
if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
$result=stp_migrate_profile_social_links();
if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
$result=stp_migrate_profile_identity_178();
if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
$result=stp_migrate_budget_calendar_179();
if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
$result=stp_prepare_launch_pages();
if (is_wp_error($result)) WP_CLI::error($result);
WP_CLI::log($result);
$drafts=stp_prepare_launch_reports();
if (is_wp_error($drafts)) WP_CLI::error($drafts);
WP_CLI::log($drafts . " neue redaktionelle Berichtsentwürfe (nicht veröffentlicht).");
'
wp rewrite structure '/%postname%/'
wp rewrite flush
wp plugin get stadtrat-transparenz --field=version
compose restart wordpress
compose up -d proxy
# Prüfe die vom Docker-Daemon tatsächlich gesetzten Host-Portbindungen.
# Beim geringsten unerwarteten Binding wird der eigene Proxy gestoppt.
proxy_bindings="$("${DOCKER[@]}" inspect --format '{{json .HostConfig.PortBindings}}' "$(compose ps -q proxy)")"
wp_bindings="$("${DOCKER[@]}" inspect --format '{{json .HostConfig.PortBindings}}' "$(compose ps -q wordpress)")"
db_bindings="$("${DOCKER[@]}" inspect --format '{{json .HostConfig.PortBindings}}' "$(compose ps -q db)")"
if ! PROXY_BINDINGS="$proxy_bindings" WP_BINDINGS="$wp_bindings" DB_BINDINGS="$db_bindings" LAN_IP="$LAN_IP" HOST_PORT="$HOST_PORT" python3 - <<'PYBIND'
import os,json
proxy=json.loads(os.environ["PROXY_BINDINGS"]) or {}
wp=json.loads(os.environ["WP_BINDINGS"]) or {}
db=json.loads(os.environ["DB_BINDINGS"]) or {}
expected={"80/tcp":[{"HostIp":os.environ["LAN_IP"],"HostPort":os.environ["HOST_PORT"]}]}
# Unveröffentlichte EXPOSE-Ports können als null oder leere Liste vorkommen.
published=lambda ports: {key: value for key,value in ports.items() if value}
assert published(proxy)==expected, f"Unerwartete Proxy-Portbindungen: {published(proxy)}"
assert not published(wp), f"Unerwartete WordPress-Portbindungen: {published(wp)}"
assert not published(db), f"Unerwartete DB-Portbindungen: {published(db)}"
print("Portbindung geprüft: Nur private LAN-IPv4 des Proxys.")
PYBIND
then
    compose stop proxy
    fail "Portbindung nicht korrekt; Testproxy gestoppt."
fi
compose exec -T proxy nginx -t
# Prüfen, ob WordPress hinter dem LAN-Proxy einen gültigen RSS-Feed liefert.
# Proxy-Loopback ist nur innerhalb des Containers zugelassen.
rss_ready=0
for attempt in $(seq 1 12); do
    if rss="$(compose exec -T proxy wget -qO- http://127.0.0.1/feed/stadtratsarbeit/ 2>/dev/null)" && [[ "$rss" == *'<rss version="2.0"'* ]]; then
        rss_ready=1; break
    fi
    sleep 2
done
[[ "$rss_ready" == 1 ]] || fail "Interner RSS-Test fehlgeschlagen. Prüfe WordPress- und Proxy-Logs."
echo "Interner HTTP/RSS-Test erfolgreich."
printf '\nLokale Testinstallation gestartet: %s\n' "$URL"
printf 'WordPress-Backend: %s/wp-admin/\nBenutzer: stadtrat-test\n' "$URL"
printf 'Passwort lokal ansehen (nicht hier im Chat posten): cat %q\n' "$DEST/.admin-password"
printf 'RSS: %s/feed/stadtratsarbeit/\n' "$URL"
printf 'Betrieb: Nur LAN, kein automatischer Mailversand, kein WP-Cron. Manueller RIS/Kalenderabgleich ist im Dashboard weiterhin möglich.\n'
printf 'Stoppen (Daten bleiben erhalten): cd %q && ' "$DEST"
printf '%s ' "${DOCKER[@]}"
printf 'compose -p %s down\n' "$PROJECT" 
