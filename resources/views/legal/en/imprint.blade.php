<h1>Legal notice (Impressum)</h1>

<h2>Information according to section 5 of the German Digital Services Act (DDG)</h2>
@include('legal.partials.operator')

@if($legal['legal_additional'] !== '')
<h2>Additional details</h2>
<p>@include('legal.partials.value', ['value' => $legal['legal_additional']])</p>
@endif

<h2>Privacy</h2>
<p>The <a href="{{ route('legal.privacy', ['lang' => 'en']) }}">privacy policy</a> explains how this application handles personal data.</p>
