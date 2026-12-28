<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Family;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TranslatedPagesTest extends TestCase
{
    use RefreshDatabase;

    public static function locales(): array
    {
        return [['de'], ['fr'], ['it'], ['pl'], ['es']];
    }

    #[DataProvider('locales')]
    public function test_tag_and_registration_texts_exist_in_every_language(string $locale): void
    {
        foreach (['tags', 'register'] as $group) {
            $this->assertSame(
                array_keys(\Arr::dot(trans("app.$group", [], 'en'))),
                array_keys(\Arr::dot(trans("app.$group", [], $locale))),
            );
        }
    }

    public function test_tag_pages_use_the_users_language(): void
    {
        $user = User::factory()->create(['preferred_language' => 'de']);
        $tag = Tag::factory()->create(['user_id' => $user->id]);
        $tag->books()->attach(Book::factory()->create(['user_id' => $user->id])->id);

        $this->actingAs($user)->get(route('tags.index'))
            ->assertSee('Neuen Tag anlegen')->assertSee('1 Buch')->assertDontSee('Create New Tag');
        $this->actingAs($user)->get(route('tags.create'))->assertSee('Farbe des Tags');
        $this->actingAs($user)->get(route('tags.edit', $tag))->assertSee('Änderungen speichern');
        $this->actingAs($user)->get(route('tags.show', $tag))->assertSee('1 Buch mit diesem Tag');
    }

    public function test_registration_page_is_translated(): void
    {
        config(['app.locale' => 'de']);

        $this->get(route('register'), ['Accept-Language' => 'de-DE'])
            ->assertSee('Konto anlegen')->assertSee('Passwort bestätigen')->assertDontSee('Create your account');
    }

    public function test_family_page_shows_counts_without_plural_markup(): void
    {
        $user = User::factory()->create(['preferred_language' => 'de']);
        $family = Family::create(['name' => 'Buchclub', 'owner_id' => $user->id]);
        $user->update(['family_id' => $family->id]);
        User::factory()->create(['family_id' => $family->id]);
        Book::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->get(route('family.index'))
            ->assertSee('2 Mitglieder')->assertSee('1 Buch')->assertSee('0 Bücher')->assertDontSee('{1}');
    }
}
