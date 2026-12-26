<p>
    @include('legal.partials.value', ['value' => $legal['legal_name']])<br>
    @include('legal.partials.value', ['value' => $legal['legal_address']])
</p>
<p>
    {{ $language === 'de' ? 'E-Mail' : 'Email' }}:
    @if($legal['legal_email'] !== '')<a href="mailto:{{ $legal['legal_email'] }}">{{ $legal['legal_email'] }}</a>@else @include('legal.partials.value', ['value' => '']) @endif
    @if($legal['legal_phone'] !== '')
        <br>{{ $language === 'de' ? 'Telefon' : 'Phone' }}: <a href="tel:{{ preg_replace('/[^\d+]/', '', $legal['legal_phone']) }}">{{ $legal['legal_phone'] }}</a>
    @endif
</p>
