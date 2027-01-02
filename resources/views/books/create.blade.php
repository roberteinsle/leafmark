@extends('layouts.app')

@section('title', __('app.books.add_new_book'))

@section('content')
<div class="max-w-4xl mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">{{ __('app.books.add_new_book') }}</h1>
        <p class="mt-2 text-gray-600">{{ __('app.books.search_for_book') }}</p>
    </div>

    <!-- Search Form -->
    <div class="bg-white rounded-lg shadow-sm p-6 mb-8">
        <form action="{{ route('books.create') }}" method="GET" class="space-y-4" data-busy="{{ __('app.progress.searching') }}">
            <div>
                <label for="search" class="block text-sm font-medium text-gray-700 mb-2">
                    {{ __('app.books.search_for_books') }}
                </label>
                <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-end gap-3">
                    <input type="text"
                           name="q"
                           id="search"
                           value="{{ $searchQuery ?? '' }}"
                           placeholder="{{ __('app.books.search_placeholder') }}"
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                           autofocus>
                    <div class="w-full sm:w-auto sm:flex-1 min-w-0">
                    <label for="search-provider" class="block text-sm font-medium text-gray-700 mb-1">{{ __('app.books.source') }}</label>
                    <select name="provider" id="search-provider"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        @php($defaultProvider = 'both')
                        <option value="openlibrary" {{ request('provider', $defaultProvider) === 'openlibrary' ? 'selected' : '' }}>{{ __('app.books.openlibrary') }}</option>
                        <option value="bookbrainz" {{ request('provider', $defaultProvider) === 'bookbrainz' ? 'selected' : '' }}>BookBrainz</option>
                        <option value="dnb" {{ request('provider', $defaultProvider) === 'dnb' ? 'selected' : '' }}>{{ __('app.books.dnb') }}</option>
                        @if($hasBigBook)
                        <option value="bigbook" {{ request('provider', $defaultProvider) === 'bigbook' ? 'selected' : '' }}>Big Book API</option>
                        @endif
                        @if($hasGoogle)
                        <option value="google" {{ request('provider', $defaultProvider) === 'google' ? 'selected' : '' }}>{{ __('app.books.google_books') }}</option>
                        @endif
                        <option value="both" {{ request('provider', $defaultProvider) === 'both' ? 'selected' : '' }}>{{ __('app.books.all_sources') }}</option>
                    </select>
                    </div>
                    <div class="w-full sm:w-auto sm:flex-1 min-w-0">
                    <label for="search-lang" class="block text-sm font-medium text-gray-700 mb-1">{{ __('app.books.language') }}</label>
                    <select name="lang" id="search-lang"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="{{ auth()->user()->preferred_language ?? 'en' }}" {{ !request('lang') ? 'selected' : '' }}>
                            {{ auth()->user()->preferred_language === 'de' ? 'Deutsch' : 'English' }} (Default)
                        </option>
                        <option value="en" {{ request('lang') === 'en' ? 'selected' : '' }}>English</option>
                        <option value="de" {{ request('lang') === 'de' ? 'selected' : '' }}>Deutsch</option>
                    </select>
                    </div>
                    <button type="submit"
                            class="px-6 py-3 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                        {{ __('app.books.search') }}
                    </button>
                </div>
                <p class="mt-2 text-sm text-gray-500">
                    💡 {{ __('app.books.search_tip') }}<br>
                    {{ __('app.books.search_by_identifier') }} <code class="bg-gray-100 px-1 rounded">isbn:9783...</code>, <code class="bg-gray-100 px-1 rounded">ol:OL123M</code>, <code class="bg-gray-100 px-1 rounded">goodreads:456</code>, <code class="bg-gray-100 px-1 rounded">librarything:789</code>
                </p>
            </div>
        </form>
    </div>

    <!-- URL Import (Amazon) -->
    <div class="bg-white rounded-lg shadow-sm p-6 mb-8">
        <div class="flex items-center gap-2 mb-3">
            <span class="text-xl">🔗</span>
            <span class="text-lg font-medium text-gray-900">{{ __('app.books.import_from_url') }}</span>
            <span class="text-xs text-gray-500">(amazon.de, amazon.com)</span>
        </div>
        <form action="{{ route('books.scrape-amazon') }}" method="POST" data-busy="{{ __('app.progress.importing') }}">
            @csrf
            <div class="flex gap-2 items-end flex-wrap">
                <div class="flex-1 min-w-[250px]">
                    <label for="amazon_url" class="block text-sm font-medium text-gray-700 mb-1">{{ __('app.books.amazon_link') }}</label>
                    <input type="url"
                           name="amazon_url"
                           id="amazon_url"
                           value="{{ old('amazon_url') }}"
                           @error('amazon_url') aria-invalid="true" aria-describedby="amazon_url-error" @enderror
                           required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-orange-500"
                           placeholder="https://www.amazon.de/dp/3406824480">
                </div>
                <button type="submit"
                        class="px-4 py-2 bg-orange-500 text-white font-medium rounded-lg hover:bg-orange-600 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:ring-offset-2">
                    {{ __('app.books.import') }}
                </button>
            </div>
            @include('partials.field-error', ['name' => 'amazon_url'])
        </form>
    </div>

    @if(isset($searchQuery) && $searchQuery)
        @foreach($providerErrors ?? [] as $source => $error)
            <div class="mb-4 bg-yellow-50 border border-yellow-200 text-yellow-900 px-4 py-3 rounded-lg text-sm" role="alert">
                {{ __('app.books.provider_error_'.$error, ['source' => $source === 'google' ? __('app.books.google_books') : $source]) }}
                @if(auth()->user()->is_admin && $error !== 'quota')
                    <a href="{{ route('admin.settings') }}" class="underline">{{ __('app.admin.system_settings') }}</a>
                @endif
            </div>
        @endforeach

        @if(!empty($searchResults))
            <!-- Search Results -->
            <div class="space-y-4">
                <h2 class="text-xl font-semibold text-gray-900">{{ __('app.books.search_results') }}</h2>

                @foreach($searchResults as $result)
                    <div class="bg-white rounded-lg shadow-sm p-4 sm:p-6 flex gap-4 sm:gap-6">
                        @if($result['thumbnail'])
                            <img src="{{ $result['thumbnail'] }}"
                                 alt="{{ $result['title'] }}"
                                 loading="lazy" class="w-16 h-24 sm:w-24 sm:h-32 flex-shrink-0 object-cover bg-gray-200 rounded">
                        @else
                            <div class="w-16 h-24 sm:w-24 sm:h-32 flex-shrink-0 bg-gray-200 rounded flex items-center justify-center">
                                <span class="text-gray-400 text-4xl">📚</span>
                            </div>
                        @endif

                        <div class="flex-1 min-w-0 break-words">
                            <h3 class="text-lg font-semibold text-gray-900">{{ $result['title'] }}</h3>
                            @if($result['author'])
                                <p class="text-gray-600">{{ __('app.books.by_author') }}
                                    <a href="{{ route('books.create', ['q' => 'author:' . $result['author'], 'lang' => request('lang', auth()->user()->preferred_language ?? 'en')]) }}"
                                       class="text-blue-600 hover:text-blue-800 hover:underline">
                                        {{ $result['author'] }}
                                    </a>
                                </p>
                            @endif

                            <div class="mt-2 space-y-1 text-sm text-gray-500">
                                @if($result['publisher'])
                                    <p>{{ __('app.books.publisher') }}: {{ $result['publisher'] }}</p>
                                @endif
                                @if($result['published_date'])
                                    <p>{{ __('app.books.published_date') }}: {{ $result['published_date'] }}</p>
                                @endif
                                @if($result['page_count'])
                                    <p>{{ __('app.books.pages') }}: {{ $result['page_count'] }}</p>
                                @endif
                                @if($result['isbn13'] || $result['isbn'])
                                    <p>{{ __('app.books.isbn') }}: {{ $result['isbn13'] ?? $result['isbn'] }}</p>
                                @endif
                            </div>

                            @if($result['description'])
                                <p class="mt-3 text-sm text-gray-600 line-clamp-3">
                                    {{ Str::limit(strip_tags($result['description']), 200) }}
                                </p>
                            @endif

                            <form action="{{ route('books.store-from-api') }}" method="POST" class="mt-4" data-busy="{{ __('app.progress.adding') }}">
                                @csrf
                                <input type="hidden" name="source" value="{{ $result['source'] }}">
                                @if($result['source'] === 'google')
                                    <input type="hidden" name="google_books_id" value="{{ $result['google_books_id'] }}">
                                @elseif($result['source'] === 'amazon')
                                    <input type="hidden" name="amazon_asin" value="{{ $result['asin'] }}">
                                @elseif($result['source'] === 'bookbrainz')
                                    <input type="hidden" name="bookbrainz_id" value="{{ $result['bookbrainz_id'] }}">
                                @elseif($result['source'] === 'bigbook')
                                    <input type="hidden" name="bigbook_id" value="{{ $result['bigbook_id'] }}">
                                @elseif($result['source'] === 'dnb')
                                    <input type="hidden" name="dnb_id" value="{{ $result['dnb_id'] }}">
                                @else
                                    <input type="hidden" name="open_library_id" value="{{ $result['open_library_id'] }}">
                                @endif

                                <div class="flex flex-wrap gap-3 items-center">
                                    <select name="status" required aria-label="{{ __('app.books.status') }}" class="px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500">
                                        <option value="want_to_read">{{ __('app.books.want_to_read') }}</option>
                                        <option value="currently_reading">{{ __('app.books.currently_reading') }}</option>
                                        <option value="read">{{ __('app.books.read') }}</option>
                                    </select>

                                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700">
                                        {{ __('app.books.add_to_library') }}
                                    </button>

                                    <span class="text-xs text-gray-400">
                                        @if($result['source'] === 'google')
                                            {{ __('app.books.google_books') }}
                                        @elseif($result['source'] === 'amazon')
                                            Amazon
                                        @elseif($result['source'] === 'bookbrainz')
                                            BookBrainz
                                        @elseif($result['source'] === 'bigbook')
                                            Big Book API
                                        @elseif($result['source'] === 'dnb')
                                            {{ __('app.books.dnb') }}
                                        @else
                                            {{ __('app.books.openlibrary') }}
                                        @endif
                                    </span>
                                </div>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @elseif($noResults)
            <!-- No Results - Show Manual Form -->
            <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6 mb-6">
                <h3 class="text-lg font-semibold text-yellow-900 mb-2">{{ __('app.books.no_results_found') }}</h3>
                <p class="text-yellow-700">{{ __('app.books.no_results_message') }}</p>
            </div>

            <!-- Manual Book Entry Form -->
            <div class="bg-white rounded-lg shadow-sm p-6">
                <h2 class="text-xl font-semibold text-gray-900 mb-6">{{ __('app.books.add_book_manually') }}</h2>

                <form action="{{ route('books.store') }}" data-busy="{{ __('app.progress.saving') }}" method="POST" class="space-y-6" data-warn-unsaved>
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-2">
                            <label for="title" class="block text-sm font-medium text-gray-700">{{ __('app.books.title_label') }} *</label>
                            <input type="text" name="title" id="title" required value="{{ old('title', $searchQuery) }}"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('title') border-red-500 @enderror"
                                   @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                            @include('partials.field-error', ['name' => 'title'])
                        </div>

                        <div>
                            <label for="author" class="block text-sm font-medium text-gray-700">{{ __('app.books.author') }}</label>
                            <input type="text" name="author" id="author" value="{{ old('author') }}"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('author') border-red-500 @enderror"
                                   @error('author') aria-invalid="true" aria-describedby="author-error" @enderror>
                            @include('partials.field-error', ['name' => 'author'])
                        </div>

                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700">{{ __('app.books.status') }} *</label>
                            <select name="status" id="status" required
                                    class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('status') border-red-500 @enderror"
                                   @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>
                                <option value="want_to_read" @selected(old('status') === 'want_to_read')>{{ __('app.books.want_to_read') }}</option>
                                <option value="currently_reading" @selected(old('status') === 'currently_reading')>{{ __('app.books.currently_reading') }}</option>
                                <option value="read" @selected(old('status') === 'read')>{{ __('app.books.read') }}</option>
                            </select>
                            @include('partials.field-error', ['name' => 'status'])
                        </div>

                        <div>
                            <label for="isbn" class="block text-sm font-medium text-gray-700">{{ __('app.books.isbn') }}</label>
                            <input type="text" name="isbn" id="isbn" value="{{ old('isbn') }}"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('isbn') border-red-500 @enderror"
                                   @error('isbn') aria-invalid="true" aria-describedby="isbn-error" @enderror>
                            @include('partials.field-error', ['name' => 'isbn'])
                        </div>

                        <div>
                            <label for="isbn13" class="block text-sm font-medium text-gray-700">{{ __('app.books.isbn13') }}</label>
                            <input type="text" name="isbn13" id="isbn13" value="{{ old('isbn13') }}"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('isbn13') border-red-500 @enderror"
                                   @error('isbn13') aria-invalid="true" aria-describedby="isbn13-error" @enderror>
                            @include('partials.field-error', ['name' => 'isbn13'])
                        </div>

                        <div>
                            <label for="publisher" class="block text-sm font-medium text-gray-700">{{ __('app.books.publisher') }}</label>
                            <input type="text" name="publisher" id="publisher" value="{{ old('publisher') }}"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('publisher') border-red-500 @enderror"
                                   @error('publisher') aria-invalid="true" aria-describedby="publisher-error" @enderror>
                            @include('partials.field-error', ['name' => 'publisher'])
                        </div>

                        <div>
                            <label for="published_date" class="block text-sm font-medium text-gray-700">{{ __('app.books.published_date') }}</label>
                            <input type="date" name="published_date" id="published_date" value="{{ old('published_date') }}"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('published_date') border-red-500 @enderror"
                                   @error('published_date') aria-invalid="true" aria-describedby="published_date-error" @enderror>
                            @include('partials.field-error', ['name' => 'published_date'])
                        </div>

                        <div>
                            <label for="page_count" class="block text-sm font-medium text-gray-700">{{ __('app.books.page_count') }}</label>
                            <input type="number" name="page_count" id="page_count" value="{{ old('page_count') }}" min="0"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('page_count') border-red-500 @enderror"
                                   @error('page_count') aria-invalid="true" aria-describedby="page_count-error" @enderror>
                            @include('partials.field-error', ['name' => 'page_count'])
                        </div>

                        <div>
                            <label for="language" class="block text-sm font-medium text-gray-700">{{ __('app.books.language') }}</label>
                            <input type="text" name="language" id="language" value="{{ old('language', 'en') }}" maxlength="10"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('language') border-red-500 @enderror"
                                   @error('language') aria-invalid="true" aria-describedby="language-error" @enderror>
                            @include('partials.field-error', ['name' => 'language'])
                        </div>

                        <div class="md:col-span-2">
                            <label for="description" class="block text-sm font-medium text-gray-700">{{ __('app.books.description') }}</label>
                            <textarea name="description" id="description" rows="4"
                                      class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('description') border-red-500 @enderror"
                                   @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description') }}</textarea>
                            @include('partials.field-error', ['name' => 'description'])
                        </div>

                        <div>
                            <label for="cover_url" class="block text-sm font-medium text-gray-700">{{ __('app.books.cover_image_url') }}</label>
                            <input type="url" name="cover_url" id="cover_url" value="{{ old('cover_url') }}"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('cover_url') border-red-500 @enderror"
                                   @error('cover_url') aria-invalid="true" aria-describedby="cover_url-error" @enderror>
                            @include('partials.field-error', ['name' => 'cover_url'])
                        </div>

                        <div>
                            <label for="thumbnail" class="block text-sm font-medium text-gray-700">{{ __('app.books.thumbnail_url') }}</label>
                            <input type="url" name="thumbnail" id="thumbnail" value="{{ old('thumbnail') }}"
                                   class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 @error('thumbnail') border-red-500 @enderror"
                                   @error('thumbnail') aria-invalid="true" aria-describedby="thumbnail-error" @enderror>
                            @include('partials.field-error', ['name' => 'thumbnail'])
                        </div>
                    </div>

                    <div class="flex justify-end gap-3">
                        <a href="{{ route('books.index') }}" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                            {{ __('app.settings.cancel') }}
                        </a>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white font-medium rounded-md hover:bg-blue-700">
                            {{ __('app.books.add_new_book') }}
                        </button>
                    </div>
                </form>
            </div>
        @endif
    @endif
</div>

@endsection
