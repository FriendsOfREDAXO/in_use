# Changelog

## 1.1.0

### Neu
- Artikel: Vergleichsmodus **Link im Text** (`redaxo://ID`, auch in JSON, und `article_id=ID`). Richtext-, Builder- (`content_builder`) und `custom_link`-Felder werden damit vorgeschlagen.
- Artikel: Ganzzahl-Spalten beliebiger Tabellen wählbar, z. B. `rex_article_slice.link1`.
- Treffer in Artikel-Blöcken verlinken direkt auf den Artikel.

### Behoben
- Sonderzeichen im Dateinamen wurden im regulären Ausdruck nicht maskiert: Der Punkt galt als Platzhalter, und Namen mit Klammern führten zu einem SQL-Fehler und damit zu keinem Treffer.
- `bild.jpg` wurde auch in längeren Namen wie `bild.jpg2` gefunden (Grenze dahinter fehlte).
- Der Artikel-Check läuft vor anderen AddOns am `ART_PRE_DELETED` – sonst legte z. B. der Papierkorb schon einen Eintrag an, obwohl das Löschen verhindert wird.
- Verweise eines Artikels auf sich selbst zählen nicht mehr.

### Verbessert
- Schnellere Suche durch Vorauswahl per `LIKE`.

## 1.0.0

- Erste Version
