# Bücher und Import

## Buch hinzufügen

**Buch hinzufügen** (oben rechts, auf dem Handy das Plus) öffnet die Suche. Gesucht wird nach Titel, Autor oder ISBN:

- Eine **ISBN** (10 oder 13 Stellen, mit oder ohne Bindestriche) wird exakt gesucht.
- Alles andere geht als freie Suche an die gewählte Quelle. Wer gezielt suchen will, kann Präfixe der Google-Books-Suche voranstellen, z. B. `intitle:Der Schwarm` oder `inauthor:Schätzing`.
- Die **Sprache** im Suchformular bevorzugt Treffer in dieser Sprache. Gibt es zu wenige, wird ohne Einschränkung gesucht und die bevorzugte Sprache nach oben sortiert.

Wird nichts Passendes gefunden, lässt sich das Buch auch von Hand anlegen.

### Buchquellen

| Quelle | Schlüssel nötig | Hinweise |
|---|---|---|
| Open Library | nein | Standardquelle |
| BookBrainz | nein | zusätzliche Metadaten |
| Deutsche Nationalbibliothek (DNB) | nein | sehr gut für deutschsprachige Bücher; Metadaten unter CC0, Cover über Open Library |
| Google Books | ja | erscheint nur, wenn ein Schlüssel gesetzt ist |
| Big Book API | ja | ohne Sprachfilter |
| Alle Quellen | – | Voreinstellung; fragt alle Quellen ohne Schlüssel und die mit gesetztem Schlüssel ab, fasst die Treffer zusammen und entfernt Dubletten anhand der ISBN |

Die Schlüssel setzt ein Admin unter [Administration](Administration.md#api-schlüssel). Kann eine Quelle nicht antworten, zeigt die Suche einen Hinweis über den Treffern, statt einfach „keine Treffer“ zu melden:

- **Kontingent aufgebraucht:** Das Tageslimit bei Google ist erreicht; Treffer aus dieser Quelle fehlen bis zum nächsten Tag.
- **Schlüssel abgelehnt:** Google akzeptiert den Schlüssel nicht, meist wegen einer IP-Einschränkung. Leafmark versucht es dann einmal ohne Schlüssel, was meist keine Treffer bringt. Admins sehen in der Meldung einen Link zu den Systemeinstellungen.
- **Nicht erreichbar:** Zeitüberschreitung oder Serverfehler der Quelle.

Externe Abfragen sind pro Nutzer auf 30 pro Minute und 500 pro Tag begrenzt.

### Deutsche Nationalbibliothek

Die DNB verzeichnet nahezu alle in Deutschland erschienenen Bücher. Bei einer deutschen ISBN (978-3…) oder deutscher Oberfläche stehen ihre Treffer unter **Alle Quellen** ganz oben.

- Gezielt suchen: `tit:Europa im Erdölrausch` (Titel), `per:Ganser, Daniele` (Person); ohne Präfix wird in allen Feldern gesucht.
- Übernommen werden Titel, Untertitel, Autoren (nur Verfasser, keine Sprecher oder Übersetzer), Verlag, Erscheinungsjahr, ISBN, Seitenzahl, Sprache sowie Reihe und Band.
- Gedruckte Ausgaben mit ISBN stehen vor Hörbüchern und E-Books ohne ISBN.
- Beschreibungen liefert die DNB nicht. Das Cover kommt, falls vorhanden, über die ISBN von Open Library.
- Antworten werden 24 Stunden zwischengespeichert.

### Von Amazon übernehmen

Auf der Suchseite lässt sich eine Produkt-URL von amazon.de oder amazon.com einfügen. Leafmark liest Titel, Autor, ISBN, Verlag, Erscheinungsdatum, Seitenzahl, Sprache, Beschreibung, Reihe und Cover aus und legt das Buch mit Status **Möchte ich lesen** an.

## Buch bearbeiten

Auf der Buchseite lassen sich alle Angaben ändern, gegliedert in Buch, Ausgabe, Lesen, Kauf und Cover. Wer die Seite mit ungespeicherten Änderungen verlässt, wird vorher gefragt. Ändern lassen sich unter anderem Reihe und Band, Bewertung und Rezension, Kaufdatum, Preis, Währung und Format. **Von API neu importieren** holt Daten aus einer gewählten Quelle und zeigt sie neben den aktuellen Angaben; du wählst, welche Felder übernommen werden. Gesucht wird über die gespeicherte ID (nur bei der Quelle, aus der das Buch stammt), sonst über die ISBN, sonst über Titel und Autor. Findet die Quelle nichts oder antwortet sie nicht, steht die Meldung direkt unter den Quellen-Knöpfen. Ohne ISBN kann der erste Treffer ein anderes Buch sein – vor dem Übernehmen vergleichen.

### Cover

Pro Buch sind mehrere Cover möglich (JPEG, PNG, GIF, WebP, bis 25 MB je Bild, bis zu 10 auf einmal, zusammen höchstens 2 GB pro Tag). Eines davon ist das Hauptcover. Gibt es kein eigenes Cover, nutzt Leafmark das Bild der Buchquelle. Beim Bearbeiten steht das aktuelle Cover direkt über dem Titel; hat das Buch keins, bleibt die Stelle leer.

### Fehlende Cover ergänzen

Haben Bücher noch kein Cover, erscheint in der Bücherliste der Knopf **Fehlende Cover** mit der Anzahl. Er führt Buch für Buch durch die Bibliothek: Leafmark sucht Cover bei Google Books (nur mit API-Schlüssel) und Open Library, zuerst über die ISBN, sonst über Titel und Autor. Ein Klick auf das passende Bild speichert es und zeigt das nächste Buch. **Keins davon, überspringen** stellt das Buch ans Ende; beim nächsten Aufruf kommen zuerst die noch nicht gesehenen Bücher. Du kannst jederzeit aufhören und später weitermachen. Vorhandene Cover werden nie ersetzt. Cover von Open Library lädt dein Browser und reicht sie an Leafmark weiter, weil nicht jeder Server das Internet Archive erreicht. Diese Bilder zählen zum Tageslimit für Uploads.

Jedes Buch verbraucht ein bis zwei Abfragen des Google-Kontingents der Instanz (kostenlos sind 1.000 pro Tag für alle Nutzer zusammen).

## Mehrere Bücher auf einmal

In der Bücherliste lassen sich Bücher markieren und gemeinsam löschen, mit Tags versehen oder von einem Tag lösen.

## Ansicht der Bücherliste

Jede Liste (Alle, Lese ich gerade, Möchte ich lesen, Gelesen) merkt sich ihre eigene Ansicht: Raster oder Tabelle, sichtbare Spalten und Bücher pro Seite (10, 25, 50, 100). Die Sortierung (z. B. nach Titel, Autor, Bewertung oder Datum) ist wählbar.

## Import aus Goodreads (CSV)

1. Bei Goodreads unter **My Books → Import and export → Export Library** die CSV-Datei herunterladen.
2. In Leafmark unter **Einstellungen → Datenverwaltung → Goodreads CSV-Import** hochladen (CSV, höchstens 10 MB).
3. Die Vorschau zeigt die Zahl der Bücher und die ersten zehn Einträge. Optional: **Import-Tag** anhaken – dann bekommen alle Bücher dieses Imports zusätzlich einen eindeutigen Tag (z. B. `import1765432100`), über den sich der Import später unter **Tags** wiederfinden lässt.
4. Importieren. Das Ergebnis zeigt importierte, übersprungene und fehlerhafte Einträge; die Fehlermeldungen nennen die Zeilennummer der CSV-Datei.

### Was übernommen wird

| Goodreads | Leafmark |
|---|---|
| Exklusives Regal `read` / `currently-reading` / `to-read` | Lesestatus Gelesen / Lese ich gerade / Möchte ich lesen |
| alle anderen Regale (z. B. `klassiker`) | Tags gleichen Namens |
| Titel „Harry Potter und der Feuerkelch (Harry Potter, #4)“ | Titel „Harry Potter und der Feuerkelch“, Reihe „Harry Potter“, Band 4 (bei Sammelbänden wie `#1-3` ohne Band) |
| Author | Autor – nur der Hauptautor; „Additional Authors“ enthält bei Goodreads auch Übersetzer und Sprecher |
| ISBN, ISBN13, Book Id | ISBN-10, ISBN-13, Goodreads-ID |
| My Rating, My Review, Private Notes | Bewertung (0 = keine), Rezension (private Notizen werden angehängt) |
| Binding | Format: Kindle/E-Book → Digital, Hardcover/Gebunden → Hardcover, Paperback/Taschenbuch → Paperback, Audible/Audio → Hörbuch |
| Year Published, sonst Original Publication Year | Erscheinungsdatum (1. Januar des Jahres) |
| Date Added, Date Read | Hinzugefügt am, Beendet am; bei „Lese ich gerade“ gilt Hinzugefügt als Beginn |

Unsichtbare Steuerzeichen und doppelte Leerzeichen aus Goodreads werden entfernt.

Cover enthält die CSV-Datei nicht. Sie lassen sich nach dem Import über [Fehlende Cover ergänzen](#fehlende-cover-ergänzen) nachladen.

**Dubletten** werden immer übersprungen. Erkannt werden sie an Goodreads-ID, ISBN-13, ISBN-10 oder Titel plus Autor. Ein zweiter Import derselben Datei legt also nichts doppelt an, ergänzt aber fehlende Regal-Tags.

**Hinweis Statistik:** Bücher mit Status „gelesen“, aber ohne „Date Read“ zählen nicht in Statistik und Challenge, weil das Beendet-Datum fehlt. Das Datum lässt sich danach auf der Buchseite nachtragen.

Während des Imports ist der Knopf gesperrt und zeigt **Wird importiert …**. Jede Zeile wird einzeln gespeichert: Eine fehlerhafte Zeile (z. B. ohne Titel) bricht den Import nicht ab.

## Bibliothek sichern und umziehen (ZIP)

**Einstellungen → Datenverwaltung → Bibliothek exportieren** lädt die ganze Bibliothek als ZIP herunter: Bücher mit allen Angaben, Cover, Tags, Lesefortschritt und Challenges.

**Leafmark-Bibliothek importieren** nimmt so eine ZIP-Datei wieder an (höchstens 50 MB), auch auf einer anderen Leafmark-Instanz. Vor dem Import zeigt eine Vorschau, was enthalten ist. Für Bücher, die es schon gibt, wählst du:

| Strategie | Wirkung |
|---|---|
| Überspringen | vorhandene Bücher bleiben unverändert |
| Überschreiben | vorhandene Bücher werden mit den Daten aus der Datei ersetzt |
| Beide behalten | das Buch aus der Datei wird zusätzlich angelegt |

Exportiert wird nur die eigene Bibliothek. **Nicht enthalten** sind Konto, Passwort, Passkeys, 2FA, Buchclub, Ansichtseinstellungen, andere Nutzer und die Systemeinstellungen. Beim Umzug auf eine neue Instanz legt sich jeder Nutzer dort ein Konto an und importiert seine eigene Datei.

Export und Import sind pro Nutzer auf 5 pro Minute und 50 pro Tag begrenzt.
