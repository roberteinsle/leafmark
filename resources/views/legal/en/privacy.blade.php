{{-- Translation of legal/de/privacy.blade.php. Keep both in step with each other and with the code. --}}
<h1>Privacy policy</h1>
<p>Last updated: January 2027. This is a translation; the <a href="{{ route('legal.privacy', ['lang' => 'de']) }}" hreflang="de">German version</a> is authoritative.</p>
<p>Leafmark is a web app for managing your books and reading progress. This page explains which personal data it processes. @if($usesCloudflareAnalytics)There is no advertising and no tracking of individuals, only visitor statistics without cookies (section 2).@else There is no advertising, no analytics service and no tracking.@endif</p>

<h2>1. Controller</h2>
@include('legal.partials.operator')

<h2>2. Hosting and server logs</h2>
<p>The application and its database run here:</p>
<p>@include('legal.partials.value', ['value' => $legal['legal_hosting']])</p>
<p>With every request, the server processes data that is technically necessary: IP address, date and time, requested address, status code, amount of data transferred, previously visited page and browser details. The application also logs errors and individual actions such as deleting a book, in some cases with the internal number of your account. The logs serve the secure and stable operation of the application. They are not used to follow your behaviour and are continuously overwritten once they reach their maximum size.</p>
<p>To prevent abuse, the application limits the number of sign-in and registration attempts and of requests for an invitation. For this it briefly stores a counter derived from the IP address and, where applicable, the email address.</p>
<p>The legal basis is Art. 6(1)(f) GDPR. The legitimate interest is the secure operation of the application.</p>

@if($usesCloudflareAnalytics)
<h3>Visitor statistics</h3>
<p>This website uses Cloudflare Web Analytics by Cloudflare, Inc., 101 Townsend St, San Francisco, CA 94107, USA. <strong>The statistics are switched off for visitors from the EU: the script is not loaded for them.</strong></p>
<p>For all other visitors, a script records which page was opened, which page the visit came from, how fast the page loaded and which browser and operating system were used. The IP address is transmitted in the process but, according to Cloudflare, not stored. The script sets no cookies, stores nothing in the browser and does not recognise individuals. Cloudflare makes the reports available for up to six months.</p>
<p>The statistics help to make the website faster and more reliable. This is the legitimate interest under Art. 6(1)(f) GDPR. Cloudflare is certified under the EU-US Data Privacy Framework (Art. 45 GDPR).</p>
@endif

<h2>3. Account and sign-in</h2>
<p>For your account, the application stores:</p>
<ul>
    <li>name, email address, language (taken from your browser settings at registration, can be changed later), time of registration and of the last sign-in</li>
    <li>your password, only as an irreversible hash</li>
    <li>for two-factor authentication, the key and the recovery codes, encrypted</li>
    <li>for passkeys, the public key, its identifier, the name you gave it and when it was last used; biometric data such as your fingerprint or face never leaves your device</li>
    <li>for sign-in by email link, the hash of a one-time code that is valid for 15 minutes</li>
</ul>
<p>Name, email address and password are required to register. Without them you cannot create an account. The legal basis is Art. 6(1)(b) GDPR (user agreement).</p>
<p>Leafmark is intended for people aged 13 and over. We do not ask for your age and do not store it. If we learn that an account belongs to a child under 13, we delete it.</p>

@if($invitationOnly)
<h3>Invitations</h3>
<p>Accounts are only created by invitation here. When you request one, we store your first and last name, email address, language, the time, your text about how you know us, and your phone number if you choose to give it. First we send you an email to confirm your address. Only then do administrators see the request. They are notified by email, and that message contains your name. You get a second email confirming that we received the request. We use the details only to decide on the request and to reach you if we have questions.</p>
<p>When members invite you to their book club, they give us your email address. We use it only for this invitation. The email names the person inviting you and the book club. The person who invited you sees the address until the invitation expires or is accepted.</p>
<p>The confirmation link and the invitation link are each valid for {{ \App\Models\Invitation::LIFETIME_DAYS }} days, and only their hashes are stored. If you do not confirm your address, we delete the request once the link has expired. When you create an account, we delete the details of the request immediately. We delete declined requests {{ \App\Models\Invitation::RETENTION_DAYS }} days after the decision and unused invitations {{ \App\Models\Invitation::RETENTION_DAYS }} days after they expire. Confirmed requests are stored until a decision is made. Administrators can also delete requests earlier. To withdraw your request, an email to the address above is enough.</p>
<p>The legal basis for your request is Art. 6(1)(b) GDPR (steps at your request before a user agreement). For invitations to a book club it is Art. 6(1)(f) GDPR. The legitimate interest is that members can bring in friends and family.</p>
@endif

<h2>4. Your library</h2>
<p>The application stores what you enter or import: books with status, reading progress and dates, ratings and reviews, purchase details, tags, series, covers, reading goals, display settings and a log of your imports with file names. Uploaded import files are deleted when the import is completed or cancelled. If an import fails or you close the page before it finishes, the file may be kept longer.</p>
<p>The legal basis is Art. 6(1)(b) GDPR.</p>

<h2>5. Who can see your data</h2>
<ul>
    <li><strong>Other users</strong> cannot see your data as long as you are not in a book club.</li>
    <li><strong>Members of your book club</strong> see your name, your email address, the number of your books and the book you are currently reading, with cover and progress. You only join a book club yourself, and you can leave it again.</li>
    <li><strong>Administrators</strong> see your name, email address, registration date, last sign-in and the number of your books per status in the application, but not your individual books. Whoever runs the server has technical access to the database and uses it only for operation, backups and troubleshooting.</li>
    <li><strong>Cover images</strong> can be opened through their address without signing in. Please do not upload private photos as covers.</li>
</ul>

<h2>6. Book search with external services</h2>
<p>When you search for a book or refresh book data, the server queries external book databases. It sends the search term, the ISBN or the book's identifier and, where applicable, the language, but not your name, email address or IP address. These services are queried:</p>
<ul>
    <li>Deutsche Nationalbibliothek (German National Library), Germany</li>
    <li>Open Library (Internet Archive), USA</li>
    <li>BookBrainz (MetaBrainz Foundation), USA</li>
    @if($usesGoogleBooks)<li>Google Books (Google Ireland Limited, Ireland, and Google LLC, USA)</li>@endif
    @if($usesBigBook)<li>Big Book API (bigbookapi.com)</li>@endif
    <li>Amazon, only when you enter an Amazon address or fetch data from there</li>
</ul>
<p>The legal basis is Art. 6(1)(b) GDPR, because the search is a function you request.</p>

<h3>Cover images from external servers</h3>
<p>The application usually stores the covers of books you add on its own server. In search results, when comparing book data, in the suggestions for missing covers and for books without a stored cover, however, your browser loads the image directly from the respective provider, for example Open Library (Internet Archive){{ $usesGoogleBooks ? ' or Google' : '' }}. That provider then receives your IP address, browser details and the address of this website, and may set its own cookies. We have no influence on this.</p>
<p>The legal basis is Art. 6(1)(f) GDPR. The legitimate interest is that you can recognise the right edition by its cover.</p>
<p>Data may be transferred to the USA in the process. @if($usesGoogleBooks)Google LLC is covered by the European Commission's adequacy decision on the EU-US Data Privacy Framework (Art. 45 GDPR). @endif We are not aware of such a certification for the Internet Archive; the transfer is only needed to display the search you started (Art. 49(1)(b) GDPR).</p>

@if($usesMail)
<h2>7. Emails</h2>
<p>The application only sends emails to confirm your email address when you register or change it, and when you request a sign-in link.@if($invitationOnly) Invitations are sent as well (section 3).@endif Our email provider then processes your email address and the content of the message.@if($legal['legal_mail_provider'] !== '') Provider:@endif</p>
@if($legal['legal_mail_provider'] !== '')
<p>@include('legal.partials.value', ['value' => $legal['legal_mail_provider']])</p>
@endif
<p>The legal basis is Art. 6(1)(b) GDPR.</p>
@endif

<h2>{{ $usesMail ? 8 : 7 }}. Cookies</h2>
<p>The application only sets cookies that are necessary for its operation:</p>
<ul>
    <li><code>{{ $sessionCookie }}</code>: keeps your session and remembers the language you choose on the start page, expires after {{ $sessionMinutes }} minutes without activity</li>
    <li><code>XSRF-TOKEN</code>: protects forms against abuse, expires after {{ $sessionMinutes }} minutes without activity</li>
    <li><code>remember_web_…</code>: keeps you signed in for up to 400 days. It is set when you sign in with a passkey or email link, and with a password only if you choose “Remember me”. It is deleted when you sign out.</li>
</ul>
<p>No consent is required for this (section 25(2) no. 2 of the German TDDDG). The legal basis for the further processing is Art. 6(1)(b) GDPR.</p>

<h2>{{ $usesMail ? 9 : 8 }}. Storage period and deletion</h2>
<p>Your data is stored until you delete it or your account is deleted. You can delete individual books, tags and reading goals yourself. You can also delete your account yourself: Settings → Data Management → Delete account. If you no longer know your password, an informal email to the address above is enough. Your library and your stored covers are deleted with the account. If you own a book club, it is dissolved as well.</p>
<p>Backups may still contain deleted data until the respective copy is overwritten.</p>

<h2>{{ $usesMail ? 10 : 9 }}. Your rights</h2>
<p>You have the right of access (Art. 15 GDPR), rectification (Art. 16), erasure (Art. 17), restriction of processing (Art. 18) and data portability (Art. 20). You can export your library as a ZIP file yourself at any time. For everything else, an email to the address above is enough.</p>
<p><strong>Right to object (Art. 21 GDPR): you can object at any time, on grounds relating to your particular situation, to processing that is based on Art. 6(1)(f) GDPR.</strong></p>
<p>You can also lodge a complaint with a data protection supervisory authority (Art. 77 GDPR), for example where you live or where the controller is based.</p>
<p>There is no automated decision-making, including profiling, within the meaning of Art. 22 GDPR.</p>
