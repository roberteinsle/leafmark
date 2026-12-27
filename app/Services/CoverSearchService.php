<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Support\Str;

/**
 * Suggests covers for a book without one. The user picks the right cover, so near matches are fine.
 */
class CoverSearchService
{
    private const MAX_CANDIDATES = 8;

    /** Error code of GoogleBooksService for the last search, null if everything went well */
    public ?string $googleError = null;

    public function __construct(
        private GoogleBooksService $googleBooks,
        private OpenLibraryService $openLibrary,
    ) {}

    /**
     * @return list<array{url: string, source: string, title: ?string, author: ?string, publisher: ?string, year: ?string}>
     */
    public function candidates(Book $book): array
    {
        $this->googleError = null;
        $isbn = $book->isbn13 ?: $book->isbn;
        $candidates = [];

        if ($isbn) {
            $candidates = $this->fromGoogle($isbn);

            // Exact edition. "default=false" answers 404 without a cover; the page then drops the suggestion.
            $candidates[] = [
                'url' => "https://covers.openlibrary.org/b/isbn/{$isbn}-L.jpg?default=false",
                'source' => 'openlibrary',
                'title' => $book->title,
                'author' => $book->author,
                'publisher' => $book->publisher,
                'year' => $book->published_date?->format('Y'),
            ];
        }

        // Only without a Google hit for the ISBN: the daily quota is shared by all users
        if (! collect($candidates)->contains('source', 'google')) {
            $candidates = [...$candidates, ...$this->fromGoogle($this->titleQuery($book))];
        }

        $candidates = [...$candidates, ...$this->fromOpenLibrary($book)];

        return collect($candidates)->unique('url')->take(self::MAX_CANDIDATES)->values()->all();
    }

    private function fromGoogle(string $query): array
    {
        // After an error (quota, rejected key) a second query would fail as well
        if (! $this->googleBooks->hasApiKey() || $this->googleError) {
            return [];
        }

        $results = $this->googleBooks->search($query, 5);
        $this->googleError = $this->googleBooks->lastError;

        return $this->toCandidates($results, 'google');
    }

    private function fromOpenLibrary(Book $book): array
    {
        $results = $this->openLibrary->search(trim($this->mainTitle($book).' '.$book->author), 5);

        // Without a known cover the service guesses an ISBN address, which often is an empty image
        $results = array_filter($results, fn ($result) => str_contains($result['cover_url'] ?? '', '/b/id/'));

        return $this->toCandidates($results, 'openlibrary');
    }

    private function toCandidates(array $results, string $source): array
    {
        return collect($results)
            ->filter(fn ($result) => ! empty($result['cover_url']))
            ->map(fn ($result) => [
                // Without Google's drawn page curl in the corner
                'url' => str_replace('&edge=curl', '', $result['cover_url']),
                'source' => $source,
                'title' => $result['title'] ?? null,
                'author' => $result['author'] ?? null,
                'publisher' => $result['publisher'] ?? null,
                'year' => preg_match('/\d{4}/', (string) ($result['published_date'] ?? ''), $match) ? $match[0] : null,
            ])
            ->values()
            ->all();
    }

    private function titleQuery(Book $book): string
    {
        $query = 'intitle:"'.$this->mainTitle($book).'"';

        return $book->author ? $query.' inauthor:"'.str_replace('"', '', $book->author).'"' : $query;
    }

    /** The part before the subtitle; sources rarely agree on subtitles */
    private function mainTitle(Book $book): string
    {
        $title = str_replace('"', '', $book->title);

        return trim(Str::before($title, ':')) ?: $title;
    }
}
