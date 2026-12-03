# Transparenzplattform Lukas Küffner

## Finanzportal-Anbindung (Entwicklungsbranch)

Die Website kann das virtuelle Jahreskonto von PIRATEN & Humanisten e.V. über die öffentliche Summenschnittstelle des AG-Finanzportals anzeigen. Es werden ausschließlich Zuschuss-, Ausgaben-, Reservierungs- und verfügbare Summen sowie Kostenartensummen übernommen. Einzelbelege, Zahlungsempfänger, Bankdaten und andere Gruppenkonten gelangen nicht in diese Ansicht. Der Monatsanteil beträgt nach bestätigter AG-Aufteilung 1.000 EUR; der frühere Platzhalter 1.050 EUR wird ersetzt.

`data/finance-api.json` bleibt zunächst deaktiviert. Nach Freigabe und HTTPS-Bereitstellung des Portals dort `enabled` auf `true` setzen und dessen öffentliche URL `/api/public/budget` eintragen. Im Portal wird ausschließlich das eigene Gruppenkonto mit Website-Ursprung `https://vwt1812-glitch.github.io` freigegeben. Keine privaten Portal-Endpunkte, Sitzungen, Tokens oder Bankzugangsdaten hier eintragen. Ein localhost-Portal ist für Websitebesucher nicht erreichbar. Für ein bestimmtes Jahr kann die URL `?year=2026` enthalten; ohne Parameter folgt sie dem aktuellen Jahr des Portals.

Ohne Verbindung bzw. bei API-Fehlern zeigt die Seite einen Verfügbarkeitshinweis statt erfundener Nullstände. Die veröffentlichten Werte beruhen auf bestätigten Zuordnungen; unvollständige Buchhaltung bleibt ein vorläufiger Stand. `assets/stadtrat-budget.mjs` prüft das Datenschema und die Gruppierung und erzeugt eine feste, datensparsame Darstellung. Die Anbindung ist auf `puh/ag-finance-api` vorbereitet; ein Push dieses Entwicklungsbranches veröffentlicht die Website nicht.

Persönliche Website als Stadtrat in Nürnberg: Schwerpunkte, Ausschüsse, Anträge, Termine und Geld.
Läuft als statische Seite über GitHub Pages: https://vwt1812-glitch.github.io/stadtrat-transparenz/

## Aufbau

| Datei | Inhalt |
|---|---|
| `index.html` | Startseite – die Bereiche zwischen `<!-- render:… -->` werden automatisch befüllt |
| `impressum.html`, `datenschutz.html` | Rechtliches |
| `assets/style.css` | Gestaltung |
| `assets/render.mjs` | Erzeugt das HTML für Termine, Anträge, Ausschüsse und Sprechstunde (Browser **und** Action) |
| `assets/app.mjs` | Aktualisiert die Bereiche im Browser, Antragsfilter, Menü-Markierung |
| `data/termine.json` | Termine – automatisch, **nicht von Hand bearbeiten** |
| `data/antraege.json` | Anträge – teils automatisch, Texte von Hand |
| `data/ausschuesse.json` | Ausschüsse und Kommission |
| `data/budget.json` | Arbeitsbudget: Anspruch, Auszahlungen, Ausgaben |
| `scripts/` | Abruf von Kalender und Ratsinformationssystem, Vorab-Rendern |
| `test/` | Tests mit echten Seiten aus dem Ratsinformationssystem (`npm test`) |

## Automatische Aktualisierung

| Action | Wann | Was |
|---|---|---|
| **Termine aktualisieren** | alle 15 Minuten (GitHub startet geplante Läufe teils mit Verspätung) | holt den Nextcloud-Kalender, schreibt `data/termine.json` und aktualisiert `index.html` |
| **Anträge aktualisieren** | täglich gegen 7:23 Uhr | gleicht mit dem Ratsinformationssystem ab, ergänzt neue Anträge und Beschlüsse |
| **Tests** | bei Pull Requests | prüft Parser und Rendern |

Sofort starten: **Actions → gewünschte Action → Run workflow**.

Termine, die in Nextcloud als „Privat“ oder „Vertraulich“ markiert sind, erscheinen nur als „Interner Termin“ ohne Ort.
Ein Termin mit „Sprechstunde“ im Titel erscheint automatisch als nächste Bürgersprechstunde.

## Anträge

Die Action findet neue Anträge, an denen PIRATEN & Humanisten beteiligt sind, und trägt sie mit Status `offen`
und dem Hinweis „Zusammenfassung folgt“ ein. Danach in `data/antraege.json` von Hand ergänzen:

```json
{
  "nummer": "AN/123/2027",
  "titel": "Kurzer, verständlicher Titel",
  "art": "Antrag",
  "datum": "01.03.2027",
  "gremium": "Stadtrat",
  "mit": "politbande, Tierschutzpartei und Linke Liste",
  "status": "offen",
  "zusammenfassung": "Worum es geht, in ein bis zwei Sätzen.",
  "ergebnis": "",
  "links": [
    { "label": "Antrag im Ratsinformationssystem", "url": "https://…" }
  ]
}
```

- `status`: `offen`, `angenommen`, `teilweise`, `abgelehnt`, `nicht_uebernommen`, `bericht`, `gescheitert`, `zurueckgezogen` oder `beantwortet`
- `mit`: Mitantragsteller bei gemeinsamen Anträgen (optional)
- `beratungen` und `kagnr` trägt die Action ein. Beratungen werden angezeigt, solange `ergebnis` leer ist.
- Das Feld `neu` kann nach dem Ergänzen gelöscht werden.
- Von Hand gepflegte Felder überschreibt die Action nie.

## Arbeitsbudget

Der Stand steht in `data/budget.json` und erscheint im Überblick oben und in der Budget-Karte.
Einzelne Ausgaben kommen in die Liste `ausgaben`:

```json
"ausgaben": [
  { "datum": "15.11.2026", "zweck": "Minijob Mitarbeit November", "betrag": 520 }
]
```

`ausgezahlt` und `ausgegeben` sind die Summen in Euro. Später soll die Datei automatisch aus Actual Budget kommen.

## Lokal entwickeln

```bash
npm ci
npm test            # Tests
npm run render      # index.html aus den Daten neu befüllen
python3 -m http.server   # Vorschau unter http://localhost:8000
```
