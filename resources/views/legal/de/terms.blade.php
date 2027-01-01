{{-- Describes what the app offers and allows. Keep it in step with the code and with legal/en. --}}
<h1>Nutzungsbedingungen</h1>
<p>Stand: Januar 2027</p>

<h2>1. Anbieter und Geltung</h2>
<p>Diese Bedingungen gelten für dein Konto bei Leafmark auf dieser Website. Anbieter ist:</p>
@include('legal.partials.operator')
<p>Für den Quellcode von Leafmark gilt eine eigene Lizenz, die GNU Affero General Public License v3.0.</p>

<h2>2. Was Leafmark bietet</h2>
<p>Mit Leafmark verwaltest du deine Bücher und deinen Lesefortschritt. Die Nutzung ist kostenlos, es gibt kein Abo und keine kostenpflichtigen Funktionen.</p>
<p>Wir betreiben Leafmark ohne Gewinnabsicht und können nicht zusagen, dass es jederzeit erreichbar ist. Buchdaten und Cover stammen zum Teil von anderen Diensten und können Fehler enthalten. Exportiere deine Bibliothek ab und zu als ZIP-Datei (Einstellungen → Datenverwaltung), wenn dir die Daten wichtig sind.</p>

<h2>3. Konto und Mindestalter</h2>
<ul>
@if($invitationOnly)
    <li>Ein Konto bekommst du nur mit einer Einladung. Einen Anspruch darauf gibt es nicht. Der Einladungslink ist für dich persönlich bestimmt, gib ihn nicht weiter. Lade nur Personen in deinen Buchclub ein, die damit einverstanden sind.</li>
@endif
    <li>Du musst <strong>mindestens 13 Jahre</strong> alt sein, um ein Konto anzulegen. Bist du noch nicht 18, brauchst du die Erlaubnis deiner Eltern oder Sorgeberechtigten.</li>
    <li>Erfahren wir, dass ein Konto einem Kind unter 13 gehört, löschen wir es. Eltern können sich dafür an die oben genannte Adresse wenden.</li>
    <li>Gib eine E-Mail-Adresse an, die dir gehört, und halte deine Zugangsdaten geheim.</li>
</ul>

<h2>4. Deine Inhalte und faire Nutzung</h2>
<p>Was du einträgst, bleibt deins. Wir speichern und zeigen es nur, soweit es für die Funktionen von Leafmark nötig ist. Nicht erlaubt ist:</p>
<ul>
    <li>Bilder hochzuladen, an denen du nicht die nötigen Rechte hast, oder rechtswidrige Inhalte zu speichern</li>
    <li>auf Daten anderer Nutzer zuzugreifen oder Schutzmaßnahmen zu umgehen</li>
    <li>Leafmark automatisiert so stark zu belasten, dass andere es nicht mehr normal nutzen können</li>
</ul>

<h2>5. Ende der Nutzung</h2>
<p><strong>Du kannst dein Konto jederzeit und ohne Frist selbst löschen:</strong> Einstellungen → Datenverwaltung → Konto löschen. Eine formlose E-Mail an die oben genannte Adresse genügt auch.</p>
<p>Wir können dein Konto mit einer Frist von 30 Tagen per E-Mail kündigen, zum Beispiel wenn wir Leafmark einstellen. In dieser Zeit kannst du deine Bibliothek exportieren. Bei einem schweren Verstoß gegen diese Bedingungen und bei Konten von Kindern unter 13 gilt keine Frist.</p>

<h2>6. Haftung</h2>
<p>Wir haften unbeschränkt bei Vorsatz und grober Fahrlässigkeit, bei Verletzung von Leben, Körper oder Gesundheit und nach dem Produkthaftungsgesetz.</p>
<p>Bei einfacher Fahrlässigkeit haften wir nur, wenn wir eine Pflicht verletzen, die für die Nutzung wesentlich ist und auf deren Einhaltung du vertrauen darfst. Die Haftung ist dann auf den vorhersehbaren, typischen Schaden begrenzt. Im Übrigen ist sie ausgeschlossen.</p>

<h2>7. Schlussbestimmungen</h2>
<p>Es gilt deutsches Recht. Lebst du in einem anderen Land, bleiben die zwingenden Verbraucherschutzregeln dieses Landes bestehen. Ist eine Regelung unwirksam, gelten die übrigen weiter.</p>
<p>Wie wir mit deinen Daten umgehen, steht in der <a href="{{ route('legal.privacy', ['lang' => 'de']) }}">Datenschutzerklärung</a>.</p>
