<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\CoverImageService;
use App\Services\CoverSearchService;
use App\Services\DailyLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Goes through the user's books without a cover, one by one: suggest covers, let the user pick or skip.
 */
class MissingCoverController extends Controller
{
    public function index(Request $request): View
    {
        return view('covers.missing', [
            'missingCount' => $request->user()->books()->withoutCover()->count(),
            'since' => now()->timestamp,
        ]);
    }

    /**
     * The next book and its suggestions. The page loads one book ahead and excludes the one it shows.
     */
    public function next(Request $request, CoverSearchService $search): JsonResponse
    {
        $validated = $request->validate([
            'since' => ['required', 'integer', 'min:0', 'max:9999999999'],
            'exclude' => ['nullable', 'integer'],
        ]);

        // Books skipped since the page was opened are done for this round
        $book = $request->user()->books()->withoutCover()
            ->where(fn ($query) => $query->whereNull('cover_skipped_at')
                ->orWhere('cover_skipped_at', '<', Carbon::createFromTimestamp($validated['since'])))
            ->when($validated['exclude'] ?? null, fn ($query, $id) => $query->where('id', '!=', $id))
            ->orderByRaw('cover_skipped_at ASC NULLS FIRST')
            ->orderByDesc('added_at')
            ->orderBy('id')
            ->first();

        if (! $book) {
            return response()->json(['book' => null]);
        }

        $candidates = $search->candidates($book);

        // store() only downloads what was offered here. Not in the session: parallel requests would overwrite it.
        Cache::put($this->offerKey($book), array_column($candidates, 'url'), now()->addHours(6));

        return response()->json([
            'book' => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'details' => implode(' · ', array_filter([
                    $book->publisher,
                    $book->published_date?->format('Y'),
                    ($isbn = $book->isbn13 ?: $book->isbn) ? 'ISBN '.$isbn : null,
                ])),
                'edit_url' => route('books.edit', $book),
            ],
            'candidates' => $candidates,
            'notice' => $search->googleError
                ? __('app.books.provider_error_'.$search->googleError, ['source' => __('app.books.source_names.google')])
                : null,
        ]);
    }

    /**
     * Store the picked cover, or remember that the book was skipped (no URL). The page sends the image
     * along when the browser could load it, because not every source is reachable from the server.
     */
    public function store(Request $request, CoverImageService $covers, DailyLimitService $limits): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer'],
            'url' => ['nullable', 'string', 'max:2048'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:25600'],
        ]);

        /** @var Book $book */
        $book = $request->user()->books()->findOrFail($validated['book_id']);
        $url = $validated['url'] ?? null;

        if ($url === null) {
            $book->forceFill(['cover_skipped_at' => now()])->save();

            return response()->json(['ok' => true]);
        }

        abort_unless(in_array($url, Cache::get($this->offerKey($book), []), true), 422);

        // Never touch an existing cover, e.g. one added in another tab
        if (! $request->user()->books()->withoutCover()->whereKey($book->id)->exists()) {
            return response()->json(['ok' => true]);
        }

        $image = $request->file('image');

        if ($image && ! $limits->allowUpload($request->user(), [$image])) {
            return response()->json(['error' => __('app.books.upload_limit_reached')], 422);
        }

        $path = $image
            ? $covers->storeUpload($image, 'book'.$book->id)
            : $covers->downloadAndStore($url, 'book'.$book->id);

        if (! $path) {
            // Not a 5xx status: a proxy such as Cloudflare would replace the message with its own error page
            return response()->json(['error' => __('app.covers.save_failed')], 422);
        }

        $book->covers()->create(['path' => $path, 'is_primary' => true, 'sort_order' => 0]);

        return response()->json(['ok' => true]);
    }

    private function offerKey(Book $book): string
    {
        return "cover_candidates:{$book->id}";
    }
}
