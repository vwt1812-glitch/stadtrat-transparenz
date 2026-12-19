# Stadtrat-Transparenz für WordPress

Die WordPress-Migration basiert auf `main` (Datenstand 18.12.2026), nicht auf offenen Pull Requests. Die statische GitHub-Pages-Seite bleibt unverändert. Ein Mandatsplugin (Version 1.7.9) mit öffentlichen RSS-Feeds, keine ACF-/Elementor-/Premium-Abhängigkeit, PHP ab 7.4, WordPress ab 6.4 (für Betrieb aktuelle unterstützte Versionen verwenden).

## Installation auf der Stadtratsseite

1. **Zuerst in einer Testinstallation** mit Backup installieren; niemals direkt auf einer produktiven Seite testen.
2. ZIP `stadtrat-transparenz.zip` unter Plugins → Installieren → Plugin hochladen aktivieren.
3. Im neuen Menü **Stadtrat → Übersicht** die Migration bestätigen und starten. Sie übernimmt das bisher öffentlich sichtbare Datenabbild (6 Anträge, 6 Gremien, öffentlicher Kalender, Budgetstand) und erstellt die Transparenzseite und ein Impressum als **Entwürfe**. Es werden keine bestehenden WordPress-Seiten überschrieben; die vorhandene Startseite bleibt aktiv. Bestehende GitHub-Einträge werden als veröffentlichte WP-Objekte angelegt, damit sie nach Aktivierung der neuen Homepage sichtbar sind.
4. Unter **Stadtrat → Übersicht → Mehrseitiges Portal einrichten** aus der importierten Seite sechs eigenständig im Blockeditor bearbeitbare Seiten erstellen. Prüfen und über die separate Schaltfläche veröffentlichen. Das Portal nutzt ein schwarz-oranges Kopf-/Startseitenlayout und ruhige, helle Lesebereiche; Einzelansichten und Rechtsseiten erhalten dasselbe Design. Ein anderes WordPress-Theme kann weiterhin pro Seite ausgewählt werden.
5. Budget-Stammdaten überprüfen und aktualisieren. Der Monatsanspruch ist mit Stand Dezember 2026 auf 1.000 € aktualisiert. Der ältere Stand der Auszahlungen (Oktober 2026) bleibt bis zur redaktionellen Aktualisierung ausdrücklich getrennt; es wurden bewusst keine neuen Auszahlungszahlen hinzuerfunden. Einzelne Budget-Ausgaben werden separat erfasst; ihre Summe wird centgenau berechnet.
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

Titel und längere Texte können im normalen Blockeditor geschrieben werden. Unter dem Editor befindet sich die Box für Datum, Gremium, Aktenzeichen, Status, Ergebnis und Quellen. Für Links pro Zeile `Bezeichnung | https://…` benutzen. Eine Ausgabe hat Titel (= Zweck), Datum und Betrag. Budget-Stammdaten werden von Redakteuren/Administratoren gepflegt; veröffentlichte Ausgaben werden summiert. Keine Rechnung mit persönlichen Daten, keine vertraulichen internen Inhalte in öffentliche Einträge hochladen.

**Rollen auf der Mandatswebsite:** Mitarbeitende können als Mitarbeiter (Contributor) Entwürfe der eigenen Einträge vorbereiten. Redakteure können Mandatsinhalte anderer bearbeiten und auf der Mandatswebsite veröffentlichen sowie Seiten und Mandatsbudget pflegen. Admins installieren Plugins und führen den Erstimport aus. Es gibt keine Freigabefunktion für die Vereinswebsite. Mandatsmitarbeitende erhalten in dieser Funktion keine Benutzerkonten bzw. Rechte auf der Vereinswebsite.

## Datenautomation

- Die vorhandenen GitHub-Actions auf `main` holen weiterhin den Nextcloud-Kalender (inklusive Maskierung privater/vertraulicher Termine) und das Ratsinformationssystem. WordPress fragt die daraus generierten öffentlichen JSON-Dateien **serverseitig** stündlich mit WP-Cron ab. Die Besucher kontaktieren keinen Kalender- oder GitHub-Server für die Daten.
- Unter Stadtrat → Übersicht befindet sich der manuelle Abgleich mit Status und Datenstand. Bei Fehlern bleibt der letzte gültige Kalender erhalten. Ein exakter Zeitplan benötigt einen realen Server-Cron für WP-Cron, insbesondere bei wenig besuchten Seiten.
- Neue RIS-Anträge erscheinen als **Entwürfe** zur Prüfung. Aktenzeichen und stabile Quellen-ID verhindern doppelte Importe. Bei bestehenden Anträgen werden nur RIS-ID und Beratungsdaten aktualisiert. Titel, Erklärung, redaktioneller Status, Ergebnis und Links bleiben unverändert. Manuell in Papierkorb gelegte importierte Anträge werden nicht neu angelegt. Der RIS-Abgleich bleibt auf die vorhandenen Scraper angewiesen.
- WordPress ist die führende Quelle der redaktionellen Inhalte. Kein Rückschreiben in JSON/GitHub; die alte Website enthält deshalb später nur noch den alten redaktionellen Stand. Bitte auch künftig auf GitHub die beiden Datenworkflows laufen lassen oder die Scraper in einem weiteren Schritt auf einen Server umziehen.
- Ist das bestehende WordPress-Plugin `ag-budget-transparency` aktiviert, übernimmt der Startseitenüberblick dieselbe Ausgabensumme wie die Transparenzseite. Manuelle Einzelbuchungen bleiben unabhängig davon möglich.

## Organisatorische Trennung: Mandat und Verein

- Zwei getrennte WordPress-Installationen sowie getrennte Benutzerkonten, Verantwortlichkeiten und Abrechnung. Auf der Mandatsinstallation das Hauptplugin installieren; auf der Vereinswebsite ist **kein zusätzliches Synchronisationsplugin erforderlich**.
- Mandatsmitarbeitende erfassen und veröffentlichen ausschließlich Mandatsinhalte. **Keine Auswahl, Freigabe, Bearbeitung oder Veröffentlichung für die Vereinswebsite** im Mandats-Backend. Es gibt keine Verbindung vom Mandats-Backend zur Vereinswebsite.
- Die RSS-Feeds sind allgemein öffentliche Informationsangebote für Bürgerinnen und Bürger, Medien, Vereine und andere Interessierte. Keine Entwürfe, privaten oder passwortgeschützten Inhalte, keine eigenen Kalender-, Budget-Ausgaben-, Budget-Stammdaten- oder internen Verwaltungsobjekte. Wie bei der öffentlichen Website selbst sollte auch in redaktionellen Beiträgen nichts Vertrauliches veröffentlicht werden. Der Abruf erfordert keine Anmeldung, keine Zugangsdaten und ist nicht für einen bestimmten Empfänger bestimmt.
- Einrichtung, Pflege und Ausgaben der Vereinswebsite werden organisatorisch und abrechnungstechnisch separat erledigt. Das Plugin führt keine gemeinsame Buchhaltung und ist kein Ersatz für die Prüfung der kommunalen Förder- und Haushaltsregeln.

## Öffentliche RSS-Feeds

Im Mandats-Dashboard unter **Stadtrat → Übersicht** zeigt das Plugin die tatsächlichen RSS-Adressen an (abhängig von der WordPress-Permalinkstruktur):

| Feed | Übliche Adresse | Mit einfachen Permalinks |
|---|---|---|
| Anträge und Anfragen | `/feed/antraege/` | `/?feed=antraege` |
| Berichte und Aktuelles | `/feed/berichte/` | `/?feed=berichte` |
| Stadtratsarbeit (beides) | `/feed/stadtratsarbeit/` | `/?feed=stadtratsarbeit` |

Jeder RSS-2.0-Feed enthält bis zu 50 aktuelle, veröffentlichte Einträge mit Titel, Kurzfassung (bei Anträgen auch Status und Ergebnis), Datum, stabiler GUID und Link zum Original. Die Feeds werden bei jedem Abruf aus den aktuellen öffentlichen WordPress-Inhalten erzeugt. Abonnenten können Daten zwischenspeichern; nachträgliche Änderungen/Entfernungen können verzögert sichtbar sein. Feeds sind kein Vollarchiv. Die allgemeine schreibgeschützte JSON-Schnittstelle `stadtrat/v1/inhalte` bleibt für andere neutrale Anwendungen verfügbar.

### Einbindung auf piraten-und-humanisten.de – durch die Vereinsredaktion

1. Im Blockeditor der Vereinswebsite den Standardblock **RSS** einfügen.
2. Die gewünschte öffentliche RSS-Adresse inklusive HTTPS-Domain der Mandatswebsite eintragen (die tatsächliche URL aus dem Dashboard verwenden).
3. Listen- oder Rasterdarstellung, Anzahl, Datum und ggf. Kurzfassung einstellen. Beiträge verlinken auf das Original.

Der RSS-Block zeigt die aktuellsten Einträge des gewählten Feeds automatisch. Es gibt keine einzelne Freigabe oder Auswahl pro Beitrag durch die Mandatsredaktion und keinen Import als lokale Vereinsbeiträge. Wer nur bestimmte Arten von Veröffentlichungen anzeigen möchte, wählt den entsprechenden Feed. Wenn der Verein einzelne Beiträge gezielt auswählen möchte, muss das ausschließlich vereinsseitig erfolgen (z. B. als redaktionelle Verlinkung); der Standard-RSS-Block hat keine Einzelfreigabe. Die Aktualisierungsfrequenz hängt vom Feed- und Seiten-Cache der Vereinswebsite ab.

**Update von Version 1.1:** Das frühere Empfängerplugin wird nicht mehr benötigt und nicht mehr gebaut. Sofern es bereits installiert wurde, auf der Vereinswebsite deaktivieren und den alten Shortcode durch einen RSS-Block ersetzen. Der frühere Code bleibt im Git-Verlauf erhalten. Das Mandatsplugin in Version 1.2 behält die bisherigen Mandatsinhalte und die neutrale JSON-Schnittstelle. Nach Plugin-Update einmal als Administrator das Dashboard aufrufen; falls die schönen Feed-URLs nicht funktionieren, Einstellungen → Permalinks einmal speichern oder die URL mit `?feed=…` verwenden.

## Einzelne Bereiche / bestehendes Theme

Shortcodes können auf jeder WordPress-Seite in einem Shortcode-Block stehen: `[stadtrat_antraege]`, `[stadtrat_termine]`, `[stadtrat_ueberblick]`, `[stadtrat_ausschuesse]`, `[stadtrat_budget]`, `[stadtrat_berichte]`, `[stadtrat_sprechstunde]`. Sie funktionieren ohne das eigene Layout. Der Überblick enthält Links zu den Abschnittsankern der importierten Startseite.

## Installation als ZIP / Tests

`bash wordpress/build.sh` (aus dem Repository) erzeugt das installierbare ZIP unter `wordpress/dist/`. GitHub hält die Plugin-Quellen unter `wordpress/`; der Paketinhalt hat als oberste Ebene das Plugin-Verzeichnis.

`find wordpress -name '*.php' -print0 | xargs -0 -n1 php -l` prüft die Syntax. Ausschließlich im isolierten Test-WordPress das Mandatsplugin aktivieren und `wp eval-file /pfad/zum/repo/wordpress/tests/integration.php` ausführen. **Nur im Testsystem**: Das Skript legt und verändert Testeinträge. Manuelle Abnahmekriterien: Editor speichern, getrennte Benutzerrechte prüfen, alle drei RSS-Feeds aufrufen und öffentliche Einzelansichten und mobile Startseite ansehen, Anträge filtern, manuell abgleichen und Anzeige im Standard-RSS-Block auf zweiter WordPress-Installation prüfen.

Bei Deaktivierung bleiben die WP-Inhalte erhalten. Uninstall löscht keine Nutzerdaten. Vor einer späteren endgültigen Ablösung der alten Website Datenbank/Medien sichern.

## Testinstallation im lokalen Netzwerk (Raspberry Pi)

Für einen separaten, lokalen Docker-Teststack existiert `wordpress/local-test/setup.sh`. Das Skript installiert die WordPress-Testinstanz mit eigenen Volumes, Datenbank, zufälligem Admin-Passwort und LAN-beschränktem Proxy, lädt das Mandatsplugin und setzt die importierte Startseite in der Testumgebung aktiv. Keine Anbindung an Hoster, öffentliche Domains, globale IPv6 oder die Vereinswebsite. Siehe [LAN-Testanleitung](local-test/README.md).

### Design-Update 1.3

Beim Update des Plugins bleiben bestehende Blockinhalte, Texte, Medien, Anträge, Budgetdaten, Einstellungen und RSS-Feeds erhalten. Ausschließlich das Frontend wird neu gestaltet. Das größere Porträt wird bei Neuimport als höher aufgelöstes Bild eingebunden; für bereits importierte Seiten kann die Auflösung in WordPress unter *Startseite bearbeiten → Bild → Auflösung* bei Bedarf auf Groß geändert werden. Die Inhalte der Startseite bleiben jederzeit per Blockeditor änderbar.

### Mehrseitiges Portal (1.4)

- Startseite mit den drei neuesten öffentlichen Anträgen/Berichten, nächsten Terminen und Kennzahlen; keine vollständige Antragsliste mehr auf der Startseite.
- Eigenständige WordPress-Seiten für Anträge (kombinierbare Volltextsuche, Jahr, Status, zunächst 12 Treffer; ohne JavaScript vollständige Liste), Aktuelles, Termine, Transparenz (Budget und Ausschüsse) und Über mich (Schwerpunkte und Kontakt).
- Im normalen WordPress-Betrieb erfolgt die einmalige Aufteilung bewusst erst über **Stadtrat → Übersicht → Mehrseitiges Portal einrichten**. Seiten werden als Entwürfe angelegt. Erst **Portalseiten veröffentlichen** schaltet die bisherige Portal-Startseite um, wenn sie vorher bereits die Website-Startseite war. Andernfalls die gewünschte Startseite unter Einstellungen → Lesen auswählen. Die alte Seite bleibt vollständig erhalten; wenn sie als Startseite ersetzt wurde, wird sie als Entwurf zurückgelegt. Fremde Seiten, Anträge, Berichte, Budget, Kalender, RSS und sonstige Einstellungen bleiben unverändert. Bei einer grundlegend umgebauten Startseite ohne die bisherigen Abschnittsanker wird die Migration abgebrochen, statt Texte zu verlieren.
- Im lokalen Teststack erledigt die bestätigte Ausführung von `setup.sh` die Umstellung und veröffentlicht die Testseiten automatisch. Wiederholte Updates überschreiben die neuen Seiten nicht. Bereits vorhandene alte Anker (wie `/#antraege`) werden bei aktiviertem JavaScript auf die neue Seite weitergeleitet.
- Alle URLs werden aus den tatsächlichen WordPress-Seiten-IDs abgeleitet; bereits vorhandene gleichnamige Seiten werden nicht ersetzt. Feed-URLs bleiben gleich.

### Persönliche Mandatswebsite (1.5)

- Helle Startseite mit großem, über die Mediathek austauschbarem Originalporträt, großzügiger Typografie und direktem Einstieg in Stadtratsarbeit, Themen sowie Transparenz. Keine fremden Bilder und keine externen Fonts oder Bibliotheken.
- Vier zusätzliche native WordPress-Seiten: **Stadtratsarbeit, Themen, Presse, Kontakt**. Auf bestehenden Installationen im Dashboard **Stadtrat → Übersicht → Persönliche Mandatswebsite erweitern** zunächst Entwürfe anlegen, prüfen und veröffentlichen. Das lokale Pi-Testsetup übernimmt dies einmalig automatisch. Die sechs bestehenden Seiten, die Startseiten-ID, redaktionelle Texte und Daten bleiben erhalten.
- **Themen** und **Beitragsformate** sind eigene WordPress-Taxonomien im Blockeditor. Die sechs bekannten Anträge werden einmalig vorsichtig vorzugeordnet; bereits zugeordnete Themen bleiben bestehen. Neue Anträge und Berichte erhalten ihre Taxonomie von der Redaktion. Im Antragsarchiv lässt sich zusätzlich nach Thema filtern.
- Berichte können mehreren Formaten zugeordnet werden: Bericht, Monatsbericht, Rede, Pressemitteilung, Pressespiegel, Video. Auf der Stadtratsarbeitsseite erscheinen Monatsberichte, Reden/Videos und die tatsächlich angenommenen bzw. teilweise angenommenen Anträge automatisch. Pressemitteilungen und Pressespiegel werden automatisch auf der Presseseite gefiltert. Ein Video wird als normaler Bericht mit WordPress-Inhalt gepflegt. Keine automatisch erfundenen Erfolge oder Pressebeiträge.
- Kontaktdaten werden weiterhin einmal im Abschnitt Kontakt unter **Über mich** gepflegt, die eigene Kontaktseite zeigt denselben öffentlichen Block. Das Foto und der kurze Profiltext auf der Startseite erscheinen zusätzlich auf der Profilseite. Neue eigene Inhalte können im Blockeditor ergänzt werden.
- Die neutralen RSS-Feeds enthalten weiterhin ausschließlich öffentliche Anträge/Berichte. Keine Rechteverknüpfung oder automatische Veröffentlichungen auf der Vereinswebsite, keine Änderungen an der getrennten Budgetverwaltung.
- Auf dem Pi nach Korrektur der Dateibesitzrechte: `cd ~/stadtrat-transparenz-test-src && git pull --ff-only origin wordpress-migration && bash wordpress/local-test/setup.sh`. Das Skript soll Version 1.5.0 melden; bestehende Docker-Datenvolumes bleiben erhalten. Bei einem Fehler keine Neuinstallation oder Datenlöschung durchführen.

### Version 1.6 – Besucherführung und Jahresübersichten

- Kompaktere persönliche Startseite, besonders auf dem Smartphone: der Bereich „Aktuell aus dem Stadtrat“ folgt unmittelbar auf die Vorstellung. Die vorhandenen Blockinhalte bleiben unverändert.
- Unter **Stadtratsarbeit** gibt es eine serverseitige, ohne JavaScript nutzbare Suche über ausschließlich veröffentlichte Anträge und Berichte, inklusive Aktenzeichen, Gremium, Themen und Beitragsformaten. Direkter Einstieg über „Suche“ im Menü.
- Die Arbeitsbilanz lässt sich nach Einreichungs-/Veröffentlichungsjahr filtern. Status und Zahlen ergeben sich aus den erfassten öffentlichen Datensätzen; es handelt sich nicht um eine vollständige Erfolgsquote.
- Budget-Ausgaben können im Editor optional einer Kategorie zugeordnet werden. Die Transparenzseite stellt die erfassten Ausgaben nach Jahr und Kategorie dar; unveröffentlichte Buchungen bleiben ausgeschlossen. Monatsanspruch, persönliche Entschädigung und ausgezahltes Arbeitsbudget bleiben getrennt. Die Übersicht erfindet keine fehlenden Beträge.
- Themen ohne öffentliche Beiträge sind in der Themenübersicht weiterhin auswählbar, belegen aber keine leeren Abschnitte. Filter lassen sich mit einem Klick zurücksetzen.
- Alle bisher veröffentlichten WordPress-Seiten, Inhalte, Datenbank und RSS-Feeds bleiben bestehen. Auf dem lokalen Pi wie gewohnt mit `git pull --ff-only origin wordpress-migration` und `bash wordpress/local-test/setup.sh` aktualisieren (Version 1.6.0).

### Version 1.6.1 – Mandatsbudget

- Der monatliche Budgetanspruch steht Lukas Küffner als Stadtrat für PIRATEN & Humanisten e.V. zu, nicht dem Verein. Der bestätigte aktuelle Monatsbetrag von 1.000 € erscheint auf Start- und Transparenzseite.
- Ein einmaliges Bestandsupgrade korrigiert den importierten alten Anspruch von 1.050 € auf 1.000 €. Andere bereits gepflegte Beträge, Auszahlungen und Ausgaben bleiben erhalten. Nur die unveränderte alte Standarderläuterung zur Auszahlung wird vorsichtiger formuliert.
- Unter **Stadtrat → Budget-Stammdaten** sind der Stand des Monatsanspruchs und der Stand der Auszahlungsangaben getrennt editierbar. Der frühere Beginn des Budgetanspruchs wird nicht als Beginn des aktuellen Monatsbetrags ausgegeben; ein genaues Änderungsdatum ist nicht bekannt.

### Version 1.7 – Livegang vorbereiten

- Drei nativ im Blockeditor pflegbare Entwürfe (Impressum mit Büroanschrift der internen Ausschussgemeinschaft, individualisierte Datenschutzerklärung, Stellenausschreibung) unter **Stadtrat → Übersicht → Livegang**. Bei vorhandenem LAN-Teststack werden sie beim Update vorbereitet; sie werden nicht automatisch öffentlich.
- Die Datenschutzerklärung enthält bewusst Prüfhinweise für den noch offenen Produktionsbetrieb (STRATO-DNS, IONOS-vServer, Raspberry Pi, Logs und Mail). Solange diese Hinweise nicht durch geprüfte Angaben ersetzt sind, verhindert das Plugin die Veröffentlichung. Die Anzeige kann erst nach Veröffentlichung der Bewerbungsdatenschutzinformationen veröffentlicht werden.
- Städtische Mandats-Kontaktadresse anstelle des ursprünglichen Standardlinks zur Vereins-Mail. Bereits individuell geänderte Links und sonstige Inhalte bleiben erhalten.
- Keine öffentliche Bewerbungsdatensammlung im Plugin; veröffentlichte Stellenangebote erscheinen auf der Startseite und im Footer, jedoch nicht in den Mandats-RSS-Feeds. WordPress-Emoji-Fallback und automatische externe Embed-Block-Darstellung werden für das Portal deaktiviert.
- Recherche, organisatorische Klärungen und technische Checkliste: [Livegang](LIVEGANG.md). Der LAN-Teststack bleibt ausdrücklich lokal; die Subdomain wird noch nicht öffentlich geschaltet.

### Version 1.7.1 – Anschrift

- Die Anschrift der internen Ausschussgemeinschaft – Bunte AG erscheint direkt als postalische Anschrift von Lukas Küffner in Impressum und Datenschutzerklärung; kein gesonderter Rechnungsanschrift-Abschnitt. Bereits vorbereitete Entwürfe mit den exakt unveränderten bisherigen Anschriftenblöcken werden entsprechend korrigiert. Veröffentlichte oder dort individuell bearbeitete Texte werden nicht automatisch überschrieben.

### Version 1.7.2 – Mandatsbezeichnung

- In Impressum und Datenschutzerklärung steht „Stadtratsmitglied für PIRATEN & Humanisten e.V.“. Vorhandene Entwürfe mit den exakt unveränderten Kontaktblöcken aus Version 1.7.0 oder 1.7.1 werden aktualisiert.

### Version 1.7.3 – Lokale Stellenvorschau

- Der isolierte LAN-Teststack zeigt den Stellenentwurf auf der Startseite sowie im Footer. Die Vorschau ist ohne Anmeldung im Heimnetz erreichbar und als noch nicht veröffentlicht gekennzeichnet. Die Anzeige bleibt in WordPress ein Entwurf; Datenschutz- und Veröffentlichungsfreigaben für die öffentliche Website sind unverändert. Die Vorschau erfordert die separate LAN-MU-Plugin-Konfiguration, lokale WordPress-Umgebung, private IPv4 und deaktivierte Indexierung.

### Version 1.7.4 – Überarbeitete Stellenausschreibung

- Konkrete Social-Media-Aufgaben, verständliche Anforderungs- und Angebotslisten, vorhandene Produktionstechnik, flexible Arbeitszeiten und mobiles Arbeiten nach Absprache. Vereinbarte Vergütung und Umfang bleiben unverändert. Kein Vereins- oder Wahlkampfauftrag.
- Bereits vorbereitete Stellenentwürfe mit exakt unverändertem Original-Anzeigentext erhalten die neue Fassung; redaktionelle Zusätze bleiben erhalten. Individuell umgeschriebene oder veröffentlichte Seiten werden nicht automatisch überschrieben. Die LAN-Vorschau und Datenschutzfreigabe bleiben unverändert.

### Version 1.7.5 – Desktop-Kopfzeile und Porträt

- Auf Desktop erhält das unveränderte Vereinslogo mit weißer Wortmarke einen durchgehenden dunklen Kopfbereich. Die Navigation ist separat und hat mehr Platz. Mobil bleibt die bisherige Menüführung erhalten.
- Die Startseite zeigt das Porträt in einem kleineren, hochformatigen Ausschnitt statt einer stark vergrößerten Querformat-Kachel. Die Hauptüberschrift wird nicht automatisch getrennt.
- Das mitgelieferte Porträt (720 × 1080 Pixel) wird auch bei bestehenden WordPress-Blöcken in Originalauflösung ausgeliefert. Redaktionelle Inhalte und separat gewählte Bilder bleiben unverändert.

### Version 1.7.6 – Zweckgebundene Mandatsinformation

- Arbeitsbudget als zweckgebundene Mittel für Lukas Küffners Stadtratstätigkeit im Rahmen der internen Ausschussgemeinschaft beschrieben. Kein Vereinsname in der Standard-Budgetübersicht; Beträge, Auszahlungen und Belege unverändert.
- Eigenständige Identität ohne Vereinslogo im Kopf und Fuß; Vereinszugehörigkeit nur als sachliche Profil-/Impressumsinformation. Unveränderte Standardabsätze der aktiven Seiten werden bei Update aktualisiert; individuelle Bearbeitungen bleiben bestehen. Die bisherigen gemischten Social-Media-Standardlinks werden entfernt, bis getrennte Mandatskanäle feststehen.
- Kalender: bekannte kommunale Sitzungstypen, weitere Termine erst nach Einzelprüfung unter Stadtrat → Kalenderfreigabe (Administrator). Private und intern markierte Termine werden nicht freigegeben. Der Quellkalender wird nicht gelöscht.
- [LIVEGANG.md](LIVEGANG.md) enthält konkrete Empfehlungen und Quellen zur Finanzierung von Hosting und Mitarbeiterzeit sowie eine Vorlage für die schriftliche Klärung mit den Zentralen Diensten. Das Update stellt keine verbindliche Kostenzusage dar.

### Version 1.7.7 – Zugehörigkeit und persönliche Social-Media-Profile

- Das unveränderte Vereinslogo ist als kleines, nicht verlinktes Zeichen beim sachlichen Wahlvorschlag im persönlichen Profil auf Startseite und „Über mich“ sichtbar. Kein Logo in Kopf-/Fußzeile und Budgetübersicht.
- Die bisherigen Links zu Mastodon, X, Instagram und Bluesky erscheinen wieder bei den Kontaktangaben. Bei bereits installierter Version 1.7.6 wird nur der exakt unveränderte, verkürzte Standard-Kontaktblock im Profil aktualisiert; redaktionelle Änderungen bleiben erhalten.
- Verlinkung per normalem externem Link; die Zweckbindung von Mitarbeiterzeit und mandatsbezogenen Beiträgen auf ggf. gemischt genutzten persönlichen Kanälen bleibt zu beachten. Die konkrete Abrechnung mit den Zentralen Diensten abstimmen.

### Version 1.7.8 – Profil und Budget

- Name, Mandatsbezeichnung und das kleine Logo sind eine gemeinsam ausgerichtete Profilzeile. Auf schmalen Displays steht sie über Porträt und Kurzprofil; die Zugehörigkeit lautet „Stadtrat für PIRATEN & Humanisten e.V.“, mit Amtsbeginn in einer zweiten Zeile.
- Im öffentlichen Budgetabschnitt wird der Verein auch nicht mehr als Abgrenzung erwähnt. Der Monatsanspruch, die Auszahlungen und die Ausgaben bleiben unverändert.
- Einmalige Migration aktualisiert die bekannten alten Standardabsätze in aktiven Portal-Seiten, ohne benutzerdefinierte Inhalte, Beträge oder Ausgaben zu überschreiben. Im LAN-Setup läuft sie automatisch, bei regulärem Update beim nächsten Admin-Aufruf. Die Profilanzeige erkennt auch die bisherigen Standardabsätze vor der Migration.

### Version 1.7.10 – Persönlicher Mandatsanteil, Quellkalender und vorhandene Budget-API

- Persönlicher Anspruch von 1.000 Euro monatlich, klare Abgrenzung zum Verein. Bekannte alte Formulierungen werden auch in Bestandsseiten und in der Ausgabe des vorhandenen Budget-Plugins korrigiert.
- Das Vereinslogo entfällt; die Zugehörigkeit bleibt im Profil als Text sichtbar.
- Alle öffentlichen Termine aus dem Quellkalender erscheinen wieder. Private/vertrauliche Einträge bleiben ausgeblendet. Die Auswahl der mandatsbezogenen Termine erfolgt im Quellkalender.
- Das auf dem Pi bereits installierte Plugin `ag-budget-transparency` 1.0.1 ersetzt den Transparenz-Shortcode. Der Startseitenüberblick nutzt über den registrierten `ag_budget`-Shortcode dieselbe namespaced PHP-Funktion `fetch_budget(current_year())`. Das bestehende Plugin verwaltet die öffentliche AG-Finanzportal-API, Validierung und Cache; keine neue Konfiguration und kein separater Import. Es wird nur die geprüfte Jahressumme der Ausgaben angezeigt, nicht die Einzelbuchungen oder andere Konten. Bei einem Fehler wird kein Nullbetrag erfunden.
- Ohne `ag-budget-transparency` bleibt die integrierte Budget-Darstellung mit redaktionell veröffentlichten Einzelbuchungen verfügbar.
- Der in 1.7.9 vorbereitete separate Jahresreporter-Import wurde entfernt. Keine bestehenden WordPress-Daten oder API-Einstellungen werden gelöscht. Die separat installierte Budget-Erweiterung wird durch das LAN-Setup nicht ersetzt.


## Version 1.8.0 – Vorbereitung des Livegangs

Separate [Produktionsinstallation](production/README.md) mit eigenem Docker-Projekt, importierter LAN-Kopie, Vorschaupasswort und neuen Zugangsdaten; kein automatischer Livegang. Meta-Daten, Social-Media-Vorschaubild, Favicon und drei redaktionelle Berichtsentwürfe ergänzen das Portal.

## Version 1.8.1 – Rechtstexte in lokaler Vorschau

Impressum und Datenschutz werden für Pi, STRATO-DNS und IONOS-Reverse-Proxy konkretisiert. Der LAN-Footer verlinkt gekennzeichnete Vorschauen; die Seiten bleiben Entwürfe. Prüfhinweise bleiben im Editor, Veröffentlichungsschutz bleibt aktiv. Produktionsseite weiterhin separat freigeben.


## Version 1.8.2 – Rechtstexte und Freigabeprüfung

Die bestätigte Serverregion Deutschland und Vertragsinhaberschaft sind in der
Datenschutzvorlage berücksichtigt. Die persönliche Mandatswebsite, die
organschaftliche Stadtratsarbeit und das eigene Bewerbungsverfahren werden
unterschieden. Impressum und Stellenanzeige haben ebenfalls interne
Freigabehinweise; insbesondere ist die städtische Mailadresse für Bewerbungen
noch ausdrücklich zu klären. Der WordPress-Bereich **Stadtrat → Übersicht**
zeigt die markierten offenen Prüfpunkte je Entwurf. Die drei LAN-Vorschauen
bleiben ohne Veröffentlichung erreichbar. Bereits veröffentlichte Seiten
werden nicht automatisch geändert. Keine DNS- oder Produktivänderung durch
dieses Update.

Die Browser-Tests überprüfen auf der isolierten Testinstallation auch
Drittanbieter-HTTP-Requests, Cookies und lokalen Browserspeicher bei den
anonym aufgerufenen Seiten. Diese Prüfungen ersetzen nicht den abschließenden
Check der konkreten Produktivinstallation einschließlich Drittplugins.

## Version 1.9.0 – Persönliche, redaktionelle Mandatswebsite

- Die bestehende Standardüberschrift der Startseite wird bei der Ausgabe zum
  persönlichen Titel „Lukas Küffner“. Individuelle Überschriften, Texte und die
  Bildauswahl im Gutenberg-Editor bleiben erhalten. Die Zugehörigkeit steht
  sachlich im Profil, ohne Vereinslogo.
- Die Startseite zeigt die drei aktuellsten öffentlichen Berichte und Anträge
  (Datum und tatsächlicher Status), mit einem größeren Leitbeitrag und
  Beitragsbildern, sofern diese in WordPress gesetzt wurden. Ohne Bild bleibt
  der Beitrag typografisch gestaltet. Entwürfe und geschützte Inhalte fehlen.
- Der Kalender nutzt weiterhin die bestehende öffentliche Kalenderquelle.
  Themenlinks entstehen aus den Themen der veröffentlichten Inhalte; in
  WordPress lassen sich Themenname und Beschreibung unter den Themen der
  Berichte/Anträge pflegen. Die Presse-Seite bleibt im Footer und bei Aktuelles
  auf der Startseite erreichbar.
- Bestehende RSS-Feeds, Budget-API, lokale Testinstallation, Produktivstack und
  die Freigabeprüfung für Impressum, Datenschutz und Stellen bleiben unverändert.

Lokales Update (Datenbank und redaktionelle Inhalte bleiben erhalten):

```bash
cd ~/stadtrat-transparenz-test-src &&
git fetch origin &&
git switch wordpress-migration &&
git pull --ff-only origin wordpress-migration &&
bash wordpress/local-test/setup.sh
```
