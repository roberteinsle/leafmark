<?php

namespace Tests\Feature\Book;

use App\Models\Book;
use App\Services\CoverImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CoverStorageTest extends TestCase
{
    private const GIF = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    /** @param array<string, string[]> $hosts */
    private function fakeDns(array $hosts): CoverImageService
    {
        $service = new class($hosts) extends CoverImageService
        {
            public function __construct(private array $hosts) {}

            protected function resolveHost(string $host): array
            {
                return $this->hosts[$host] ?? [];
            }
        };
        $this->app->instance(CoverImageService::class, $service);

        return $service;
    }

    private function gif(string $name): UploadedFile
    {
        // A real file: UploadedFile::fake() derives the type from the name instead of the content
        $path = tempnam(sys_get_temp_dir(), 'cover');
        file_put_contents($path, base64_decode(self::GIF));

        return new UploadedFile($path, $name, 'image/gif', test: true);
    }

    public function test_uploaded_covers_get_their_extension_from_the_content(): void
    {
        $book = Book::factory()->create(['user_id' => $this->actingAsUser()->id]);

        foreach (['a.gif', 'b.html', 'c.svg'] as $name) {
            $this->post(route('books.covers.upload', $book), ['cover_images' => [$this->gif($name)]])
                ->assertSessionHasNoErrors();
        }
        $this->put(route('books.update', $book), [
            'title' => $book->title, 'status' => 'want_to_read', 'cover_image' => $this->gif('d.html'),
        ])->assertSessionHasNoErrors();

        $files = Storage::disk('public')->files('covers');
        $this->assertCount(4, $files);
        foreach ($files as $file) {
            $this->assertStringEndsWith('.gif', $file);
        }
    }

    public function test_cover_download_follows_redirects_between_public_hosts(): void
    {
        $service = $this->fakeDns(['covers.example.com' => ['8.8.8.8'], 'cdn.example.com' => ['1.1.1.1']]);
        Http::fake([
            'https://covers.example.com/*' => Http::response('', 302, ['Location' => 'https://cdn.example.com/1.gif']),
            'https://cdn.example.com/*' => Http::response(base64_decode(self::GIF)),
        ]);

        $path = $service->downloadAndStore('https://covers.example.com/1', '978');

        $this->assertStringEndsWith('.gif', $path);
        Storage::disk('public')->assertExists($path);
    }

    /** @return array<string, array{string}> */
    public static function refusedUrls(): array
    {
        return [
            'private address' => ['http://private.example.com/x.gif'],
            'one of several addresses is private' => ['http://mixed.example.com/x.gif'],
            'mixed case host' => ['http://PRIVATE.example.com/x.gif'],
            'loopback' => ['http://loopback.example.com/x.gif'],
            'link-local' => ['http://linklocal.example.com/x.gif'],
            'ipv6 literal' => ['http://[::1]/x.gif'],
            'unknown host' => ['http://unknown.example.com/x.gif'],
            'other port' => ['http://public.example.com:9000/x.gif'],
            'user info' => ['http://a:b@public.example.com/x.gif'],
            'trailing dot' => ['http://public.example.com./x.gif'],
            'other scheme' => ['ftp://public.example.com/x.gif'],
        ];
    }

    #[DataProvider('refusedUrls')]
    public function test_cover_download_refuses_url(string $url): void
    {
        Http::fake(['*' => Http::response(base64_decode(self::GIF))]);
        $service = $this->fakeDns([
            'public.example.com' => ['8.8.8.8'],
            'private.example.com' => ['172.18.0.5'],
            'mixed.example.com' => ['8.8.8.8', '10.0.0.1'],
            'loopback.example.com' => ['127.0.0.1'],
            'linklocal.example.com' => ['169.254.169.254'],
        ]);

        $this->assertNull($service->downloadAndStore($url));
        Http::assertNothingSent();
    }

    public function test_cover_download_checks_redirect_targets(): void
    {
        $service = $this->fakeDns(['public.example.com' => ['8.8.8.8'], 'private.example.com' => ['10.0.0.1']]);
        Http::fake([
            'http://public.example.com/*' => Http::response('', 302, ['Location' => 'http://private.example.com/x.gif']),
            '*' => Http::response(base64_decode(self::GIF)),
        ]);

        $this->assertNull($service->downloadAndStore('http://public.example.com/x.gif'));
        Http::assertSentCount(1);
    }

    public function test_only_the_offered_cover_can_be_applied(): void
    {
        $this->fakeDns(['covers.openlibrary.org' => ['8.8.8.8'], 'public.example.com' => ['8.8.8.8']]);
        Http::fake([
            'services.dnb.de/*' => Http::response(file_get_contents(base_path('tests/Fixtures/dnb_isbn.xml'))),
            '*' => Http::response(base64_decode(self::GIF)),
        ]);
        $book = Book::factory()->create(['user_id' => $this->actingAsUser()->id, 'isbn13' => '9783864894251']);
        $apply = fn (string $url) => $this->post(route('books.refresh-from-api', $book), [
            'fields' => ['cover_url'], 'data' => ['cover_url' => $url], 'source' => 'dnb',
        ]);

        $offered = $this->get(route('books.fetch-api-data', ['book' => $book, 'source' => 'dnb']))
            ->assertOk()->json('fetched.cover_url');

        $apply('https://public.example.com/x.gif');
        $this->assertSame(0, $book->covers()->count());

        $apply($offered);
        $this->assertSame(1, $book->covers()->count());
        $this->assertSame($offered, $book->fresh()->cover_url);
    }

    public function test_refresh_takes_the_browser_image_and_reports_a_failed_download(): void
    {
        $this->fakeDns([]); // the server reaches no cover host
        Http::fake(['services.dnb.de/*' => Http::response(file_get_contents(base_path('tests/Fixtures/dnb_isbn.xml')))]);
        $book = Book::factory()->create(['user_id' => $this->actingAsUser()->id, 'isbn13' => '9783864894251']);
        $offered = $this->get(route('books.fetch-api-data', ['book' => $book, 'source' => 'dnb']))->json('fetched.cover_url');
        $data = ['fields' => ['cover_url'], 'data' => ['cover_url' => $offered], 'source' => 'dnb'];

        $this->post(route('books.refresh-from-api', $book), $data)
            ->assertSessionHas('error', __('app.books.refresh_cover_failed'))->assertSessionMissing('success');
        $this->assertSame(0, $book->covers()->count());

        $this->post(route('books.refresh-from-api', $book), [...$data, 'cover_file' => $this->gif('cover')])
            ->assertSessionHas('success')->assertSessionMissing('error');
        Storage::disk('public')->assertExists($book->covers()->sole()->path);
    }

    public function test_edit_page_shows_the_cover_above_the_title(): void
    {
        $user = $this->createUser();
        $book = Book::factory()->create(['user_id' => $user->id]);
        $book->covers()->create(['path' => 'covers/own.jpg', 'is_primary' => true, 'sort_order' => 0]);

        $this->actingAs($user)->get(route('books.edit', $book))
            ->assertOk()
            ->assertSeeInOrder(['id="current-cover" src="'.asset('storage/covers/own.jpg').'"', 'id="title"'], false);
    }

    public function test_edit_page_shows_nothing_in_place_of_a_missing_cover(): void
    {
        $user = $this->createUser();
        $book = Book::factory()->create(['user_id' => $user->id, 'cover_url' => null, 'local_cover_path' => null]);

        $this->actingAs($user)->get(route('books.edit', $book))
            ->assertOk()
            ->assertDontSee('id="current-cover"', false)
            ->assertDontSee('placeholder.png', false);
    }
}
