# Administration

Admins erreichen den Bereich über das Nutzermenü oben rechts → **Admin**.

## Wer ist Admin?

- Der **erste Nutzer**, der sich registriert, wird automatisch Admin.
- Ebenso, wer sich mit der Adresse aus `ADMIN_EMAIL` registriert, bei eingerichtetem SMTP erst nach Bestätigung der Adresse (siehe [Installation und Betrieb](Installation-und-Betrieb.md)).
- Weitere Admins ernennt ein Admin unter **Nutzer**.

Admins sehen alle Nutzer, aber nicht deren Bücher.

## Nutzer

Unter **Nutzer** stehen alle Konten mit Zahl der Bücher und Registrierungsdatum. Pro Nutzer:

- Name, E-Mail und Admin-Status bearbeiten
- Admin-Rechte geben oder entziehen (nicht für dich selbst)
- **2FA zurücksetzen**, wenn jemand Gerät und Wiederherstellungscodes verloren hat
- Nutzer löschen (nicht dich selbst); dabei werden alle Bücher, Cover, Tags und Challenges des Nutzers gelöscht, ebenso ein Buchclub, der ihm gehört

## Systemeinstellungen

### Registrierung

| Einstellung | Wirkung |
|---|---|
| Registrierung aktiviert | ausgeschaltet kann sich niemand neu registrieren |
| Offen für alle | jeder kann sich registrieren |
| Nur per Einladung | Besucher können eine Einladung anfragen, ein Admin entscheidet (siehe [Einladungen](#einladungen)); braucht SMTP |
| Nur bestimmte Domains | nur Adressen aus der Liste, z. B. `example.com, example.org` |
| Registrierungscode | nur mit dem eingestellten Code |

### Einladungen

Mit **Nur per Einladung** entsteht ohne Einladung kein Konto, auch nicht über Anmeldelink oder Passkey. Bestehende Konten bleiben.

**Einschalten:** SMTP einrichten und mit einer Testmail prüfen, **Registrierung aktiviert** angehakt lassen, als Modus **Nur per Einladung** wählen und speichern. **Dein Name im Anfrageformular** erscheint in der Frage „Woher kennst du …?“. Ohne Namen fragt das Formular nach dem Betreiber. Der Name steht nur in der Datenbank.

**Ablauf:**

1. Unter `/invitation` fragt jemand eine Einladung an: Vorname, Nachname, E-Mail-Adresse, freiwillig eine Telefonnummer und ein kurzer Text. Start- und Anmeldeseite verlinken das Formular.
2. Die Person bekommt eine E-Mail und bestätigt darüber ihre Adresse (Link 7 Tage gültig, höchstens 3 Mails pro Tag und Adresse). Bis dahin erfährt kein Admin von der Anfrage.
3. Nach der Bestätigung bekommen alle Admins mit bestätigter Adresse eine E-Mail, sie enthält nur den Namen. Die Person bekommt eine Eingangsbestätigung: Der Einladungslink kommt, sobald du zugestimmt hast.
4. Unter **Admin → Einladungsanfragen** wählst du **Einladung senden** oder **Ablehnen**. Bei einer Ablehnung geht keine E-Mail an die Person. **Löschen** entfernt die Anfrage nach einer Rückfrage ganz: Ein verschickter Link wird ungültig, und die Adresse kann sofort wieder anfragen. Ein bestehendes Konto bleibt.
5. Der Link geht an die angegebene Adresse, gilt **7 Tage** und **einmal**. Erst das Absenden des Formulars löst ihn ein. Die Adresse gilt danach als bestätigt. **Erneut senden** macht den alten Link ungültig, **Zurückziehen** auch.

Unbestätigte Anfragen werden gelöscht, sobald der Bestätigungslink abgelaufen ist. Abgelehnte Anfragen werden 30 Tage nach der Ablehnung gelöscht, ungenutzte Einladungen 30 Tage nach dem Ablauf. Das erledigt Leafmark einmal am Tag nach einem Seitenaufruf. Legt die Person ein Konto an, verschwindet die Anfrage sofort. Offene Anfragen bleiben, bis du entscheidest.

Eine zweite Anfrage mit derselben Adresse ändert nichts, solange die erste offen, eingeladen oder abgelehnt ist. Ist die erste noch unbestätigt, ersetzt die zweite sie. Hat die Adresse schon ein Konto, erfährt die Person das nach der Bestätigung, und die Anfrage wird gelöscht. Das Formular antwortet immer gleich. Je IP-Adresse sind 10 Anfragen pro Stunde möglich, für die ganze Instanz 100 pro Tag, und jeder Admin bekommt höchstens 10 Benachrichtigungen pro Tag.

Besitzer eines Buchclubs laden eigene Leute selbst ein, siehe [Lesen und Statistik](Lesen-und-Statistik.md#buchclub). Diese Einladungen erscheinen nicht in der Liste.

### Impressum, Datenschutzerklärung und Nutzungsbedingungen

Nötig, sobald andere Personen die Instanz nutzen können. Leafmark bringt Textvorlagen auf Deutsch (maßgeblich) und Englisch mit; Nutzer mit anderer Sprache sehen Englisch. Die Vorlagen richten sich an private Betreiber in Deutschland und ersetzen keine Rechtsberatung.

1. Angaben eintragen und speichern. Sie stehen nur in der Datenbank.
2. Mit den drei **Vorschau**-Knöpfen alle Texte prüfen. Fehlende Angaben sind gelb markiert.
3. **Alle drei Seiten veröffentlichen** anhaken und speichern.

| Feld | Pflicht | Hinweis |
|---|---|---|
| Name, Postanschrift, E-Mail-Adresse | ja | ladungsfähige Anschrift, kein Postfach |
| Telefon | nein | das Gesetz erwartet neben der E-Mail einen zweiten schnellen Kontaktweg |
| Weitere Angaben | nein | z. B. Umsatzsteuer-ID, Registernummer |
| Hosting-Anbieter | ja | Name und Anschrift; mit dem Anbieter einen Vertrag zur Auftragsverarbeitung (AVV) schließen |
| E-Mail-Anbieter | nein | erscheint nur bei aktivem SMTP; auch hier ist ein AVV nötig |
| Cloudflare Web Analytics ist aktiv | nein | ergänzt den Abschnitt „Besucherstatistik“, siehe unten |

Veröffentlicht erscheinen die Seiten unter `/impressum`, `/datenschutz` und `/nutzungsbedingungen`, verlinkt in der Fußzeile, auf der Startseite und im Registrierungsformular. Vorher sehen sie nur Admins. Suchmaschinen werden gebeten, sie nicht aufzunehmen.

Die Nutzungsbedingungen nennen ein **Mindestalter von 13 Jahren** und unter 18 die Erlaubnis der Eltern. Das steht auch im Registrierungsformular. Leafmark fragt das Alter nicht ab; Konten jüngerer Kinder löscht ein Admin von Hand unter **Nutzer**. Waren die Seiten schon vor dem Update auf diese Version veröffentlicht, erscheinen die Nutzungsbedingungen danach sofort: bitte prüfen.

Google Books, Big Book und E-Mail-Versand stehen nur in der Datenschutzerklärung, wenn sie eingerichtet sind. Eigene Zusätze, etwa zusätzliche Protokolle, kennt die Vorlage nicht. Ein vorgeschalteter Proxy-Dienst wie Cloudflare gehört mit Name und Anschrift in das Feld **Hosting-Anbieter**.

**Cloudflare Web Analytics:** Läuft die Domain über den Cloudflare-Proxy, kann Cloudflare ein Statistik-Skript in die Seiten einfügen. Leafmark merkt davon nichts, deshalb muss der Haken von Hand gesetzt werden. Er setzt voraus, dass in Cloudflare unter **Web Analytics → Manage Site** die Option **Enable, excluding visitor data in the EU** gewählt ist. Dann lädt das Skript bei Besuchern aus der EU nicht. Ohne diesen Ausschluss ist wahrscheinlich eine Einwilligung nötig, und einen Einwilligungs-Banner hat Leafmark nicht.

### E-Mail (SMTP)

Nötig für Anmeldelinks per E-Mail, für die Bestätigung von E-Mail-Adressen und für Einladungen. Ohne SMTP melden sich Nutzer mit Passkey oder Passwort + Zwei-Faktor an, und jede Adresse gilt ohne Prüfung als bestätigt.

Mit SMTP können neue Nutzer Leafmark erst benutzen, wenn sie ihre Adresse bestätigt haben (siehe [Anmeldung und Sicherheit](Anmeldung-und-Sicherheit.md#e-mail-adresse-bestätigen)). Bestehende Konten bleiben bestätigt. Funktioniert der Versand nicht, kommt niemand Neues hinein, deshalb nach jeder Änderung eine Testmail senden. Nie bestätigte Konten erkennst du unter **Nutzer** am gelben Warnzeichen und kannst sie dort löschen.

| Feld | Hinweis |
|---|---|
| E-Mails über SMTP versenden | Hauptschalter |
| SMTP-Server, Port | vom Mailanbieter |
| Verschlüsselung | **STARTTLS** (meist Port 587) oder **SSL/TLS** (meist Port 465) |
| Benutzername, Passwort | das Passwort wird verschlüsselt gespeichert und nie angezeigt; leer lassen behält das gespeicherte |
| Absenderadresse, Absendername | erscheinen als Absender der Mails |

**Testmail senden** schickt mit den gespeicherten Einstellungen eine Mail an deine eigene Adresse. Erst speichern, dann testen.

### API-Schlüssel

Google Books und Big Book API erscheinen erst als Buchquelle, wenn ein Schlüssel gesetzt ist; Open Library, BookBrainz und die Deutsche Nationalbibliothek brauchen keinen. Die Schlüssel werden verschlüsselt gespeichert; ein leeres Feld behält den gespeicherten Schlüssel, **Gespeicherten Wert entfernen** löscht ihn. Die Eingabe ist sichtbar, damit Passwort-Manager wie Bitwarden dort kein Passwort eintragen; ein gespeicherter Schlüssel wird nie angezeigt.

**Google Books einrichten:**

1. In der Google Cloud Console ein Projekt anlegen und unter **APIs und Dienste → Bibliothek** die **Books API** aktivieren.
2. Unter **Anmeldedaten** einen API-Schlüssel erstellen.
3. **API-Einschränkungen:** nur **Books API** zulassen.
4. **Anwendungseinschränkungen:** **IP-Adressen** und die *ausgehende* Adresse des Servers eintragen. Bei IPv6 das ganze Netz angeben (z. B. `2001:db8:1234:5678::/64`), nicht eine einzelne Adresse: Die tatsächliche Absenderadresse eines Containers liegt oft irgendwo im Netz.
5. Den Schlüssel in Leafmark eintragen, speichern und **Google-Books-Schlüssel testen** klicken.

Der Test zeigt Googles Antwort im Klartext und in Klammern den genauen Grund:

| Grund | Bedeutung | Abhilfe |
|---|---|---|
| `API_KEY_IP_ADDRESS_BLOCKED` | Die Anfrage kam von einer IP, die nicht in der Einschränkung steht | ausgehende IP des Servers eintragen, bei IPv6 das `/64`-Netz |
| `API_KEY_SERVICE_BLOCKED` | Die API-Einschränkung des Schlüssels erlaubt die Books API nicht | unter „API-Einschränkungen“ **Books API** auswählen |
| `SERVICE_DISABLED` | Die Books API ist im Projekt des Schlüssels nicht aktiviert | **APIs und Dienste → Bibliothek → Books API → Aktivieren** |
| `API_KEY_INVALID` | Schlüssel falsch kopiert oder gelöscht | Schlüssel neu eintragen |
| Status 429 | Tageskontingent aufgebraucht | bis morgen warten oder in der Cloud Console ein höheres Kontingent beantragen |

Änderungen in der Google Cloud Console brauchen bis zu 5 Minuten, bis sie wirken.

**Ausgehende IP des Servers herausfinden** (auf dem Server, `<container>` ist der App-Container):

```bash
docker exec <container> curl -s -4 https://ifconfig.co   # IPv4
docker exec <container> curl -s -6 https://ifconfig.co   # IPv6 (leer, wenn der Container kein IPv6 nutzt)
``` Ohne gültigen Schlüssel ist Google Books praktisch nicht nutzbar: Das gemeinsame Kontingent für Anfragen ohne Schlüssel ist meist erschöpft.

Statt in der Oberfläche kann der Google-Schlüssel auch als Umgebungsvariable `GOOGLE_BOOKS_API_KEY` gesetzt werden; ein Schlüssel aus den Systemeinstellungen hat Vorrang.

**Big Book API:** Schlüssel von bigbookapi.com (kostenlos: 60 Anfragen pro Minute). Diese Quelle filtert nicht nach Sprache.
