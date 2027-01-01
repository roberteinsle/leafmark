{{-- Describes what the code does. Change it together with the code (see CLAUDE.md), also in legal/en. --}}
<h1>Datenschutzerklärung</h1>
<p>Stand: Januar 2027</p>
<p>Leafmark ist eine Web-App, mit der du deine Bücher und deinen Lesefortschritt verwaltest. Hier steht, welche personenbezogenen Daten dabei verarbeitet werden. @if($usesCloudflareAnalytics)Es gibt keine Werbung und kein Tracking einzelner Personen, nur eine Besucherstatistik ohne Cookies (Abschnitt 2).@else Es gibt keine Werbung, keine Analyse-Dienste und kein Tracking.@endif</p>

<h2>1. Verantwortlicher</h2>
@include('legal.partials.operator')

<h2>2. Hosting und Server-Protokolle</h2>
<p>Die Anwendung und ihre Datenbank laufen hier:</p>
<p>@include('legal.partials.value', ['value' => $legal['legal_hosting']])</p>
<p>Bei jedem Aufruf verarbeitet der Server technisch notwendige Daten: IP-Adresse, Datum und Uhrzeit, aufgerufene Adresse, Statuscode, übertragene Datenmenge, zuvor besuchte Seite und Angaben zum Browser. Die Anwendung protokolliert außerdem Fehler und einzelne Vorgänge wie das Löschen eines Buches, teilweise mit der internen Nummer deines Kontos. Die Protokolle dienen dem sicheren und störungsfreien Betrieb. Sie werden nicht ausgewertet, um dein Verhalten zu verfolgen, und fortlaufend überschrieben, sobald sie ihre maximale Größe erreichen.</p>
<p>Zum Schutz vor Missbrauch begrenzt die Anwendung die Zahl der Anmelde- und Registrierungsversuche und der Anfragen nach einer Einladung. Dafür speichert sie kurzzeitig einen Zähler, der aus IP-Adresse und gegebenenfalls E-Mail-Adresse gebildet wird.</p>
<p>Rechtsgrundlage ist Art. 6 Abs. 1 lit. f DSGVO. Das berechtigte Interesse ist der sichere Betrieb der Anwendung.</p>

@if($usesCloudflareAnalytics)
<h3>Besucherstatistik</h3>
<p>Diese Website nutzt Cloudflare Web Analytics von Cloudflare, Inc., 101 Townsend St, San Francisco, CA 94107, USA. <strong>Bei Besuchern aus der EU ist die Statistik abgeschaltet: Das Skript wird für sie nicht geladen.</strong></p>
<p>Bei allen anderen Besuchern erfasst ein Skript, welche Seite aufgerufen wurde, von welcher Seite der Besuch kam, wie schnell die Seite geladen hat und welcher Browser und welches Betriebssystem genutzt wurden. Die IP-Adresse wird dabei übertragen, nach Angaben von Cloudflare aber nicht gespeichert. Das Skript setzt keine Cookies, speichert nichts im Browser und erkennt einzelne Personen nicht wieder. Cloudflare stellt die Auswertung bis zu sechs Monate bereit.</p>
<p>Die Statistik hilft, die Website schneller und zuverlässiger zu machen. Darin liegt das berechtigte Interesse nach Art. 6 Abs. 1 lit. f DSGVO. Cloudflare ist nach dem EU-US Data Privacy Framework zertifiziert (Art. 45 DSGVO).</p>
@endif

<h2>3. Konto und Anmeldung</h2>
<p>Für dein Konto speichert die Anwendung:</p>
<ul>
    <li>Name, E-Mail-Adresse, Sprache (bei der Registrierung aus den Browsereinstellungen übernommen, später änderbar), Zeitpunkt der Registrierung und der letzten Anmeldung</li>
    <li>dein Passwort, nur als nicht umkehrbaren Hash-Wert</li>
    <li>bei Zwei-Faktor-Anmeldung den Schlüssel und die Wiederherstellungscodes, verschlüsselt</li>
    <li>bei Passkeys den öffentlichen Schlüssel, seine Kennung, den von dir vergebenen Namen und die letzte Nutzung; biometrische Daten wie Fingerabdruck oder Gesicht verlassen dein Gerät nicht</li>
    <li>bei der Anmeldung per E-Mail-Link den Hash-Wert eines Einmal-Codes, der 15 Minuten gültig ist</li>
</ul>
<p>Name, E-Mail-Adresse und Passwort sind für die Registrierung nötig. Ohne sie kannst du kein Konto anlegen. Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO (Nutzungsverhältnis).</p>
<p>Leafmark ist für Personen ab 13 Jahren gedacht. Dein Alter fragen wir nicht ab und speichern es nicht. Erfahren wir, dass ein Konto einem Kind unter 13 gehört, löschen wir es.</p>

@if($invitationOnly)
<h3>Einladungen</h3>
<p>Ein Konto entsteht hier nur mit einer Einladung. Fragst du eine an, speichern wir Vor- und Nachname, E-Mail-Adresse, Sprache, den Zeitpunkt, deinen Text dazu, woher du uns kennst, und deine Telefonnummer, wenn du sie freiwillig angibst. Zuerst schicken wir dir eine E-Mail, mit der du deine Adresse bestätigst. Erst danach sehen Administratoren die Anfrage. Sie werden per E-Mail benachrichtigt, diese Nachricht enthält deinen Namen. Du bekommst eine zweite E-Mail als Eingangsbestätigung. Wir nutzen die Angaben nur, um über die Anfrage zu entscheiden und dich bei Rückfragen zu erreichen.</p>
<p>Laden dich Mitglieder in ihren Buchclub ein, geben sie uns deine E-Mail-Adresse. Wir nutzen sie nur für diese Einladung. Die E-Mail nennt den Namen der einladenden Person und des Buchclubs. Wer eingeladen hat, sieht die Adresse, bis die Einladung abläuft oder angenommen ist.</p>
<p>Bestätigungslink und Einladungslink gelten je {{ \App\Models\Invitation::LIFETIME_DAYS }} Tage, gespeichert ist nur ihr Hash-Wert. Bestätigst du deine Adresse nicht, löschen wir die Anfrage nach Ablauf des Links. Legst du ein Konto an, löschen wir die Angaben aus der Anfrage sofort. Abgelehnte Anfragen löschen wir {{ \App\Models\Invitation::RETENTION_DAYS }} Tage nach der Ablehnung, ungenutzte Einladungen {{ \App\Models\Invitation::RETENTION_DAYS }} Tage nach ihrem Ablauf. Bestätigte Anfragen bleiben bis zur Entscheidung gespeichert. Administratoren können Anfragen auch früher löschen. Möchtest du deine Anfrage zurückziehen, genügt eine E-Mail an die oben genannte Adresse.</p>
<p>Rechtsgrundlage für deine Anfrage ist Art. 6 Abs. 1 lit. b DSGVO (Schritte vor einem Nutzungsverhältnis auf deine Anfrage). Für Einladungen in einen Buchclub ist es Art. 6 Abs. 1 lit. f DSGVO. Das berechtigte Interesse ist, dass Mitglieder Freunde und Familie dazuholen können.</p>
@endif

<h2>4. Deine Bibliothek</h2>
<p>Die Anwendung speichert, was du einträgst oder importierst: Bücher mit Status, Lesefortschritt und Zeitpunkten, Bewertungen und Rezensionen, Kaufdaten, Tags, Reihen, Cover, Leseziele, Anzeige-Einstellungen und ein Protokoll deiner Importe mit Dateiname. Hochgeladene Importdateien werden nach dem Abschluss oder Abbruch des Imports gelöscht. Schlägt ein Import fehl oder schließt du vorher die Seite, kann die Datei länger gespeichert bleiben.</p>
<p>Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO.</p>

<h2>5. Wer deine Daten sehen kann</h2>
<ul>
    <li><strong>Andere Nutzer</strong> sehen deine Daten nicht, solange du keinem Buchclub angehörst.</li>
    <li><strong>Mitglieder deines Buchclubs</strong> sehen deinen Namen, deine E-Mail-Adresse, die Zahl deiner Bücher und das Buch, das du gerade liest, mit Cover und Fortschritt. Du trittst einem Buchclub nur selbst bei und kannst ihn wieder verlassen.</li>
    <li><strong>Administratoren</strong> sehen in der Anwendung Name, E-Mail-Adresse, Registrierungsdatum, letzte Anmeldung und die Zahl deiner Bücher je Status, nicht aber deine einzelnen Bücher. Wer den Server betreibt, hat technisch Zugriff auf die Datenbank und nutzt ihn nur für Betrieb, Sicherung und Fehlersuche.</li>
    <li><strong>Cover-Bilder</strong> sind über ihre Adresse ohne Anmeldung abrufbar. Lade deshalb keine privaten Fotos als Cover hoch.</li>
</ul>

<h2>6. Buchsuche bei externen Diensten</h2>
<p>Suchst du ein Buch oder aktualisierst du Buchdaten, fragt der Server externe Buchdatenbanken ab. Er übermittelt dabei den Suchbegriff, die ISBN oder die Kennung des Buches und gegebenenfalls die Sprache, aber weder deinen Namen noch deine E-Mail-Adresse oder IP-Adresse. Abgefragt werden:</p>
<ul>
    <li>Deutsche Nationalbibliothek, Deutschland</li>
    <li>Open Library (Internet Archive), USA</li>
    <li>BookBrainz (MetaBrainz Foundation), USA</li>
    @if($usesGoogleBooks)<li>Google Books (Google Ireland Limited, Irland, und Google LLC, USA)</li>@endif
    @if($usesBigBook)<li>Big Book API (bigbookapi.com)</li>@endif
    <li>Amazon, nur wenn du eine Amazon-Adresse eingibst oder Daten von dort abrufst</li>
</ul>
<p>Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO, weil die Suche eine von dir angeforderte Funktion ist.</p>

<h3>Cover-Bilder von externen Servern</h3>
<p>Übernommene Cover speichert die Anwendung in der Regel auf dem eigenen Server. In den Suchergebnissen, beim Abgleich von Buchdaten, bei den Vorschlägen für fehlende Cover und bei Büchern ohne gespeichertes Cover lädt dein Browser das Bild aber direkt beim jeweiligen Anbieter, zum Beispiel bei Open Library (Internet Archive){{ $usesGoogleBooks ? ' oder Google' : '' }}. Dieser Anbieter erhält dabei deine IP-Adresse, Angaben zu deinem Browser und die Adresse dieser Website und kann eigene Cookies setzen. Darauf haben wir keinen Einfluss.</p>
<p>Rechtsgrundlage ist Art. 6 Abs. 1 lit. f DSGVO. Das berechtigte Interesse ist, dass du die richtige Ausgabe am Cover erkennst.</p>
<p>Dabei können Daten in die USA gelangen. @if($usesGoogleBooks)Für Google LLC gilt der Angemessenheitsbeschluss der EU-Kommission zum EU-US Data Privacy Framework (Art. 45 DSGVO). @endif Für das Internet Archive ist uns keine solche Zertifizierung bekannt; die Übermittlung ist nur nötig, um die von dir ausgelöste Suche anzuzeigen (Art. 49 Abs. 1 lit. b DSGVO).</p>

@if($usesMail)
<h2>7. E-Mails</h2>
<p>Die Anwendung verschickt E-Mails nur, um deine E-Mail-Adresse bei der Registrierung oder bei einer Änderung zu bestätigen, und wenn du einen Anmeldelink anforderst.@if($invitationOnly) Dazu kommen Einladungen (Abschnitt 3).@endif Dabei verarbeitet unser E-Mail-Anbieter deine E-Mail-Adresse und den Inhalt der Nachricht.@if($legal['legal_mail_provider'] !== '') Anbieter:@endif</p>
@if($legal['legal_mail_provider'] !== '')
<p>@include('legal.partials.value', ['value' => $legal['legal_mail_provider']])</p>
@endif
<p>Rechtsgrundlage ist Art. 6 Abs. 1 lit. b DSGVO.</p>
@endif

<h2>{{ $usesMail ? 8 : 7 }}. Cookies</h2>
<p>Die Anwendung setzt nur Cookies, die für ihren Betrieb nötig sind:</p>
<ul>
    <li><code>{{ $sessionCookie }}</code>: hält deine Sitzung und merkt sich die Sprache, die du auf der Startseite wählst, läuft nach {{ $sessionMinutes }} Minuten ohne Aktivität ab</li>
    <li><code>XSRF-TOKEN</code>: schützt Formulare vor Missbrauch, läuft nach {{ $sessionMinutes }} Minuten ohne Aktivität ab</li>
    <li><code>remember_web_…</code>: hält dich angemeldet, bis zu 400 Tage. Es wird bei der Anmeldung mit Passkey oder E-Mail-Link gesetzt und bei der Anmeldung mit Passwort nur, wenn du „Angemeldet bleiben“ wählst. Beim Abmelden wird es gelöscht.</li>
</ul>
<p>Eine Einwilligung ist dafür nicht nötig (§ 25 Abs. 2 Nr. 2 TDDDG). Rechtsgrundlage für die weitere Verarbeitung ist Art. 6 Abs. 1 lit. b DSGVO.</p>

<h2>{{ $usesMail ? 9 : 8 }}. Speicherdauer und Löschung</h2>
<p>Deine Daten bleiben gespeichert, bis du sie löschst oder dein Konto gelöscht wird. Einzelne Bücher, Tags und Leseziele löschst du selbst. Auch dein Konto löschst du selbst: Einstellungen → Datenverwaltung → Konto löschen. Kennst du dein Passwort nicht mehr, genügt eine formlose E-Mail an die oben genannte Adresse. Mit dem Konto werden auch deine Bibliothek und deine gespeicherten Cover gelöscht. Gehört dir ein Buchclub, wird er ebenfalls aufgelöst.</p>
<p>In Sicherungskopien können gelöschte Daten noch enthalten sein, bis die jeweilige Kopie überschrieben wird.</p>

<h2>{{ $usesMail ? 10 : 9 }}. Deine Rechte</h2>
<p>Du hast das Recht auf Auskunft (Art. 15 DSGVO), Berichtigung (Art. 16), Löschung (Art. 17), Einschränkung der Verarbeitung (Art. 18) und Datenübertragbarkeit (Art. 20). Deine Bibliothek kannst du jederzeit selbst als ZIP-Datei exportieren. Für alles andere genügt eine E-Mail an die oben genannte Adresse.</p>
<p><strong>Widerspruchsrecht (Art. 21 DSGVO): Du kannst aus Gründen, die sich aus deiner besonderen Situation ergeben, jederzeit der Verarbeitung widersprechen, die auf Art. 6 Abs. 1 lit. f DSGVO beruht.</strong></p>
<p>Außerdem kannst du dich bei einer Datenschutz-Aufsichtsbehörde beschweren (Art. 77 DSGVO), zum Beispiel an deinem Wohnort oder am Sitz des Verantwortlichen.</p>
<p>Eine automatisierte Entscheidungsfindung einschließlich Profiling nach Art. 22 DSGVO findet nicht statt.</p>
