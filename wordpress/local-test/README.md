# Lokaler WordPress-Test auf dem Raspberry Pi

Getrennter Teststack für die Transparenzplattform. 64-Bit-Raspberry-Pi-OS / ARM64, Docker und Docker Compose v2 vorausgesetzt. Auch auf einem 64-Bit-x86-Linux nutzbar. Es werden keine vorhandenen WordPress- oder Docker-Dienste, Datenbanken, DNS-Einträge, Router-Portweiterleitungen, Tunnel oder Reverse-Proxys geändert.

## Start

Im Terminal auf dem Pi ausführen:

```bash
git clone --branch wordpress-migration --single-branch https://github.com/vwt1812-glitch/stadtrat-transparenz.git ~/stadtrat-transparenz-test-src
cd ~/stadtrat-transparenz-test-src
bash wordpress/local-test/setup.sh
```

Der erste Lauf lädt offizielle Container-Images herunter. Das Skript erkennt die private IPv4-Adresse des aktiven Ethernet-/WLAN-Netzes, prüft den Port und bittet vor Installation um Bestätigung. Bei fehlender eindeutiger Adresse die tatsächliche, aktuell auf dem Pi eingerichtete private IPv4-Adresse angeben, bei Portkonflikt alternativ einen freien Port wählen:

```bash
LAN_IP=192.168.178.93 HOST_PORT=8766 bash wordpress/local-test/setup.sh
```

Die Adresse ist **nur ein Beispiel**, nicht die Überprüfung der aktuellen Pi-IP. Keine globale IPv6-Adresse oder öffentliche IP eingeben. Die IPv4 muss tatsächlich auf einem lokalen Ethernet-/WLAN-Interface konfiguriert sein.

Das Skript legt `~/stadtrat-wordpress-test` an. Es startet eine eigene MariaDB, WordPress, einen LAN-beschränkten Nginx-Proxy und nutzt WP-CLI als kurzlebigen Container. Es erstellt WordPress, aktiviert das Mandatsplugin, übernimmt die mitgelieferten öffentlichen Beispieldaten, veröffentlicht die lokale Test-Startseite und setzt sie als Homepage. Auf einer bereits vorhandenen Testinstallation werden WordPress-Daten und Administratorpasswort nicht zurückgesetzt. Der Plugin-Quellcode wird bei einem erneuten Skriptlauf aktualisiert.

Die URL (normalerweise `http://<LAN_IP>:8765`), der Admin-Benutzer `stadtrat-test` und der Pfad zur lokal gespeicherten zufälligen Passwortdatei werden ausgegeben. Die Passwortdatei nur im lokalen Terminal lesen, niemals in Chat oder Git kopieren.

## Testbetrieb

- Login: `http://<LAN_IP>:8765/wp-admin/`
- RSS: `http://<LAN_IP>:8765/feed/stadtratsarbeit/`
- Weitere Feeds: `/feed/antraege/`, `/feed/berichte/`
- Die TCP-Portbindung beschränkt sich auf die erkannte private IPv4-Adresse. Nginx erlaubt ausschließlich die IPv4-Quellen des erkannten Subnetzes (und Container-Loopback für den internen Test). MariaDB und WordPress selbst veröffentlichen keine Ports.
- **Kein** öffentlicher DNS-Eintrag, keine globale IPv6-Portbindung, keine Router-Portweiterleitung, kein öffentlicher Proxy und keine UPnP-Freigabe anlegen. Der Test läuft als bewusst lokaler HTTP-Dienst ohne TLS. Keine echten Zugangsdaten oder vertraulichen Daten hinterlegen und nicht in einem fremden/unvertrauenswürdigen Netzwerk nutzen.
- In der Testinstallation ist Suchmaschinenindexierung deaktiviert, WordPress-Mailversand gesperrt und der automatische WP-Cron deaktiviert. RIS- und Kalenderabgleich kann bewusst manuell im Mandats-Dashboard gestartet werden. WordPress- und Plugin-Datei-Updates werden nicht automatisch durchgeführt.
- Das eigene Compose-Projekt hat isolierte Volumes und Netzwerke. Container sind absichtlich nicht auf automatischen Neustart eingestellt; das ist ein Testsystem, kein Produktionsdienst. Die Images benötigen Speicherplatz; auf einem Pi mit mehreren Diensten ist insbesondere bei der Ersteinrichtung RAM- und Speicherbelegung im Auge zu behalten.

## Stoppen und erneut starten

```bash
cd ~/stadtrat-wordpress-test
sudo docker compose -p stadtrat-wp-test down
```

Die Daten bleiben in den benannten Volumes erhalten. Ohne erforderliches sudo kann `sudo` weggelassen werden. Anschließend wieder starten:

```bash
cd ~/stadtrat-transparenz-test-src
bash wordpress/local-test/setup.sh
```

Bei einer späteren Änderung der lokalen IP (DHCP) bleibt das Setup stehen, statt auf eine andere Netzadresse auszuweichen. Sinnvoll ist eine DHCP-Reservierung im Router. Die vorhandenen Daten nicht durch eine zweite Installation überschreiben. Falls keine weitere Nutzung gewünscht wird, können **bewusst** auch die isolierten Testvolumes durch `down -v` gelöscht werden; das entfernt die lokale WordPress-Datenbank und Mediendaten endgültig.

## Überprüfung

Das Skript testet den RSS-Abruf intern durch den eigenen Proxy. Auf dem eigenen Handy/Laptop im selben Heimnetz die ausgegebene Startseiten- und RSS-URL aufrufen. Aufruf aus einem anderen VPN/Subnetz ist absichtlich nicht freigegeben. Keine öffentliche Adresse verwenden.

## Aktualisierung auf Version 1.4

Im ursprünglichen Git-Checkout auf dem Pi ausführen:

```bash
cd ~/stadtrat-transparenz-test-src
git pull --ff-only
bash wordpress/local-test/setup.sh
```

Mit `j` bestätigen. Das Skript richtet einmalig die sechs Portalseiten ein, verschiebt die Startseitenrolle auf die neue Seite und bewahrt die bisherige, vollständige Startseite als Entwurf. Das gilt auch für vorhandene redaktionelle Texte. Anträge, Berichte, Kalender, Budget, Zugangsdaten, Datenbank, LAN-IP und Port werden beibehalten. Bei weiteren Updates bleiben die neuen Seiten unverändert. Version 1.4.0 wird im Terminal angezeigt. Die Seite weiterhin unter der bisherigen LAN-Adresse öffnen. Bei einem stark individuell umgebauten ursprünglichen Startseiten-Layout kann die automatische Aufteilung mit einem Hinweis abbrechen; die bisherige Seite bleibt erhalten.


### Rechtstexte und Freigabeprüfung (ab 1.8.2)

Im LAN sind die Entwürfe **Impressum**, **Datenschutz** und **Stellen** über
den Footer erreichbar. Sie bleiben Entwürfe; im Blockeditor und in
**Stadtrat → Übersicht** sind die internen Freigabeprüfungen sichtbar.
Die Anzahl der markierten Prüfpunkte ist kein automatischer Rechtsnachweis.
Für die Stellenausschreibung muss insbesondere der Bewerbungsweg bestätigt
werden. In der Testvorschau sollen keine Bewerbungen eingehen.

Nach dem Update lassen sich Seitenstatus und offene Prüfpunkte auslesen:
```bash
cd ~/stadtrat-wordpress-test
sudo docker compose -p stadtrat-wp-test run --rm --no-deps -T cli eval 'foreach(stp_launch_page_map() as $key=>$id) echo $key." | ".get_post_status($id)." | ".substr_count(get_post_field("post_content",$id),"VOR LIVEGANG:")." Prüfpunkte\n";'
```

## Design C3.1 / WordPress 2.0 – vorhandenen LAN-Test aktualisieren

Auf dem Pi im bestehenden Quellcode-Verzeichnis den separaten Branch
`wordpress-2.0-local` auschecken, dann:

```bash
bash wordpress/local-test/upgrade-200.sh
```

Das Skript prüft den bestehenden lokalen Compose-Stack, sichert Datenbank und
Plugin im privaten Testverzeichnis, prüft die PHP-Syntax, aktiviert das Layout
und vergleicht bestehende Inhalte, Kalender- und Budget-Stammdaten. Keine
Neuinstallation, kein neuer Import, keine DNS- oder Produktivänderungen.
Nur vier neue Dossiers und deren Zuordnungen werden einmalig angelegt. Der
bisherige Buchhaltungsprovider bleibt aktiviert und verwendet seine eigene API.
Die Dossiers erscheinen nicht im bisherigen RSS-Feed. Im Menü **Stadtrat →
Dossiers** Titel, Auszug, Text, Beitragsbild, Sachstand und Hervorhebung pflegen.
Bei Anträgen und Berichten die zugehörigen Dossiers über die Seitenleiste
auswählen. Unter **Stadtrat → Bunte AG** Zusammensetzung bearbeiten; unter
**Budget-Stammdaten** die Angaben zum Nachteilsausgleich.

Nur das Design zurückschalten (Dossiers und übrige Daten bleiben gespeichert):

```bash
cd ~/stadtrat-wordpress-test
sudo docker compose -p stadtrat-wp-test run --rm --no-deps -T cli option delete stp_design_200_enabled
```

Danach kann das 1.9-Layout wieder angesehen werden. Das Design kann mit
`option update stp_design_200_enabled 1` wieder aktiviert werden.
