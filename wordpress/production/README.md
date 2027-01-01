# Separate Produktivinstallation – lukas.kueffners.de

Die Testseite bleibt erreichbar (LAN, Port 8765). Der neue Stack läuft
unabhängig in `~/stadtrat-wordpress-production` mit eigenem Docker-Projekt
`stadtrat-wp-prod`, eigenen Volumes, Datenbank, Zugangsdaten und Netzwerk.
Er kann nicht versehentlich das Testprojekt aktualisieren. **Kein Livegang durch
dieses Skript.** Port 8780 ist nur auf dem Pi-Loopback gebunden und die Vorschau
hat Passwortschutz, noindex und deaktivierten Mailversand.

## 1. Auf dem Pi vorbereiten

```bash
cd ~/stadtrat-transparenz-test-src
git fetch origin
git switch wordpress-migration
git pull --ff-only origin wordpress-migration
bash wordpress/local-test/setup.sh
bash wordpress/production/prepare.sh
```

Falls Git wegen fremder Besitzrechte stoppt: den Eigentümer prüfen. Nur wenn
der Checkout tatsächlich vertrauenswürdig ist, einmalig
`git config --global --add safe.directory "$HOME/stadtrat-transparenz-test-src"`
ausführen und die Befehle wiederholen. Keine globale Wildcard verwenden.

Der letzte Befehl erzeugt eine einmalige Kopie des aktuellen LAN-Stands,
inklusive des aktiven AG-Budget-Plugins (falls vorhanden), Uploads,
aktivem Theme und WordPress-Optionen. Die bestehenden Konten werden nicht
mit benutzbaren Testpasswörtern weitergeführt; der Produktionsadmin erhält
ein neues Passwort. Unbekannte aktive Plugins, ausführbare Uploads,
ein bereits bestehendes Produktionsprojekt oder Ordner führen zum Abbruch.
Bei einer unterbrochenen Installation nicht blind löschen oder erneut
ausführen, sondern Ursache und die neue Installation prüfen.

Lokal gespeicherte Zugangsdaten ausschließlich auf dem Pi lesen:
`cat ~/stadtrat-wordpress-production/.admin-login`, `.admin-password` und
`.preview-password` (jeweils im Produktionsverzeichnis). Nicht per Chat versenden.
Die Vorschau nutzt den Benutzernamen `vorschau`.

Die Produktivseite ist auf die HTTPS-Zieladresse eingestellt; bis der Tunnel
und TLS stehen, ist ein normaler Browseraufruf auf der LAN-IP daher nicht
vorgesehen. Ein HTTP-Test auf dem Pi prüft den Basic-Auth-Schutz und die
Startseite. Die lokale Testseite bleibt der Ort für weitere Entwürfe und
Designprüfungen. Nach der Kopie werden Inhalte **nicht** automatisch zwischen
Test und Produktion synchronisiert.

Bei einer Datei `.budget-review-required` vor Freigabe prüfen, ob der
vorhandene Budgetanbieter in Produktion korrekt konfiguriert ist. Die
Test-wp-config.php wird bewusst nicht kopiert. Beträge und Detailseite
müssen mit der Buchhaltung übereinstimmen, einschließlich des Jahreswechsels.

## 2. Geschützte HTTPS-Vorschau einrichten (separater Schritt)

Zuerst den bestehenden IONOS-vServer, dessen Nginx- und SSH-Konfiguration,
Speicher, IPv4-Adresse und freie Ports prüfen. Keine vorhandene Site oder
deren Konfiguration überschreiben. Empfohlener Aufbau:

```text
STRATO DNS A → öffentliche IPv4 IONOS
HTTPS :443 → Nginx → 127.0.0.1:18780
     verschlüsselter SSH-Rückwärtstunnel (vom Pi initiiert)
     → Pi 127.0.0.1:8780 → Produktions-Nginx → WordPress
```

- Auf dem IONOS-Server einen dedizierten unprivilegierten SSH-Tunnelaccount
  mit eigenem Schlüssel einrichten. Für diesen Account serverseitig nur
  Remote-Forwarding zulassen, `GatewayPorts no`,
  `PermitListen 127.0.0.1:18780`, keine Agent-/X11-Weiterleitung und kein
  Terminal; keine Shell-Sessions (z. B. `MaxSessions 0`). Konfiguration
  anhand der installierten OpenSSH-Version prüfen: `sshd -t`; bestehende
  Admin-Sitzung offen lassen. Schlüssel und Host-Fingerprint getrennt
  verifizieren. `ssh-tunnel.service.example` enthält die Vorlage für den Pi,
  mit anzupassendem Pfad und vServer-IP. Kein Router-Portforwarding nötig.
- Testen, dass der IONOS-Forward nur auf 127.0.0.1:18780 lauscht und von
  außen nicht direkt erreichbar ist. Auf dem Pi darf 8780 nicht im LAN
  oder Internet erreichbar sein.
- Bei STRATO ausschließlich für `lukas.kueffners.de` den A-Record auf die
  öffentliche IPv4 des IONOS-Servers setzen. Keine Änderung der Hauptdomain
  oder von Mail/MX; keinen AAAA-Record zum Heimanschluss hinterlegen.
- `nginx.edge-preview.conf.example` enthält die Vorlage für einen
  **zusätzlichen** Nginx-vHost. Zunächst nur den HTTP-Server für ACME einsetzen,
  ein beschreibbares Webroot `/var/www/stadtrat-acme` anlegen und
  `nginx -t` ausführen. Nach DNS-Auflösung ein Zertifikat mit dem vorhandenen
  ACME-Client beziehen (bei Certbot z. B. `certbot certonly --webroot -w
  /var/www/stadtrat-acme -d lukas.kueffners.de`). Erst dann den HTTPS-Block
  hinzufügen, Konfiguration testen und Nginx neu laden. Zertifikatsverlängerung
  prüfen. Niemals Basic Auth über öffentliches HTTP anbieten.
- Die HTTPS-Zieladresse muss ohne Vorschaupasswort 401 liefern, auch beim
  Abruf von Beiträgen, Medien und RSS. Mit Vorschaupasswort müssen alle
  Seiten, Anmeldung, Editor, Budget und RSS funktionieren. Testinstallation
  unverändert erreichbar. Prüfen, dass ein Tunnelabbruch keinen anderen
  Dienst offenlegt. Kein öffentlicher Zugriff auf die Datenbank.

## 3. Vor Freigabe

- Siehe [Livegang](../LIVEGANG.md). Impressum und Datenschutz prüfen und
  veröffentlichen; alle tatsächlichen technischen Angaben und Logfristen
  bestätigen. Stellenangebot und drei Berichtsentwürfe separat redaktionell
  freigeben. Keine vertraulichen Kalender- oder Ratsdaten veröffentlichen.
- Amtliche Budgetzuordnung und getrennte Redaktion schriftlich klären,
  insbesondere zweckgebundene Hostingkosten und Mitarbeiteraufgaben.
- Updates, minimale Benutzerrechte, Zwei-Faktor-Anmeldung für Admins, Firewall
  bzw. Trennung von anderen privaten Diensten (auch aus dem Container), Schutz
  der Anmeldung und ein sicherer Umgang mit Geheimnissen sind vor öffentlichem
  Betrieb zu testen. Die Beispielkonfiguration speichert keine HTTP-Zugriffslogs;
  Fehlerlogs können personenbezogene Daten enthalten. Docker-Logrotation
  begrenzt die Größe, garantiert aber keine konkrete Aufbewahrungsfrist.
  Auch auf dem IONOS-Server tatsächliche Logkonfiguration und Löschfrist prüfen.
- Lokales Backup: `bash ~/stadtrat-wordpress-production/backup.sh`.
  Verschlüsselte externe Sicherung, automatischer Sicherungsplan, Rotation
  und Wiederherstellungstest sind noch einzurichten. Backups nicht im
  Webroot ablegen und nicht im Chat veröffentlichen.
- Nach Prüfung Bedarf für Mailversand (derzeit gesperrt) und geplante
  Hintergrundjobs klären. Der Cron-Dienst kann nach Freigabe der Jobs
  aktiviert werden: im Produktionsverzeichnis
  `sudo docker compose -p stadtrat-wp-prod --profile maintenance up -d cron`.
- Die öffentliche Freischaltung ist eine **eigene, bewusste Änderung**:
  Basic Auth und noindex-Header in beiden Nginx-Instanzen erst nach
  Freigabe entfernen, WordPress-Option blog_public auf 1 setzen, Sitemap,
  robots.txt, öffentliche Feeds und Vorschaukarten prüfen. Kein
  automatisches Live-Schalten oder Übernehmen der Testinhalte.
