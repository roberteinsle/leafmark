@extends('layouts.app')

@section('title', $page === 'imprint' ? __('app.legal.imprint', locale: $language) : __('app.legal.privacy', locale: $language))

@section('head')
    {{-- Contains the operator's postal address: keep it out of search engines --}}
    <meta name="robots" content="noindex">
@endsection

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-0">
    @unless($published)
        <p class="mb-6 rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-800" role="status">{{ __('app.legal.preview') }}</p>
    @endunless

    <nav class="mb-4 flex gap-4 text-sm" aria-label="Sprache / Language">
        @foreach(['de' => 'Deutsch', 'en' => 'English'] as $code => $label)
            <a href="{{ route('legal.'.$page, ['lang' => $code]) }}" lang="{{ $code }}" hreflang="{{ $code }}"
               @if($code === $language) aria-current="page" @endif
               class="inline-flex items-center min-h-[44px] {{ $code === $language ? 'font-semibold text-gray-900' : 'text-indigo-600 hover:underline' }}">{{ $label }}</a>
        @endforeach
    </nav>

    <article class="legal-text bg-white rounded-lg shadow p-6 sm:p-8" lang="{{ $language }}">
        @include("legal.$language.$page")
    </article>
</div>
@endsection
