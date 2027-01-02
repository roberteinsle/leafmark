@extends('layouts.app')

@section('title', __('app.books.edit_book'))

@section('content')
<div class="px-4 max-w-2xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('books.show', $book) }}" class="text-indigo-600 hover:text-indigo-700 flex items-center">
            <svg class="h-5 w-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            {{ __('app.books.back_to_book') }}
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-lg p-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-8">{{ __('app.books.edit_book') }}</h1>

        <!-- Re-import from API Section -->
        @if($book->title)
        <div class="mb-8 border-l-4 border-blue-500 bg-blue-50 p-4" x-data="{
            open: false,
            loading: null, // Quelle, die gerade abgefragt wird
            error: null,
            data: null,
            selected: [],
            applying: false,
            async fetchData(source) {
                this.loading = source;
                this.error = null;
                try {
                    const response = await fetch('{{ route('books.fetch-api-data', $book) }}?source=' + source, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });

                    // Der Server liefert auch bei Fehlern (404, 422, 429) eine übersetzte Meldung als JSON
                    const result = await response.json().catch(() => ({}));
                    if (response.ok && result.success) {
                        this.data = result;
                        this.open = true;
                    } else {
                        this.error = result.error || result.message || @js(__('app.books.api_request_failed'));
                    }
                } catch (e) {
                    this.error = @js(__('app.books.api_request_failed'));
                } finally {
                    this.loading = null;
                }
            },
            async applyChanges() {
                this.applying = true;
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '{{ route('books.refresh-from-api', $book) }}';

                // Add CSRF token
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = '{{ csrf_token() }}';
                form.appendChild(csrfInput);

                // Add source
                const sourceInput = document.createElement('input');
                sourceInput.type = 'hidden';
                sourceInput.name = 'source';
                sourceInput.value = this.data.source;
                form.appendChild(sourceInput);

                // Add selected fields
                this.selected.forEach(f => {
                    const fieldInput = document.createElement('input');
                    fieldInput.type = 'hidden';
                    fieldInput.name = 'fields[]';
                    fieldInput.value = f;
                    form.appendChild(fieldInput);
                });

                // Add data
                Object.keys(this.data.fetched).forEach(k => {
                    if (this.data.fetched[k]) {
                        const dataInput = document.createElement('input');
                        dataInput.type = 'hidden';
                        dataInput.name = 'data[' + k + ']';
                        dataInput.value = this.data.fetched[k];
                        form.appendChild(dataInput);
                    }
                });

                const cover = this.selected.includes('cover_url') && await window.fetchCoverFile(this.data.fetched.cover_url);
                if (cover) {
                    const files = new DataTransfer();
                    files.items.add(cover);
                    const fileInput = document.createElement('input');
                    fileInput.type = 'file';
                    fileInput.name = 'cover_file';
                    fileInput.files = files.files;
                    fileInput.hidden = true;
                    form.enctype = 'multipart/form-data';
                    form.appendChild(fileInput);
                }

                document.body.appendChild(form);
                form.submit();
            }
        }" @pageshow.window="if ($event.persisted) applying = false">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-2">
                <h3 class="font-semibold text-blue-900">{{ __('app.books.refresh_from_api') }}</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach(['google' => 'Google Books', 'bigbook' => 'Big Book', 'openlibrary' => 'Open Library', 'dnb' => 'DNB'] as $source => $name)
                    <button type="button" @click="fetchData('{{ $source }}')" :disabled="loading !== null" class="text-sm bg-blue-600 hover:bg-blue-700 text-white px-3 py-3 sm:py-1 rounded disabled:opacity-50">
                        <span x-show="loading === '{{ $source }}'" x-cloak class="inline-block h-3 w-3 mr-1 rounded-full border-2 border-current border-t-transparent animate-spin motion-reduce:animate-none"></span>
                        <span role="status" x-text="loading === '{{ $source }}' ? @js(__('app.progress.fetching')) : '{{ $name }}'">{{ $name }}</span>
                    </button>
                    @endforeach
                </div>
            </div>
            <div role="alert">
                <p x-show="error" x-text="error" x-cloak class="my-3 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded text-sm"></p>
            </div>
            <p class="text-sm text-blue-700" x-show="!open">{{ __('app.books.refresh_hint') }}</p>
            <div x-show="open" class="mt-4 space-y-2" x-cloak>
                <template x-for="(field, key) in data?.fetched" :key="key">
                    <div x-show="field && field !== data.current[key]">
                        <!-- Special display for cover_url with image preview -->
                        <label x-show="key === 'cover_url'" class="flex items-start gap-2 p-2 bg-white rounded">
                            <input type="checkbox" :value="key" x-model="selected" class="mt-1">
                            <div class="flex-1">
                                <strong class="text-sm capitalize">{{ __('app.books.cover_image_label') }}:</strong>
                                <div class="flex gap-4 mt-2">
                                    <div class="text-center" x-show="data.current[key]">
                                        <div class="text-xs text-gray-600 mb-1">{{ __('app.books.current_label') }}</div>
                                        <img :src="data.current[key] || ''" alt="Current cover" class="w-20 h-28 object-cover rounded border">
                                    </div>
                                    <div class="flex items-center" x-show="data.current[key]">
                                        <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                                        </svg>
                                    </div>
                                    <div class="text-center">
                                        <div class="text-xs text-green-600 font-medium mb-1">{{ __('app.books.new_from_api') }}</div>
                                        <img :src="field" alt="New cover" class="w-20 h-28 object-cover rounded border border-green-500">
                                    </div>
                                </div>
                            </div>
                        </label>

                        <!-- Regular text fields -->
                        <label x-show="key !== 'cover_url'" class="flex items-start gap-2 p-2 bg-white rounded">
                            <input type="checkbox" :value="key" x-model="selected" class="mt-1">
                            <div class="flex-1 text-sm">
                                <strong x-text="key" class="capitalize"></strong>:
                                <div class="text-gray-600"><s x-text="data.current[key]"></s> → <span class="text-green-600" x-text="field"></span></div>
                            </div>
                        </label>
                    </div>
                </template>
                <button type="button" @click="applyChanges()" :disabled="selected.length === 0 || applying" class="w-full bg-green-600 hover:bg-green-700 text-white py-2 rounded disabled:opacity-50"
                        x-text="applying ? @js(__('app.progress.saving')) : @js(__('app.books.apply_changes'))">{{ __('app.books.apply_changes') }}</button>
            </div>
        </div>
        @endif

        <!-- Separate form for deleting cover (must be outside main form) -->
        @if($book->local_cover_path)
        <form id="delete-cover-form" action="{{ route('books.delete-cover', $book) }}" method="POST" style="display: none;">
            @csrf
            @method('DELETE')
        </form>
        @endif

        <form method="POST" action="{{ route('books.update', $book) }}" data-busy="{{ __('app.progress.saving') }}" enctype="multipart/form-data" class="space-y-8" data-warn-unsaved>
            @csrf
            @method('PUT')

            {{-- Ohne Cover (oder wenn das externe Bild nicht lädt) bleibt die Stelle leer, damit nichts wie ein Cover aussieht --}}
            @if($book->cover_image)
            <img id="current-cover" src="{{ $book->cover_image }}" alt="{{ __('app.books.cover_image_label') }}: {{ $book->title }}"
                 onerror="this.remove()"
                 class="h-48 w-auto max-w-full object-contain rounded shadow">
            @endif

            <section aria-labelledby="section-book" class="space-y-6">
            <h2 id="section-book" class="text-xl font-semibold text-gray-900">{{ __('app.books.section_book') }}</h2>

            <div>
                <label for="title" class="block text-sm font-medium text-gray-700">{{ __('app.books.title_label') }} *</label>
                <input type="text" name="title" id="title" required value="{{ old('title', $book->title) }}"
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('title') border-red-500 @enderror"
                       @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                @include('partials.field-error', ['name' => 'title'])
            </div>

            <div>
                <label for="author" class="block text-sm font-medium text-gray-700">{{ __('app.books.author') }}</label>
                <input type="text" name="author" id="author" value="{{ old('author', $book->author) }}"
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('author') border-red-500 @enderror"
                       @error('author') aria-invalid="true" aria-describedby="author-error" @enderror>
                @include('partials.field-error', ['name' => 'author'])
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="series" class="block text-sm font-medium text-gray-700">{{ __('app.books.series') }}</label>
                    <input type="text" name="series" id="series" value="{{ old('series', $book->series) }}"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('series') border-red-500 @enderror"
                           @error('series') aria-invalid="true" aria-describedby="series-error" @enderror>
                    @include('partials.field-error', ['name' => 'series'])
                </div>

                <div>
                    <label for="series_position" class="block text-sm font-medium text-gray-700">{{ __('app.books.series_position') }}</label>
                    <input type="number" name="series_position" id="series_position" min="1" value="{{ old('series_position', $book->series_position) }}"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('series_position') border-red-500 @enderror"
                           @error('series_position') aria-invalid="true" aria-describedby="series_position-error" @enderror>
                    @include('partials.field-error', ['name' => 'series_position'])
                </div>
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">{{ __('app.books.description') }}</label>
                <textarea name="description" id="description" rows="4"
                          class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('description') border-red-500 @enderror"
                          @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $book->description) }}</textarea>
                @include('partials.field-error', ['name' => 'description'])
            </div>
            </section>

            <section aria-labelledby="section-edition" class="space-y-6 border-t border-gray-200 pt-6">
            <h2 id="section-edition" class="text-xl font-semibold text-gray-900">{{ __('app.books.section_edition') }}</h2>

            <div>
                <label for="format" class="block text-sm font-medium text-gray-700">{{ __('app.books.format') }}</label>
                <select name="format" id="format"
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('format') border-red-500 @enderror"
                        @error('format') aria-invalid="true" aria-describedby="format-error" @enderror>
                    <option value="">{{ __('app.books.select_format') }}</option>
                    <option value="digital" {{ old('format', $book->format) === 'digital' ? 'selected' : '' }}>{{ __('app.books.format_digital') }}</option>
                    <option value="paperback" {{ old('format', $book->format) === 'paperback' ? 'selected' : '' }}>{{ __('app.books.format_paperback') }}</option>
                    <option value="hardcover" {{ old('format', $book->format) === 'hardcover' ? 'selected' : '' }}>{{ __('app.books.format_hardcover') }}</option>
                    <option value="audiobook" {{ old('format', $book->format) === 'audiobook' ? 'selected' : '' }}>{{ __('app.books.format_audiobook') }}</option>
                    <option value="magazine" {{ old('format', $book->format) === 'magazine' ? 'selected' : '' }}>{{ __('app.books.format_magazine') }}</option>
                    <option value="spiral_bound" {{ old('format', $book->format) === 'spiral_bound' ? 'selected' : '' }}>{{ __('app.books.format_spiral_bound') }}</option>
                    <option value="leather_bound" {{ old('format', $book->format) === 'leather_bound' ? 'selected' : '' }}>{{ __('app.books.format_leather_bound') }}</option>
                    <option value="journal" {{ old('format', $book->format) === 'journal' ? 'selected' : '' }}>{{ __('app.books.format_journal') }}</option>
                    <option value="comic" {{ old('format', $book->format) === 'comic' ? 'selected' : '' }}>{{ __('app.books.format_comic') }}</option>
                    <option value="graphic_novel" {{ old('format', $book->format) === 'graphic_novel' ? 'selected' : '' }}>{{ __('app.books.format_graphic_novel') }}</option>
                    <option value="manga" {{ old('format', $book->format) === 'manga' ? 'selected' : '' }}>{{ __('app.books.format_manga') }}</option>
                    <option value="box_set" {{ old('format', $book->format) === 'box_set' ? 'selected' : '' }}>{{ __('app.books.format_box_set') }}</option>
                    <option value="omnibus" {{ old('format', $book->format) === 'omnibus' ? 'selected' : '' }}>{{ __('app.books.format_omnibus') }}</option>
                    <option value="reference" {{ old('format', $book->format) === 'reference' ? 'selected' : '' }}>{{ __('app.books.format_reference') }}</option>
                    <option value="other" {{ old('format', $book->format) === 'other' ? 'selected' : '' }}>{{ __('app.books.format_other') }}</option>
                </select>
                @include('partials.field-error', ['name' => 'format'])
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="isbn" class="block text-sm font-medium text-gray-700">{{ __('app.books.isbn') }}</label>
                    <input type="text" name="isbn" id="isbn" value="{{ old('isbn', $book->isbn) }}"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('isbn') border-red-500 @enderror"
                           @error('isbn') aria-invalid="true" aria-describedby="isbn-error" @enderror>
                    @include('partials.field-error', ['name' => 'isbn'])
                </div>

                <div>
                    <label for="isbn13" class="block text-sm font-medium text-gray-700">{{ __('app.books.isbn13') }}</label>
                    <input type="text" name="isbn13" id="isbn13" value="{{ old('isbn13', $book->isbn13) }}"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('isbn13') border-red-500 @enderror"
                           @error('isbn13') aria-invalid="true" aria-describedby="isbn13-error" @enderror>
                    @include('partials.field-error', ['name' => 'isbn13'])
                </div>
            </div>

            <div>
                <label for="publisher" class="block text-sm font-medium text-gray-700">{{ __('app.books.publisher') }}</label>
                <input type="text" name="publisher" id="publisher" value="{{ old('publisher', $book->publisher) }}"
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('publisher') border-red-500 @enderror"
                       @error('publisher') aria-invalid="true" aria-describedby="publisher-error" @enderror>
                @include('partials.field-error', ['name' => 'publisher'])
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="published_date" class="block text-sm font-medium text-gray-700">{{ __('app.books.published_date') }}</label>
                    <input type="date" name="published_date" id="published_date" value="{{ old('published_date', $book->published_date ? $book->published_date->format('Y-m-d') : '') }}"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('published_date') border-red-500 @enderror"
                           @error('published_date') aria-invalid="true" aria-describedby="published_date-error" @enderror>
                    @include('partials.field-error', ['name' => 'published_date'])
                </div>

                <div>
                    <label for="page_count" class="block text-sm font-medium text-gray-700">{{ __('app.books.page_count') }}</label>
                    <input type="number" name="page_count" id="page_count" min="0" value="{{ old('page_count', $book->page_count) }}"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('page_count') border-red-500 @enderror"
                           @error('page_count') aria-invalid="true" aria-describedby="page_count-error" @enderror>
                    @include('partials.field-error', ['name' => 'page_count'])
                </div>
            </div>

            <div>
                <label for="language" class="block text-sm font-medium text-gray-700">{{ __('app.books.language') }}</label>
                <input type="text" name="language" id="language" maxlength="10" placeholder="{{ __('app.books.language_placeholder') }}" value="{{ old('language', $book->language) }}"
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('language') border-red-500 @enderror"
                       @error('language') aria-invalid="true" aria-describedby="language-error" @enderror>
                @include('partials.field-error', ['name' => 'language'])
            </div>
            </section>

            <section aria-labelledby="section-reading" class="space-y-6 border-t border-gray-200 pt-6">
            <h2 id="section-reading" class="text-xl font-semibold text-gray-900">{{ __('app.books.section_reading') }}</h2>

            <div>
                <label for="status" class="block text-sm font-medium text-gray-700">{{ __('app.books.status') }} *</label>
                <select name="status" id="status" required
                        class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('status') border-red-500 @enderror"
                        @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                    <option value="want_to_read" {{ old('status', $book->status) === 'want_to_read' ? 'selected' : '' }}>{{ __('app.books.want_to_read') }}</option>
                    <option value="currently_reading" {{ old('status', $book->status) === 'currently_reading' ? 'selected' : '' }}>{{ __('app.books.currently_reading') }}</option>
                    <option value="read" {{ old('status', $book->status) === 'read' ? 'selected' : '' }}>{{ __('app.books.read') }}</option>
                </select>
                @include('partials.field-error', ['name' => 'status'])
            </div>

            <div>
                <label for="current_page" class="block text-sm font-medium text-gray-700">{{ __('app.books.current_page') }}</label>
                <input type="number" name="current_page" id="current_page" min="0" value="{{ old('current_page', $book->current_page) }}"
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('current_page') border-red-500 @enderror"
                       @error('current_page') aria-invalid="true" aria-describedby="current_page-error" @enderror>
                @include('partials.field-error', ['name' => 'current_page'])
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="started_at" class="block text-sm font-medium text-gray-700">{{ __('app.books.started_reading') }}</label>
                    <input type="date" name="started_at" id="started_at" value="{{ old('started_at', $book->started_at ? $book->started_at->format('Y-m-d') : '') }}"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('started_at') border-red-500 @enderror"
                           @error('started_at') aria-invalid="true" aria-describedby="started_at-error" @enderror>
                    @include('partials.field-error', ['name' => 'started_at'])
                </div>

                <div>
                    <label for="finished_at" class="block text-sm font-medium text-gray-700">{{ __('app.books.finished_reading') }}</label>
                    <input type="date" name="finished_at" id="finished_at" value="{{ old('finished_at', $book->finished_at ? $book->finished_at->format('Y-m-d') : '') }}"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('finished_at') border-red-500 @enderror"
                           @error('finished_at') aria-invalid="true" aria-describedby="finished_at-error" @enderror>
                    @include('partials.field-error', ['name' => 'finished_at'])
                </div>
            </div>

            <div>
                <label for="added_at" class="block text-sm font-medium text-gray-700">{{ __('app.books.added') }}</label>
                <input type="date" name="added_at" id="added_at" value="{{ old('added_at', $book->added_at ? $book->added_at->format('Y-m-d') : '') }}"
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('added_at') border-red-500 @enderror"
                       @error('added_at') aria-invalid="true" aria-describedby="added_at-error" @enderror>
                @include('partials.field-error', ['name' => 'added_at'])
            </div>
            </section>

            <section aria-labelledby="section-purchase" class="space-y-6 border-t border-gray-200 pt-6">
            <h2 id="section-purchase" class="text-xl font-semibold text-gray-900">{{ __('app.books.section_purchase') }}</h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="purchase_date" class="block text-sm font-medium text-gray-700">{{ __('app.books.purchase_date') }}</label>
                    <input type="date" name="purchase_date" id="purchase_date" value="{{ old('purchase_date', $book->purchase_date ? $book->purchase_date->format('Y-m-d') : '') }}"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('purchase_date') border-red-500 @enderror"
                           @error('purchase_date') aria-invalid="true" aria-describedby="purchase_date-error" @enderror>
                    @include('partials.field-error', ['name' => 'purchase_date'])
                </div>

                <div>
                    <label for="purchase_price" class="block text-sm font-medium text-gray-700">{{ __('app.books.purchase_price') }}</label>
                    <input type="number" step="0.01" name="purchase_price" id="purchase_price" value="{{ old('purchase_price', $book->purchase_price) }}"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('purchase_price') border-red-500 @enderror"
                           @error('purchase_price') aria-invalid="true" aria-describedby="purchase_price-error" @enderror>
                    @include('partials.field-error', ['name' => 'purchase_price'])
                </div>

                <div>
                    <label for="purchase_currency" class="block text-sm font-medium text-gray-700">{{ __('app.books.currency') }}</label>
                    <select name="purchase_currency" id="purchase_currency"
                            class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 @error('purchase_currency') border-red-500 @enderror"
                            @error('purchase_currency') aria-invalid="true" aria-describedby="purchase_currency-error" @enderror>
                        <option value="EUR" {{ old('purchase_currency', $book->purchase_currency) === 'EUR' ? 'selected' : '' }}>EUR</option>
                        <option value="USD" {{ old('purchase_currency', $book->purchase_currency) === 'USD' ? 'selected' : '' }}>USD ($)</option>
                        <option value="GBP" {{ old('purchase_currency', $book->purchase_currency) === 'GBP' ? 'selected' : '' }}>GBP</option>
                        <option value="CHF" {{ old('purchase_currency', $book->purchase_currency) === 'CHF' ? 'selected' : '' }}>CHF</option>
                    </select>
                    @include('partials.field-error', ['name' => 'purchase_currency'])
                </div>
            </div>
            </section>

            <section aria-labelledby="section-cover" class="space-y-6 border-t border-gray-200 pt-6">
            <h2 id="section-cover" class="text-xl font-semibold text-gray-900">{{ __('app.books.cover_images') }}</h2>

            <p class="text-sm text-gray-500">{{ __('app.books.covers_managed_below') }}</p>

            <div>
                <label for="cover_url" class="block text-sm font-medium text-gray-700">{{ __('app.books.cover_url_label') }}</label>
                <input type="url" name="cover_url" id="cover_url" value="{{ old('cover_url', $book->cover_url) }}" readonly
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm bg-gray-50 text-gray-600 @error('cover_url') border-red-500 @enderror"
                       @error('cover_url') aria-invalid="true" aria-describedby="cover_url-error" @enderror>
                <p class="text-xs text-gray-500 mt-1">{{ __('app.books.cover_url_help') }}</p>
                @include('partials.field-error', ['name' => 'cover_url'])
            </div>

            <div>
                <label for="thumbnail" class="block text-sm font-medium text-gray-700">{{ __('app.books.thumbnail_url_label') }}</label>
                <input type="url" name="thumbnail" id="thumbnail" value="{{ old('thumbnail', $book->thumbnail) }}" readonly
                       class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm bg-gray-50 text-gray-600 @error('thumbnail') border-red-500 @enderror"
                       @error('thumbnail') aria-invalid="true" aria-describedby="thumbnail-error" @enderror>
                <p class="text-xs text-gray-500 mt-1">{{ __('app.books.thumbnail_url_help') }}</p>
                @include('partials.field-error', ['name' => 'thumbnail'])
            </div>
            </section>

            <div class="flex justify-end space-x-4">
                <a href="{{ route('books.show', $book) }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-medium py-2 px-6 rounded-lg">
                    {{ __('app.books.cancel') }}
                </a>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-2 px-6 rounded-lg">
                    {{ __('app.books.save_changes') }}
                </button>
            </div>
        </form>

        <!-- Cover Management Section (separate from main form) -->
        <div class="mt-8 pt-8 border-t border-gray-200">
            <h2 class="text-2xl font-bold text-gray-900 mb-6">{{ __('app.books.cover_images') }}</h2>

            <!-- Multiple Covers Gallery -->
            @if($book->covers->count() > 0)
            <div class="mb-8">
                <p class="text-sm text-gray-600 mb-3">{{ __('app.books.current_covers') }}</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                    @foreach($book->covers as $cover)
                    <div class="relative group cover-item">
                        <img src="{{ $cover->url }}"
                             alt="{{ $book->title }}"
                             class="w-full h-48 object-cover rounded border-2 {{ $cover->is_primary ? 'border-indigo-500' : 'border-gray-300' }}">

                        <!-- Hover overlay with delete button -->
                        <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-50 transition-opacity rounded flex items-center justify-center">
                            <button type="button"
                                    onclick="deleteCover({{ $cover->id }})"
                                    class="opacity-0 group-hover:opacity-100 bg-red-600 hover:bg-red-700 text-white p-3 rounded-full transition-opacity">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>

                        <!-- Primary badge -->
                        @if($cover->is_primary)
                        <div class="absolute top-2 left-2 bg-indigo-600 text-white text-xs px-2 py-1 rounded">
                            {{ __('app.books.default') }}
                        </div>
                        @else
                        <button type="button"
                                onclick="setPrimary({{ $cover->id }})"
                                class="absolute top-2 left-2 bg-gray-600 hover:bg-indigo-600 text-white text-xs px-2 py-1 rounded opacity-0 group-hover:opacity-100 transition-opacity">
                            {{ __('app.books.set_default') }}
                        </button>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Upload New Cover Form (completely separate) -->
            <div class="bg-gray-50 rounded-lg p-6">
                <form action="{{ route('books.covers.upload', $book) }}" method="POST" enctype="multipart/form-data" id="cover-upload-form" data-busy="{{ __('app.progress.uploading') }}">
                    @csrf
                    <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('app.books.upload_new_cover') }}</label>

                    <!-- Drag & Drop Zone -->
                    <div id="drop-zone-covers" class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-indigo-500 transition-colors cursor-pointer bg-white">
                        <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <p class="mt-2 text-sm text-gray-600">
                            <span class="font-semibold text-indigo-600">{{ __('app.books.click_to_upload') }}</span> {{ __('app.books.drag_and_drop') }}
                        </p>
                        <p class="text-xs text-gray-500 mt-1">{{ __('app.books.image_requirements') }}</p>
                        <p id="file-name-covers" class="mt-2 text-sm text-gray-700 font-medium hidden"></p>
                    </div>

                    <input type="file" name="cover_images[]" id="cover_images_input" multiple accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" class="hidden">

                    @include('partials.inline-error', ['id' => 'cover-files-error'])
                    @error('cover_images')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    @error('cover_images.*')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="mt-3 w-full bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm font-medium">
                        {{ __('app.books.upload_covers') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Cover management functions
function deleteCover(coverId) {
    if (!confirm(@json(__('app.books.delete_cover_confirm')))) {
        return;
    }

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `/books/{{ $book->id }}/covers/${coverId}`;

    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = '{{ csrf_token() }}';

    const method = document.createElement('input');
    method.type = 'hidden';
    method.name = '_method';
    method.value = 'DELETE';

    form.appendChild(csrf);
    form.appendChild(method);
    document.body.appendChild(form);
    form.submit();
}

function setPrimary(coverId) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = `/books/{{ $book->id }}/covers/${coverId}/primary`;

    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = '{{ csrf_token() }}';

    const method = document.createElement('input');
    method.type = 'hidden';
    method.name = '_method';
    method.value = 'PATCH';

    form.appendChild(csrf);
    form.appendChild(method);
    document.body.appendChild(form);
    form.submit();
}

// Drag & Drop for cover upload
const dropZoneCovers = document.getElementById('drop-zone-covers');
const fileInputCovers = document.getElementById('cover_images_input');
const fileNameDisplayCovers = document.getElementById('file-name-covers');

if (dropZoneCovers && fileInputCovers) {
    // Click to upload
    dropZoneCovers.addEventListener('click', () => fileInputCovers.click());

    // File input change
    fileInputCovers.addEventListener('change', function() {
        handleCoverFiles(this.files);
    });

    // Drag & Drop events
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropZoneCovers.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        dropZoneCovers.addEventListener(eventName, function() {
            dropZoneCovers.classList.add('border-indigo-500', 'bg-indigo-50');
        });
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropZoneCovers.addEventListener(eventName, function() {
            dropZoneCovers.classList.remove('border-indigo-500', 'bg-indigo-50');
        });
    });

    // Handle dropped files
    dropZoneCovers.addEventListener('drop', function(e) {
        const dt = e.dataTransfer;
        const files = dt.files;

        if (files.length > 0) {
            fileInputCovers.files = files;
            handleCoverFiles(files);
        }
    });

    function handleCoverFiles(files) {
        if (files.length > 0) {
            showInlineError('cover-files-error', '');

            // Validate each file
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            let validCount = 0;
            let invalidFiles = [];

            for (let i = 0; i < files.length; i++) {
                const file = files[i];

                // Validate file type
                if (!allowedTypes.includes(file.type)) {
                    invalidFiles.push(file.name + ': ' + @json(__('app.books.invalid_image_type')));
                    continue;
                }

                // Validate file size (25MB)
                if (file.size > 25 * 1024 * 1024) {
                    invalidFiles.push(file.name + ': ' + @json(__('app.books.file_too_large')));
                    continue;
                }

                validCount++;
            }

            if (invalidFiles.length > 0) {
                showInlineError('cover-files-error', @json(__('app.books.invalid_files')) + ':\n' + invalidFiles.join('\n'));
            }

            if (validCount > 0) {
                // Display file names
                if (validCount === 1) {
                    fileNameDisplayCovers.textContent = '✓ ' + @json(__('app.books.selected_file')) + ': ' + files[0].name;
                } else {
                    fileNameDisplayCovers.textContent = '✓ ' + @json(__('app.books.selected_file')) + ': ' + validCount + ' file(s)';
                }
                fileNameDisplayCovers.classList.remove('hidden');
                dropZoneCovers.classList.add('border-green-500');
            } else {
                fileInputCovers.value = '';
            }
        }
    }
}
</script>
@endpush
