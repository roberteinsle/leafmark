{{-- Operator detail with line breaks; a visible gap while it is missing (admin preview only) --}}
@if(($value ?? '') !== ''){!! nl2br(e($value)) !!}@else<mark>[{{ __('app.legal.missing', locale: $language) }}]</mark>@endif
