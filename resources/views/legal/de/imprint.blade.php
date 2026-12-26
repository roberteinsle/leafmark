<h1>Impressum</h1>

<h2>Angaben gemäß § 5 DDG</h2>
@include('legal.partials.operator')

@if($legal['legal_additional'] !== '')
<h2>Weitere Angaben</h2>
<p>@include('legal.partials.value', ['value' => $legal['legal_additional']])</p>
@endif

<h2>Datenschutz</h2>
<p>Wie diese Anwendung mit personenbezogenen Daten umgeht, steht in der <a href="{{ route('legal.privacy', ['lang' => 'de']) }}">Datenschutzerklärung</a>.</p>
