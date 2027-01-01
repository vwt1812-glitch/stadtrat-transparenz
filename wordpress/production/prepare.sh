#!/usr/bin/env bash
# Read from the existing LAN stack; create only a new protected production copy.
set -Eeuo pipefail
umask 077
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SOURCE="$HERE/../stadtrat-transparenz"
TEST="${STP_TEST_DIR:-$HOME/stadtrat-wordpress-test}"
DEST="${STP_PROD_DIR:-$HOME/stadtrat-wordpress-production}"
PORT="${STP_PROD_PORT:-8780}"
PROJECT=stadtrat-wp-prod
URL=https://lukas.kueffners.de
fail() { printf 'Fehler: %s\n' "$*" >&2; exit 1; }
trap 'echo "Vorbereitung gestoppt. Der LAN-Test wird nicht gestoppt oder überschrieben. Produktionsverzeichnis ggf. prüfen; kein automatisches Löschen." >&2' ERR
for cmd in docker python3 openssl curl; do command -v "$cmd" >/dev/null || fail "Programm fehlt: $cmd"; done
if docker info >/dev/null 2>&1; then DOCKER=(docker); elif sudo docker info >/dev/null 2>&1; then DOCKER=(sudo docker); else fail "Docker nicht erreichbar."; fi
[[ -d "$TEST" && ! -L "$TEST" && -f "$TEST/.stadtrat-lan-test" && -f "$TEST/compose.yaml" && -f "$TEST/.env" ]] || fail "LAN-Teststack nicht gefunden."
[[ ! -e "$DEST" && ! -L "$DEST" ]] || fail "Produktionsverzeichnis existiert bereits; es wird nicht überschrieben."
[[ "$PORT" =~ ^[0-9]{4,5}$ ]] && (( 10#$PORT >= 1024 && 10#$PORT <= 65535 )) || fail "Ungültiger Port."
PORT=$((10#$PORT))
[[ -z "$("${DOCKER[@]}" ps -aq --filter "label=com.docker.compose.project=$PROJECT")" ]] || fail "Produktionsprojekt existiert bereits."
[[ -z "$("${DOCKER[@]}" volume ls -q --filter "label=com.docker.compose.project=$PROJECT")" ]] || fail "Produktionsvolumes existieren bereits."
[[ -z "$("${DOCKER[@]}" network ls -q --filter "label=com.docker.compose.project=$PROJECT")" ]] || fail "Produktionsnetz existiert bereits."
testc() { "${DOCKER[@]}" compose --project-name stadtrat-wp-test --project-directory "$TEST" --env-file "$TEST/.env" -f "$TEST/compose.yaml" "$@"; }
prodc() { "${DOCKER[@]}" compose --project-name "$PROJECT" --project-directory "$DEST" --env-file "$DEST/.env" -f "$DEST/compose.yaml" "$@"; }
testwp() { testc run --rm --no-deps -T cli --skip-plugins --skip-themes "$@"; }
wp() { prodc run --rm --no-deps -T cli "$@"; }
for name in db wordpress; do
    id="$(testc ps -q "$name")"; [[ -n "$id" ]] || fail "LAN-Dienst $name läuft nicht."
    [[ "$("${DOCKER[@]}" inspect -f '{{index .Config.Labels "com.docker.compose.project.working_dir"}}' "$id")" == "$(realpath "$TEST")" ]] || fail "Testprojekt gehört nicht zum gewählten Verzeichnis."
done
OLD="$(testwp option get home)"
[[ "$OLD" =~ ^http://(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.)[0-9.]+:[0-9]+/?$ ]] || fail "Quelladresse ist nicht der erwartete LAN-Test."
testwp core is-installed
ACTIVE="$(testwp option get active_plugins --format=json)"
THEME="$(testwp option get template)"
CHILD="$(testwp option get stylesheet)"
for theme in "$THEME" "$CHILD"; do [[ "$theme" =~ ^[a-zA-Z0-9_-]+$ ]] || fail "Theme-Verzeichnis unklar."; done
ACTIVE="$ACTIVE" python3 - <<'PY'
import os,json
paths=json.loads(os.environ['ACTIVE'])
assert isinstance(paths,list)
assert any(x.startswith('stadtrat-transparenz/') for x in paths), 'Mandatsplugin nicht aktiv'
assert all(x.startswith(('stadtrat-transparenz/','ag-budget-transparency/')) for x in paths), 'Weitere aktive Plugins vor Übernahme manuell prüfen'
PY
# Require explicit review of the real companion plugin if active. For CI without
# the companion, the standard standalone portal is allowed.
BUDGET="$(ACTIVE="$ACTIVE" python3 -c 'import json,os; print(int(any(x.startswith("ag-budget-transparency/") for x in json.loads(os.environ["ACTIVE"]))))')"
SOURCE_BUDGET_AVAILABLE=0
if [[ "$BUDGET" == 1 ]]; then
    SOURCE_BUDGET_AVAILABLE="$(testc run --rm --no-deps -T cli eval 'echo function_exists("stp_ag_budget_summary") && stp_ag_budget_summary()!==null ? "1" : "0";')"
fi
PORT="$PORT" python3 - <<'PY'
import socket,os
with socket.socket() as s:
    s.bind(('127.0.0.1',int(os.environ['PORT'])))
PY
echo "Kopie: $OLD → $URL | nur 127.0.0.1:$PORT, Vorschau passwortgeschützt"
echo "Der LAN-Test, andere Dienste, IONOS, DNS und Router werden nicht verändert."
if [[ "${STP_PROD_YES:-0}" != 1 ]]; then
    read -r -p "Separate Produktionskopie erzeugen? [j/N] " answer
    [[ "$answer" =~ ^[jJyY]$ ]] || exit 0
fi
mkdir -m 700 "$DEST"
touch "$DEST/.stadtrat-production-preparing"
mkdir -m 700 "$DEST/backups"
cp "$HERE/compose.yaml" "$HERE/apache.conf" "$DEST/"
cp "$HERE/nginx.preview.conf" "$DEST/nginx.conf"
cp "$HERE/backup.sh" "$DEST/backup.sh"
DEST="$DEST" PORT="$PORT" python3 - <<'PY'
from pathlib import Path
import secrets,os
p=Path(os.environ['DEST'])
(p/'.env').write_text('PROD_PORT='+os.environ['PORT']+'\nDB_PASSWORD='+secrets.token_hex(32)+'\nDB_ROOT_PASSWORD='+secrets.token_hex(32)+'\n')
(p/'.admin-password').write_text(secrets.token_urlsafe(32)+'\n')
(p/'.preview-password').write_text(secrets.token_urlsafe(32)+'\n')
PY
# apr1 is compatible with nginx; its password is random and temporary.
# Give only the nginx container hash access; parent private dir remains 0700.
printf 'vorschau:%s\n' "$(openssl passwd -apr1 -stdin < "$DEST/.preview-password")" > "$DEST/.preview.htpasswd"
chmod 644 "$DEST/.preview.htpasswd" "$DEST/nginx.conf" "$DEST/apache.conf"
chmod 600 "$DEST/.env" "$DEST/.admin-password" "$DEST/.preview-password"

# Keep a private SQL backup and copy only content directories, never wp-config,
# server secrets, test MU plugin, caches or other unknown plugins.
echo "Erstelle private Kopie von Datenbank und Inhalten …"
testc exec -T db sh -ec 'exec mariadb-dump --single-transaction --quick --skip-lock-tables -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' > "$DEST/backups/lan-source.sql"
[[ -s "$DEST/backups/lan-source.sql" ]] || fail "Datenbanksicherung leer."
paths=(uploads "themes/$THEME")
[[ "$CHILD" == "$THEME" ]] || paths+=("themes/$CHILD")
[[ "$BUDGET" == 0 ]] || paths+=(plugins/ag-budget-transparency)
testc exec -T wordpress tar -C /var/www/html/wp-content -cf - "${paths[@]}" | gzip > "$DEST/backups/lan-content.tar.gz"
gzip -t "$DEST/backups/lan-content.tar.gz"
# Refuse unsafe archive entries in uploads (no executable uploads or symlinks).
python3 - "$DEST/backups/lan-content.tar.gz" <<'PY'
import sys,tarfile,pathlib,re
with tarfile.open(sys.argv[1]) as a:
    for m in a:
        p=pathlib.PurePosixPath(m.name)
        if p.is_absolute() or '..' in p.parts or not (m.isfile() or m.isdir()):
            raise SystemExit('Unsicherer Archivpfad oder Link; Übernahme gestoppt.')
        if p.parts[0]=='uploads' and (re.search(r'\.(?:php\d?|phtml|phar|pht)(?:\.|$)',p.name,re.I) or p.name.lower() in {'.htaccess','.user.ini'}):
            raise SystemExit('Ausführbare Datei im Upload-Verzeichnis; manuell prüfen.')
PY
prodc config --quiet
prodc up -d db wordpress
ready=0
for i in {1..90}; do
    if prodc exec -T wordpress test -f /var/www/html/wp-config.php; then ready=1; break; fi
    sleep 2
done
[[ "$ready" == 1 ]] || fail "Produktions-WordPress nicht bereit."
prodc exec -T db sh -ec 'exec mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < "$DEST/backups/lan-source.sql"
gzip -dc "$DEST/backups/lan-content.tar.gz" | prodc exec -T wordpress tar -C /var/www/html/wp-content -xf -
tar -C "$(dirname "$SOURCE")" -cf - "$(basename "$SOURCE")" | prodc exec -T wordpress tar -C /var/www/html/wp-content/plugins -xf -
prodc exec -T wordpress sh -ec 'chown -R www-data:www-data /var/www/html/wp-content'
wp --skip-plugins --skip-themes core is-installed
echo "Migriere nur die Produktions-URLs …"
wp --skip-plugins --skip-themes search-replace "${OLD%/}" "$URL" --all-tables-with-prefix --skip-columns=guid --dry-run --report-changed-only
wp --skip-plugins --skip-themes search-replace "${OLD%/}" "$URL" --all-tables-with-prefix --skip-columns=guid --report-changed-only
wp --skip-plugins --skip-themes option update home "$URL"
wp --skip-plugins --skip-themes option update siteurl "$URL"
wp --skip-plugins --skip-themes option update blog_public 0
wp --skip-plugins --skip-themes option update users_can_register 0
wp --skip-plugins --skip-themes option update default_comment_status closed
wp --skip-plugins --skip-themes option update default_ping_status closed
wp --skip-plugins --skip-themes option update blogname 'Lukas Küffner – Stadtrat Nürnberg'
wp --skip-plugins --skip-themes option update blogdescription 'Informationen über meine Arbeit im Nürnberger Stadtrat'
wp --skip-plugins --skip-themes option update admin_email lukas.kueffner@stadt.nuernberg.de
# No copied passwords/application passwords are usable on production.
# Preserve authors but create a new dedicated admin. Avoid triggering emails.
ADMIN_PASS="$(cat "$DEST/.admin-password")"
prodc run --rm --no-deps -T -e STP_NEW_ADMIN_PASSWORD="$ADMIN_PASS" cli --skip-plugins --skip-themes eval '
foreach(get_users() as $u) {
    wp_set_password(wp_generate_password(48,true,true),$u->ID);
    WP_Session_Tokens::get_instance($u->ID)->destroy_all();
    WP_Application_Passwords::delete_all_application_passwords($u->ID);
}
$login="lukas-mandat";
$email="lukas.kueffner@stadt.nuernberg.de";
$owner=get_user_by("email",$email);
if($owner) {
    if(!in_array("administrator",$owner->roles,true)) WP_CLI::error("Die städtische Mail gehört einem Nicht-Admin; manuell prüfen.");
    $id=$owner->ID;
    wp_set_password(getenv("STP_NEW_ADMIN_PASSWORD"),$id);
    $login=$owner->user_login;
} else {
    if(username_exists($login)) WP_CLI::error("Dieser Adminname existiert bereits; bitte manuell prüfen.");
    // wp_insert_user does not send the new-account notification.
    $id=wp_insert_user(["user_login"=>$login,"user_pass"=>getenv("STP_NEW_ADMIN_PASSWORD"),"user_email"=>$email,"display_name"=>"Lukas Küffner","role"=>"administrator"]);
    if(is_wp_error($id)) WP_CLI::error($id->get_error_message());
}
$test=get_user_by("login","stadtrat-test");
if($test && (int)$test->ID!==(int)$id) {
    require_once ABSPATH."wp-admin/includes/user.php";
    wp_delete_user($test->ID,$id);
}
echo $login;
' > "$DEST/.admin-login"
unset ADMIN_PASS
wp --skip-plugins --skip-themes option delete stp_local_test_ready >/dev/null 2>&1 || true
# A private staging MU plugin is intentionally separate from the LAN-test
# plugin. Mail stays off until a production mail solution is agreed.
# Write the exact PHP using stdin rather than interpolation.
printf "%s\n" '<?php defined("ABSPATH") || exit; add_filter("pre_wp_mail","__return_true");' | prodc exec -T wordpress sh -ec 'mkdir -p /var/www/html/wp-content/mu-plugins; cat > /var/www/html/wp-content/mu-plugins/stp-prod-mail-hold.php; chown www-data:www-data /var/www/html/wp-content/mu-plugins/stp-prod-mail-hold.php'
wp --user="$(cat "$DEST/.admin-login")" eval '
$result=stp_prepare_launch_reports();
if(is_wp_error($result)) WP_CLI::error($result);
$result=stp_production_privacy_prepare();
if(is_wp_error($result)) WP_CLI::error($result);
'
if [[ "$BUDGET" == 1 ]]; then
    PROD_BUDGET_AVAILABLE="$(wp eval 'echo function_exists("stp_ag_budget_summary") && stp_ag_budget_summary()!==null ? "1" : "0";')"
    if [[ "$PROD_BUDGET_AVAILABLE" != 1 ]]; then
        echo "HINWEIS: Budget-Plugin kopiert, Finanzportal-Summe in Produktivkopie noch nicht überprüfbar." >&2
        echo "API-Konfiguration vor der Freigabe prüfen (keine Test-wp-config.php kopiert)." >&2
        touch "$DEST/.budget-review-required"
    elif [[ "$SOURCE_BUDGET_AVAILABLE" == 1 ]]; then
        echo "Vorhandene Budget-Anbindung in Produktivkopie funktional."
    fi
fi
wp rewrite flush --hard
[[ "$(wp option get home)" == "$URL" ]] || fail "Produktions-URL nicht korrekt."
[[ "$(testwp option get home)" == "$OLD" ]] || fail "Quelladresse hat sich geändert."
prodc up -d proxy
# Test actual Docker port bindings; stop only our proxy if unexpected.
if ! BINDINGS="$("${DOCKER[@]}" inspect -f '{{json .HostConfig.PortBindings}}' "$(prodc ps -q proxy)")" PORT="$PORT" python3 - <<'PY'
import json,os
b=json.loads(os.environ['BINDINGS'])
assert b == {'80/tcp':[{'HostIp':'127.0.0.1','HostPort':os.environ['PORT']}]}, b
PY
then prodc stop proxy; fail "Unerwartete Portbindung"; fi
for name in db wordpress; do
    if ! BINDINGS="$("${DOCKER[@]}" inspect -f '{{json .HostConfig.PortBindings}}' "$(prodc ps -q "$name")")" python3 -c 'import os,json; assert not any((json.loads(os.environ["BINDINGS"]) or {}).values())'; then
        prodc stop proxy; fail "Unerwartete Portbindung für $name."
    fi
done
for i in {1..15}; do
    code="$(curl -sS -o /dev/null -w '%{http_code}' "http://127.0.0.1:$PORT/" || true)"
    [[ "$code" == 401 ]] && break
    sleep 2
done
[[ "$code" == 401 ]] || fail "Vorschau nicht zuverlässig geschützt."
# Do not display passwords, private API settings or response bodies.
curl -fsS --user "vorschau:$(cat "$DEST/.preview-password")" "http://127.0.0.1:$PORT/" > "$DEST/.preview-check.html"
grep -q 'Lukas Küffner' "$DEST/.preview-check.html" || fail "Unerwartete Startseite."
rm "$DEST/.preview-check.html"
mv "$DEST/.stadtrat-production-preparing" "$DEST/.stadtrat-production-ready"
echo "Produktivkopie erstellt; nur Loopback, Passwortschutz, noindex. Kein Livegang."
echo "Verzeichnis: $DEST | Admin: $(cat "$DEST/.admin-login") (Passwort lokal in .admin-password)"
echo "Vorschau: vorschau (Passwort lokal in .preview-password). Keine Zugangsdaten im Chat posten."
echo "Testinstallation bleibt unter $OLD bestehen."
