@extends('layouts.app')

@section('title', __('app.covers.title'))

@section('content')
@php
    $config = [
        'nextUrl' => route('covers.missing.next'),
        'storeUrl' => route('covers.missing.store'),
        'since' => $since,
        'total' => $missingCount,
        'messages' => [
            'throttled' => __('app.covers.throttled'),
            'failed' => __('app.covers.failed'),
        ],
    ];
@endphp
<div class="px-4 max-w-4xl mx-auto">
    <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ __('app.covers.title') }}</h1>

    @if($missingCount === 0)
        <div class="bg-white rounded-lg shadow p-8 text-center mt-6">
            <p class="text-gray-700 mb-4">{{ __('app.covers.all_done') }}</p>
            <a href="{{ route('books.index') }}" class="text-indigo-600 hover:text-indigo-700 font-medium">{{ __('app.covers.back') }}</a>
        </div>
    @else
    <p class="text-gray-600 mb-6">{{ __('app.covers.intro') }}</p>

    <div x-data="missingCovers({{ Js::from($config) }})" x-cloak class="bg-white rounded-lg shadow p-4 sm:p-6">
        <div x-show="!finished" class="mb-5">
            <p class="text-sm text-gray-600 mb-2"
               x-text="@js(__('app.covers.progress')).replace(':current', Math.min(done + 1, total)).replace(':total', total)"></p>
            <div class="w-full bg-gray-200 rounded-full h-2">
                <div class="bg-indigo-600 h-2 rounded-full transition-all" :style="`width: ${Math.min(done / total, 1) * 100}%`"></div>
            </div>
        </div>

        <div role="status" aria-live="polite">
            <p x-show="loading" class="text-gray-600">{{ __('app.covers.loading') }}</p>

            <div x-show="finished" class="py-8 text-center">
                <p class="text-lg text-gray-900 mb-4" x-text="@js(__('app.covers.finished')).replace(':count', found)"></p>
                <a href="{{ route('books.index') }}" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-lg">{{ __('app.covers.back') }}</a>
            </div>
        </div>

        {{-- Platzhalter in der Form der Vorschläge, weil die Buchquellen einige Sekunden brauchen können --}}
        <div x-show="loading" aria-hidden="true" class="animate-pulse motion-reduce:animate-none">
            <div class="mt-4 h-6 w-2/3 rounded bg-gray-200"></div>
            <div class="mt-2 h-4 w-1/3 rounded bg-gray-200"></div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 my-5">
                @for($i = 0; $i < 4; $i++)
                <div class="rounded-lg border-2 border-gray-200 p-2">
                    <div class="h-48 rounded bg-gray-200"></div>
                    <div class="mt-2 h-4 rounded bg-gray-200"></div>
                    <div class="mt-2 h-3 w-1/2 rounded bg-gray-200"></div>
                </div>
                @endfor
            </div>
        </div>

        <div x-show="error" role="alert" class="mb-4 bg-red-50 border border-red-200 text-red-800 text-sm rounded-lg p-3 flex flex-wrap items-center justify-between gap-3">
            <span x-text="error"></span>
            <button type="button" x-show="!current && !loading" @click="advance()" class="font-medium underline">{{ __('app.covers.retry') }}</button>
        </div>

        <template x-if="current">
            <div>
                <h2 class="text-xl font-semibold text-gray-900 break-words" x-text="current.book.title"></h2>
                <p class="text-gray-700" x-text="current.book.author"></p>
                <p class="text-sm text-gray-500" x-text="current.book.details"></p>

                <p x-show="current.notice" x-text="current.notice" class="mt-3 bg-yellow-50 border border-yellow-200 text-yellow-800 text-sm rounded-lg p-3"></p>

                <p x-show="current.candidates.length === 0" class="py-10 text-center text-gray-500">{{ __('app.covers.none') }}</p>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 my-5">
                    <template x-for="candidate in current.candidates" :key="candidate.url">
                        <button type="button" x-data="{ shown: false }" @click="choose(candidate.url)" :disabled="saving !== null"
                                :aria-label="`{{ __('app.covers.use') }}: ${candidate.title ?? ''}`"
                                class="text-left rounded-lg border-2 border-gray-200 hover:border-indigo-600 focus-visible:border-indigo-600 focus:outline-none p-2 disabled:opacity-50 transition-colors"
                                :class="saving === candidate.url && 'border-indigo-600'">
                            <img :src="candidate.url" alt="" class="w-full h-48 object-contain rounded"
                                 :class="shown ? 'bg-gray-50' : 'bg-gray-200 animate-pulse motion-reduce:animate-none'"
                                 x-on:error="drop(candidate)" x-on:load="shown = true; $el.naturalWidth < 20 && drop(candidate)">
                            <span class="block mt-2 text-sm font-medium text-gray-900 line-clamp-2" x-text="candidate.title"></span>
                            <span class="block text-xs text-gray-500 line-clamp-2" x-text="[candidate.publisher, candidate.year].filter(Boolean).join(' · ')"></span>
                            <span class="block text-xs text-gray-500" x-text="@js(['google' => __('app.books.source_names.google'), 'openlibrary' => __('app.books.source_names.openlibrary')])[candidate.source]"></span>
                            <span class="block mt-2 text-sm font-medium text-indigo-600"
                                  x-text="saving === candidate.url ? @js(__('app.covers.saving')) : @js(__('app.covers.use'))"></span>
                        </button>
                    </template>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-6">
                    <button type="button" @click="choose(null)" :disabled="saving !== null"
                            class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-medium py-3 px-6 rounded-lg disabled:opacity-50">
                        {{ __('app.covers.skip') }}
                    </button>
                    <a :href="current.book.edit_url" target="_blank" rel="noopener" class="text-center text-sm font-medium text-indigo-600 hover:text-indigo-700">{{ __('app.covers.upload') }}</a>
                </div>
            </div>
        </template>
    </div>
    @endif
</div>
@endsection
