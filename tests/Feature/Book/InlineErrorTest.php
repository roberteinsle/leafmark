<?php

namespace Tests\Feature\Book;

use App\Models\Book;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InlineErrorTest extends TestCase
{
    public function test_views_never_use_browser_alerts(): void
    {
        foreach (File::allFiles(resource_path()) as $file) {
            $this->assertDoesNotMatchRegularExpression('/\balert\((?!\))/', $file->getContents(), $file->getRelativePathname());
        }
    }

    public function test_pages_contain_the_places_for_error_messages(): void
    {
        $book = Book::factory()->for($this->actingAsUser())->create();

        $this->get(route('books.edit', $book))->assertOk()->assertSee('id="cover-files-error"', false);
        $this->get(route('books.index'))->assertOk()
            ->assertSee('id="add-tags-error"', false)
            ->assertSee('id="remove-tag-error"', false);
    }
}
