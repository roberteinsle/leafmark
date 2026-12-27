<?php

namespace Tests\Feature\Book;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookTableViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_table_view_shows_the_translated_status(): void
    {
        $user = User::factory()->create(['preferred_language' => 'en']);
        $user->books()->create(['title' => 'Dune', 'status' => 'want_to_read', 'added_at' => now()]);

        $this->actingAs($user)->post(route('books.toggle-view-mode'), ['shelf' => 'all', 'view_mode' => 'table']);

        $this->actingAs($user)->get(route('books.index'))
            ->assertOk()
            ->assertSee('<table', false)
            ->assertDontSee('app.bookswant_to_read');
    }
}
