# Stadtrat-Transparenz für WordPress

Die WordPress-Migration basiert auf `main` (Datenstand 18.12.2026), nicht auf offenen Pull Requests. Die statische GitHub-Pages-Seite bleibt unverändert. Zwei voneinander unabhängige Plugins, keine ACF-/Elementor-/Premium-Abhängigkeit, PHP ab 7.4, WordPress ab 6.4 (für Betrieb aktuelle unterstützte Versionen verwenden).

## Installation auf der Stadtratsseite

1. **Zuerst in einer Testinstallation** mit Backup installieren; niemals direkt auf einer produktiven Seite testen.
2. ZIP `stadtrat-transparenz.zip` unter Plugins → Installieren → Plugin hochladen aktivieren.
3. Im neuen Menü **Stadtrat → Übersicht** die Migration bestätigen und starten. Sie übernimmt das bisher öffentlich sichtbare Datenabbild (6 Anträge, 6 Gremien, öffentlicher Kalender, Budgetstand) und erstellt die Transparenzseite und ein Impressum als **Entwürfe**. Es werden keine bestehenden WordPress-Seiten überschrieben; die vorhandene Startseite bleibt aktiv. Bestehende GitHub-Einträge werden als veröffentlichte WP-Objekte angelegt, damit sie nach Aktivierung der neuen Homepage sichtbar sind.
4. Über **Startseite bearbeiten** Hero, Kontakt, Schwerpunkte, Bunte AG und Einleitung im Blockeditor anpassen. Das automatisch zugewiesene Seiten-Template nutzt die bisherige schwarz-orange Gestaltung und die vorhandenen Bilder. Alternativ in den Seiteneinstellungen das Standard-Template des aktiven Themes wählen.
5. Budget-Stammdaten überprüfen und aktualisieren. Die bisherige Datei enthält den Stand Oktober 2026; es wurden bewusst keine neuen Finanzzahlen hinzuerfunden. Einzelne Budget-Ausgaben werden separat erfasst; ihre Summe wird centgenau berechnet.
6. Impressum ergänzen und prüfen, Datenschutzerklärung an den tatsächlich eingesetzten WordPress-Hoster, Plugins und Cookies anpassen; die alte GitHub-Pages-Erklärung ist dafür nicht geeignet. Unter Einstellungen → Datenschutz die richtige veröffentlichte Datenschutzerklärung auswählen. Das eigene Layout verlinkt das importierte Impressum erst nach Veröffentlichung sowie die ausgewählte Datenschutzerklärung.
7. Transparenzseite nach Prüfung veröffentlichen und bei einer eigenen WordPress-Installation ggf. unter Einstellungen → Lesen als statische Startseite auswählen. Permalinks ggf. neu speichern. GitHub Pages erst nach erfolgreicher Abnahme umstellen; die frühere URL kann dann auf die neue Seite verweisen.

## Redaktion

| Aufgabe | WordPress-Menü |
|---|---|
| Anträge und Anfragen | Stadtrat → Anträge & Anfragen |
| Monatsbericht, Pressemitteilung, Rede, Rückblick | Stadtrat → Berichte & Aktuelles |
| Mitgliedschaften und nächste Sitzungen | Stadtrat → Ausschüsse |
| Einzelne Ausgaben (nur öffentliche Angaben) | Stadtrat → Budget-Ausgaben |
| Anspruch, ausgezahlte Beträge, Aufwandsentschädigung | Stadtrat → Budget-Stammdaten |
| Startseitentexte, Schwerpunkte, Profil | Seiten → Transparenzplattform Lukas Küffner |

Titel und längere Texte können im normalen Blockeditor geschrieben werden. Unter dem Editor befindet sich die Box für Datum, Gremium, Aktenzeichen, Status, Ergebnis, Quellen und Freigabe. Für Links pro Zeile `Bezeichnung | https://…` benutzen. Eine Ausgabe hat Titel (= Zweck), Datum und Betrag. Budget-Stammdaten werden von Redakteuren/Administratoren gepflegt; veröffentlichte Ausgaben werden summiert. Keine Rechnung mit persönlichen Daten, keine vertraulichen internen Inhalte in öffentliche Einträge hochladen.

**Rollen:** Mitarbeitende können als Mitarbeiter (Contributor) Entwürfe der eigenen Einträge vorbereiten. Redakteure können fremde Inhalte bearbeiten, öffentlich freigeben, Seiten und Budget pflegen. Admins installieren Plugins und führen den Erstimport aus. Standard-WordPress-Rechte gelten; keine zusätzlichen Admin-Konten nötig. Die Feldfreigabe ersetzt nicht den Veröffentlichungsstatus.

## Datenautomation

- Die vorhandenen GitHub-Actions auf `main` holen weiterhin den Nextcloud-Kalender (inklusive Maskierung privater/vertraulicher Termine) und das Ratsinformationssystem. WordPress fragt die daraus generierten öffentlichen JSON-Dateien **serverseitig** stündlich mit WP-Cron ab. Die Besucher kontaktieren keinen Kalender- oder GitHub-Server für die Daten.
- Unter Stadtrat → Übersicht befindet sich der manuelle Abgleich mit Status und Datenstand. Bei Fehlern bleibt der letzte gültige Kalender erhalten. Ein exakter Zeitplan benötigt einen realen Server-Cron für WP-Cron, insbesondere bei wenig besuchten Seiten.
- Neue RIS-Anträge erscheinen als **Entwürfe** zur Prüfung. Aktenzeichen und stabile Quellen-ID verhindern doppelte Importe. Bei bestehenden Anträgen werden nur RIS-ID und Beratungsdaten aktualisiert. Titel, Erklärung, redaktioneller Status, Ergebnis, Links und Freigabe bleiben unverändert. Manuell in Papierkorb gelegte importierte Anträge werden nicht neu angelegt. Der RIS-Abgleich bleibt auf die vorhandenen Scraper angewiesen.
- WordPress ist die führende Quelle der redaktionellen Inhalte. Kein Rückschreiben in JSON/GitHub; die alte Website enthält deshalb später nur noch den alten redaktionellen Stand. Bitte auch künftig auf GitHub die beiden Datenworkflows laufen lassen oder die Scraper in einem weiteren Schritt auf einen Server umziehen.
- Eine automatische Buchhaltungsschnittstelle (Actual Budget) ist noch nicht integriert; Ausgabenpflege funktioniert ohne externe Dienste.

## Vereinswebsite: piraten-und-humanisten.de

Auf der Stadtratsseite beim jeweiligen Antrag oder Bericht **Für piraten-und-humanisten.de freigeben** wählen + veröffentlichen. Standardmäßig ist die Freigabe nicht gesetzt, auch nicht bei der Migration. Entwürfe, private und passwortgeschützte Inhalte werden nie ausgegeben.

Auf der Vereinswebsite das zweite ZIP `stadtrat-synchronisation.zip` installieren. Unter Einstellungen → Stadtrat-Synchronisation die exakt im Stadtrat-Dashboard gezeigte URL eintragen (HTTPS). Danach einen Shortcode-Block an gewünschter Stelle verwenden:

- `[stadtrat_sync]`: alle Freigaben, neueste zuerst
- `[stadtrat_sync typ="antrag" limit="10"]`: nur Anträge
- `[stadtrat_sync typ="bericht" limit="6"]`: nur Berichte

Titel, Datum, Kurzfassung, Ergebnis und Link erscheinen im Theme der Vereinsseite. Es werden keine lokalen Beiträge oder Kopien angelegt. Aktualisierungen, zurückgenommene Freigaben und Löschungen werden beim nächsten Abruf (max. 5 Minuten Plugin-Cache; ggf. längere Seiten-/CDN-Caches müssen separat konfiguriert werden) übernommen. Bei nicht erreichbarer Schnittstelle nach Cache-Ablauf zeigt das Plugin keine alten Einträge. Keine Zugangsdaten notwendig: Die öffentliche REST-Schnittstelle `stadtrat/v1/freigaben` liefert nur ausdrücklich freigegebene veröffentlichte Inhalte. Die Quelle bleibt verbindlich. Für syndizierte komplette Blogartikel mit lokaler Archivierung wäre ein zusätzliches Import-Modul nötig.

## Einzelne Bereiche / bestehendes Theme

Shortcodes können auf jeder WordPress-Seite in einem Shortcode-Block stehen: `[stadtrat_antraege]`, `[stadtrat_termine]`, `[stadtrat_ueberblick]`, `[stadtrat_ausschuesse]`, `[stadtrat_budget]`, `[stadtrat_berichte]`, `[stadtrat_sprechstunde]`. Sie funktionieren ohne das eigene Layout. Der Überblick enthält Links zu den Abschnittsankern der importierten Startseite.

## Installation als ZIP / Tests

`bash wordpress/build.sh` (aus dem Repository) erzeugt beide installierbaren ZIPs unter `wordpress/dist/`. GitHub hält die Plugin-Quellen unter `wordpress/`; der Paketinhalt hat als oberste Ebene jeweils das Plugin-Verzeichnis.

`find wordpress -name '*.php' -print0 | xargs -0 -n1 php -l` prüft die Syntax. Im isolierten Test-WordPress Hauptplugin aktivieren und `wp eval-file /pfad/zum/repo/wordpress/tests/integration.php` ausführen. **Nur im Testsystem**: Das Skript legt und verändert Testeinträge. Manuelle Abnahmekriterien: Editor speichern, Freigabe an/abwählen, öffentliche Einzelansichten und mobile Startseite ansehen, Anträge filtern, manuell abgleichen und Synchronisation auf zweiter WordPress-Installation prüfen.

Bei Deaktivierung bleiben die WP-Inhalte erhalten. Uninstall löscht keine Nutzerdaten. Vor einer späteren endgültigen Ablösung der alten Website Datenbank/Medien sichern.
