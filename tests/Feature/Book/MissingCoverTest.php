<?php

namespace Tests\Feature\Book;

use App\Models\Book;
use App\Models\SystemSetting;
use App\Services\CoverImageService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MissingCoverTest extends TestCase
{
    private const GIF = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->app->instance(CoverImageService::class, new class extends CoverImageService
        {
            protected function resolveHost(string $host): array
            {
                return ['8.8.8.8'];
            }
        });
    }

    private function fakeSources(array $googleItems = [], array $openLibraryDocs = []): void
    {
        SystemSetting::setSecret('google_books_api_key', 'test-key');
        Http::fake([
            'www.googleapis.com/*' => Http::response(['items' => $googleItems]),
            'openlibrary.org/*' => Http::response(['docs' => $openLibraryDocs]),
            '*' => Http::response(base64_decode(self::GIF)),
        ]);
    }

    private function googleItem(string $title, string $image): array
    {
        return ['id' => 'x', 'volumeInfo' => ['title' => $title, 'imageLinks' => ['thumbnail' => $image]]];
    }

    private function next(array $query = [])
    {
        return $this->getJson(route('covers.missing.next', ['since' => now()->timestamp, ...$query]));
    }

    public function test_only_own_books_without_any_cover_count(): void
    {
        $user = $this->actingAsUser();
        Book::factory()->create(['user_id' => $user->id, 'title' => 'Bare']);
        Book::factory()->create(['user_id' => $user->id, 'cover_url' => 'https://example.com/a.jpg']);
        Book::factory()->create(['user_id' => $user->id, 'local_cover_path' => 'covers/a.jpg']);
        Book::factory()->create(['user_id' => $user->id])->covers()->create(['path' => 'covers/b.jpg', 'is_primary' => true]);
        Book::factory()->create();

        $this->assertSame(['Bare'], $user->books()->withoutCover()->pluck('title')->all());
        $this->get(route('books.index'))->assertSee('Missing covers (1)');
        $this->get(route('covers.missing'))->assertOk()->assertViewHas('missingCount', 1);
    }

    public function test_picking_a_suggestion_stores_the_cover(): void
    {
        $user = $this->actingAsUser();
        $book = Book::factory()->create(['user_id' => $user->id, 'isbn13' => '9783596164530']);
        $this->fakeSources(
            [$this->googleItem('Hit', 'http://books.google.com/c?id=1&edge=curl&source=api')],
            [['title' => 'Other', 'cover_i' => 5], ['title' => 'No cover', 'isbn' => ['9780000000000']]],
        );

        $response = $this->next()->assertOk()->assertJsonPath('book.id', $book->id)->assertJsonPath('notice', null);
        $this->assertSame([
            'https://books.google.com/c?id=1&source=api',
            'https://covers.openlibrary.org/b/isbn/9783596164530-L.jpg?default=false',
            'https://covers.openlibrary.org/b/id/5-L.jpg',
        ], array_column($response->json('candidates'), 'url'));

        $pick = ['book_id' => $book->id, 'url' => 'https://books.google.com/c?id=1&source=api'];
        $this->postJson(route('covers.missing.store'), $pick)->assertOk();
        // A second click must not add a second cover
        $this->postJson(route('covers.missing.store'), $pick)->assertOk();

        $cover = $book->covers()->sole();
        $this->assertTrue($cover->is_primary);
        Storage::disk('public')->assertExists($cover->path);
        $this->next()->assertJsonPath('book', null);
    }

    public function test_google_is_searched_by_title_and_author_without_isbn(): void
    {
        $user = $this->actingAsUser();
        Book::factory()->create(['user_id' => $user->id, 'isbn' => null, 'isbn13' => null, 'title' => '4000 Wochen: Das Leben', 'author' => 'Oliver Burkeman']);
        $this->fakeSources();

        $this->next()->assertOk()->assertJsonPath('candidates', []);

        Http::assertSent(fn ($request) => ($request->data()['q'] ?? '') === 'intitle:"4000 Wochen" inauthor:"Oliver Burkeman"');
    }

    public function test_google_errors_are_shown_and_not_repeated(): void
    {
        $user = $this->actingAsUser();
        Book::factory()->create(['user_id' => $user->id]);
        SystemSetting::setSecret('google_books_api_key', 'test-key');
        Http::fake(['www.googleapis.com/*' => Http::response([], 429), '*' => Http::response(['docs' => []])]);

        $this->assertNotNull($this->next()->assertOk()->json('notice'));
        Http::assertSentCount(2); // Google once, Open Library once
    }

    public function test_only_offered_addresses_are_downloaded(): void
    {
        $user = $this->actingAsUser();
        $book = Book::factory()->create(['user_id' => $user->id]);
        $foreign = Book::factory()->create();
        $this->fakeSources();
        $this->next()->assertOk();

        $this->postJson(route('covers.missing.store'), ['book_id' => $book->id, 'url' => 'https://evil.example/a.gif'])->assertStatus(422);
        $this->postJson(route('covers.missing.store'), ['book_id' => $foreign->id, 'url' => null])->assertNotFound();
        $this->assertSame(0, $book->covers()->count());
    }

    public function test_skipped_books_wait_until_the_next_visit_and_come_last(): void
    {
        $user = $this->actingAsUser();
        $first = Book::factory()->create(['user_id' => $user->id, 'added_at' => now()]);
        $second = Book::factory()->create(['user_id' => $user->id, 'added_at' => now()->subDay()]);
        $this->fakeSources();
        $since = now()->timestamp;

        $this->next(['since' => $since])->assertJsonPath('book.id', $first->id);
        $this->next(['since' => $since, 'exclude' => $first->id])->assertJsonPath('book.id', $second->id);

        $this->postJson(route('covers.missing.store'), ['book_id' => $first->id])->assertOk();
        $this->next(['since' => $since])->assertJsonPath('book.id', $second->id);
        $this->next(['since' => $since, 'exclude' => $second->id])->assertJsonPath('book', null);

        $this->travel(1)->hours();
        $this->next()->assertJsonPath('book.id', $second->id);
        $this->next(['exclude' => $second->id])->assertJsonPath('book.id', $first->id);
    }
}
