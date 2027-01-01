{{-- Translation of legal/de/terms.blade.php. Keep both in step with each other and with the code. --}}
<h1>Terms of use</h1>
<p>Last updated: January 2027. This is a translation; the <a href="{{ route('legal.terms', ['lang' => 'de']) }}" hreflang="de">German version</a> is authoritative.</p>

<h2>1. Provider and scope</h2>
<p>These terms apply to your Leafmark account on this website. The provider is:</p>
@include('legal.partials.operator')
<p>The source code of Leafmark has its own licence, the GNU Affero General Public License v3.0.</p>

<h2>2. What Leafmark offers</h2>
<p>Leafmark lets you manage your books and reading progress. It is free of charge; there is no subscription and there are no paid features.</p>
<p>We run Leafmark on a non-profit basis and cannot promise that it is available at all times. Some book data and covers come from other services and may contain errors. If your data matters to you, export your library as a ZIP file from time to time (Settings → Data Management).</p>

<h2>3. Account and minimum age</h2>
<ul>
@if($invitationOnly)
    <li>You only get an account with an invitation. There is no entitlement to one. The invitation link is meant for you personally, do not pass it on. Only invite people to your book club who agree to it.</li>
@endif
    <li>You must be <strong>at least 13 years old</strong> to create an account. If you are under 18, you need the permission of your parents or legal guardians.</li>
    <li>If we learn that an account belongs to a child under 13, we delete it. Parents can write to the address above.</li>
    <li>Use an email address that belongs to you and keep your sign-in details secret.</li>
</ul>

<h2>4. Your content and fair use</h2>
<p>What you enter remains yours. We store and display it only as far as Leafmark's features require. You may not:</p>
<ul>
    <li>upload images you do not have the necessary rights to, or store unlawful content</li>
    <li>access other users' data or bypass security measures</li>
    <li>put so much automated load on Leafmark that others can no longer use it normally</li>
</ul>

<h2>5. Ending your use</h2>
<p><strong>You can delete your account yourself at any time and without notice:</strong> Settings → Data Management → Delete account. An informal email to the address above is also enough.</p>
<p>We can terminate your account by email with 30 days' notice, for example if we discontinue Leafmark. During this time you can export your library. No notice period applies to serious breaches of these terms or to accounts of children under 13.</p>

<h2>6. Liability</h2>
<p>We are liable without limitation for intent and gross negligence, for injury to life, body or health, and under the German Product Liability Act.</p>
<p>In cases of simple negligence, we are liable only if we breach an obligation that is essential for using the service and that you may rely on. Liability is then limited to the foreseeable, typical damage. Any further liability is excluded.</p>

<h2>7. Final provisions</h2>
<p>German law applies. If you live in another country, the mandatory consumer protection rules of that country remain in effect. If one provision is invalid, the others continue to apply.</p>
<p>The <a href="{{ route('legal.privacy', ['lang' => 'en']) }}">privacy policy</a> explains how we handle your data.</p>
