<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use App\Services\OpenLibraryService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Promises made in the privacy policy (resources/views/legal) */
class PersonalDataTest extends TestCase
{
    private function bookWithCover(User $user, string $path): Book
    {
        Storage::disk('public')->put($path, 'image');
        $book = Book::factory()->create(['user_id' => $user->id, 'local_cover_path' => $path]);
        $book->covers()->create(['path' => $path, 'is_primary' => true, 'sort_order' => 0]);

        return $book;
    }

    public function test_open_library_never_receives_the_users_email(): void
    {
        Http::fake(['*' => Http::response(['docs' => []])]);
        $user = $this->actingAsUser();

        $service = app(OpenLibraryService::class);
        $service->search('Momo');
        $service->getBook('OL1W');
        $service->getEdition('OL1M');

        Http::assertSentCount(3);
        Http::assertNotSent(fn ($request) => str_contains(json_encode($request->headers()).$request->url(), $user->email));
    }

    public function test_deleting_a_user_removes_the_cover_files(): void
    {
        Storage::fake('public');
        $user = $this->createUser();
        $this->bookWithCover($user, 'covers/a.jpg');
        $admin = $this->actingAsAdmin();
        $this->bookWithCover($admin, 'covers/keep.jpg');

        $this->delete(route('admin.users.delete', $user))->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing('covers/a.jpg');
        Storage::disk('public')->assertExists('covers/keep.jpg');
    }

    public function test_deleting_books_removes_only_unused_own_cover_files(): void
    {
        Storage::fake('public');
        $user = $this->actingAsUser();
        $single = $this->bookWithCover($user, 'covers/single.jpg');
        $bulk = $this->bookWithCover($user, 'covers/bulk.jpg');
        $shared = $this->bookWithCover($user, 'covers/shared.jpg');
        $other = $this->bookWithCover($this->createUser(), 'covers/shared.jpg');
        $foreign = $this->bookWithCover($this->createUser(), 'covers/foreign.jpg');

        $this->delete('/books/'.$single->id)->assertRedirect(route('books.index'));
        $this->post(route('books.bulk-delete'), ['book_ids' => [$bulk->id, $shared->id, $foreign->id]])->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing(['covers/single.jpg', 'covers/bulk.jpg']);
        Storage::disk('public')->assertExists(['covers/shared.jpg', 'covers/foreign.jpg']);
        $this->assertModelExists($other);
        $this->assertModelExists($foreign);
    }
}
