<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\ImportHistory;
use App\Models\ReadingChallenge;
use App\Services\GoodreadsImportService;
use App\Services\LibraryImportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FormMessagesTest extends TestCase
{
    public static function locales(): array
    {
        return [['de'], ['fr'], ['it'], ['pl'], ['es']];
    }

    public function test_invalid_amazon_link_shows_the_message_and_keeps_the_input(): void
    {
        $this->actingAsUser(['preferred_language' => 'de']);

        $this->from(route('books.create'))->followingRedirects()
            ->post(route('books.scrape-amazon'), ['amazon_url' => 'https://example.com/book'])
            ->assertOk()
            ->assertSee(trans('app.books.amazon_url_invalid', [], 'de'))
            ->assertSee('value="https://example.com/book"', false);
    }

    public function test_manual_form_shows_the_error_of_every_field(): void
    {
        Http::fake(['*' => Http::response([], 200)]);
        $this->actingAsUser(['preferred_language' => 'de']);

        $response = $this->from(route('books.create', ['q' => 'xyz', 'provider' => 'openlibrary']))->followingRedirects()
            ->post(route('books.store'), [
                'title' => '', 'author' => str_repeat('a', 256), 'isbn' => str_repeat('1', 21), 'isbn13' => str_repeat('1', 21),
                'publisher' => str_repeat('a', 256), 'published_date' => 'never', 'page_count' => -1, 'language' => str_repeat('a', 11),
                'cover_url' => 'x', 'thumbnail' => 'x', 'status' => 'x',
            ])->assertOk();

        foreach (['title', 'author', 'isbn', 'isbn13', 'publisher', 'published_date', 'page_count', 'language', 'cover_url', 'thumbnail', 'status'] as $field) {
            $response->assertSee('id="'.$field.'-error"', false);
        }
        $response->assertSee('Titel muss ausgefüllt werden.')->assertDontSee('field is required');
    }

    #[DataProvider('locales')]
    public function test_validation_messages_exist_in_every_language(string $locale): void
    {
        $english = Arr::except(Arr::dot(require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php')),
            ['custom.attribute-name.rule-name', 'attributes']);
        $translated = Arr::dot(require lang_path("$locale/validation.php"));

        $this->assertSame([], array_diff_key($english, $translated));
        foreach ($english as $key => $text) {
            $this->assertNotSame($text, $translated[$key], $key);
            preg_match_all('/:[a-z]+/', $text, $expected);
            preg_match_all('/:[a-z]+/', strtolower($translated[$key]), $actual);
            $this->assertSame([], array_diff(array_unique($actual[0]), $expected[0]), $key);
        }
    }

    public function test_success_message_appears_once(): void
    {
        $user = $this->actingAsAdmin();
        ReadingChallenge::create(['user_id' => $user->id, 'year' => now()->year, 'goal' => 12]);

        foreach (['settings.edit', 'settings.security', 'challenge.index', 'admin.users', 'admin.settings'] as $route) {
            $this->assertMessageOnce(route($route));
        }
        $this->assertMessageOnce(route('admin.users.edit', $user));
    }

    private function assertMessageOnce(string $url): void
    {
        $html = $this->withSession(['auth.password_confirmed_at' => time(), '_flash' => ['old' => [], 'new' => ['success']], 'success' => 'Only once please'])->get($url)->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'Only once please'), $url);
    }

    public function test_cancelling_an_import_is_confirmed(): void
    {
        $this->actingAsUser(['preferred_language' => 'de']);

        $this->followingRedirects()->post(route('import.cancel'))->assertOk()->assertSee('Import abgebrochen.');
        $html = $this->followingRedirects()->post(route('library.import.cancel'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, trans('app.library_transfer.import_cancelled', [], 'de')));
    }

    public function test_failed_import_returns_to_the_upload_page(): void
    {
        Storage::fake();
        $this->actingAsUser(['preferred_language' => 'de']);
        $path = UploadedFile::fake()->create('books.csv')->store('imports/temp');

        $this->mock(GoodreadsImportService::class);
        $this->withSession(['import_file_path' => $path, 'import_filename' => 'books.csv'])
            ->from(route('import.upload'))->post(route('import.execute'))->assertRedirect(route('import.index'))->assertSessionHasErrors('error');

        $this->withSession(['library_import_path' => $path, 'library_import_filename' => 'books.zip'])
            ->from(route('library.import.upload'))->post(route('library.import.execute'), ['duplicate_strategy' => 'skip'])
            ->assertRedirect(route('library.import'))->assertSessionHasErrors('error');
    }

    public function test_import_page_has_no_link_to_a_missing_page(): void
    {
        $user = $this->actingAsUser();
        ImportHistory::create(['user_id' => $user->id, 'source' => 'goodreads', 'filename' => 'books.csv', 'status' => 'completed']);

        $this->get(route('import.index'))->assertOk()->assertSee('books.csv')->assertDontSee('/import/history', false);
    }

    public function test_settings_open_the_tab_with_the_error(): void
    {
        $user = $this->actingAsUser();

        $this->from(route('settings.edit'))->followingRedirects()->patch(route('settings.update'), [
            'name' => $user->name, 'email' => $user->email, 'preferred_language' => 'en',
            'current_password' => 'wrong', 'password' => 'new-password-1', 'password_confirmation' => 'new-password-1',
        ])->assertSee("activeTab: 'security'", false);
    }

    public function test_slow_forms_lock_their_button_and_show_what_happens(): void
    {
        $user = $this->actingAsUser();
        $book = Book::factory()->for($user)->create();

        $this->get(route('import.index'))->assertSee('data-busy="Uploading …"', false);
        $this->get(route('library.import'))->assertSee('data-busy="Uploading …"', false);
        $this->get(route('books.edit', $book))->assertSee('data-busy="Uploading …"', false)->assertSee('data-warn-unsaved', false);
        $this->get(route('books.create'))->assertSee('data-busy="Searching …"', false)->assertSee('data-busy="Importing …"', false);

        $csv = UploadedFile::fake()->createWithContent('books.csv', "Title,Author\nDune,Frank Herbert\n");
        $this->post(route('import.upload'), ['csv_file' => $csv])->assertOk()
            ->assertSee('data-busy="Importing …"', false)->assertSee('Step 2 of 2');
    }

    public function test_sign_in_mail_and_save_buttons_show_what_happens(): void
    {
        $this->get(route('login'))->assertSee('data-busy="Checking …"', false);

        $user = $this->actingAsUser();
        $book = Book::factory()->for($user)->create();

        $this->get(route('books.edit', $book))->assertSee('data-busy="Saving …"', false)->assertSee('Fetching …');
        Http::fake(['*' => Http::response([], 200)]);
        $this->get(route('books.create', ['q' => 'xyz', 'provider' => 'openlibrary']))->assertSee('data-busy="Saving …"', false);
        $this->get(route('settings.edit'))->assertSee('data-busy="Saving …"', false)->assertSee(__('app.progress.exporting'));
    }

    public function test_messages_after_an_action_use_the_users_language(): void
    {
        $user = $this->actingAsUser(['preferred_language' => 'de']);
        $book = Book::factory()->for($user)->create();

        $this->patch(route('books.status', $book), ['status' => 'read'])->assertSessionHas('success', 'Lesestatus aktualisiert!');
        $this->post(route('challenge.store'), ['goal' => 12, 'year' => 2026])->assertSessionHas('success', 'Leseziel festgelegt!');
        $this->delete(route('books.destroy', $book))->assertSessionHas('success', trans('app.books.book_deleted', [], 'de'));

        foreach (glob(app_path('Http/Controllers/{,*/}*.php'), GLOB_BRACE) as $file) {
            $this->assertDoesNotMatchRegularExpression('/with\(\'(success|error|info)\', ["\'(]?["\'$A-Z]/', file_get_contents($file), $file);
        }
    }

    public function test_admin_user_pages_and_challenge_use_the_users_language(): void
    {
        $admin = $this->actingAsAdmin(['preferred_language' => 'de']);
        $other = $this->createUser();
        ReadingChallenge::create(['user_id' => $admin->id, 'year' => now()->year, 'goal' => 1]);
        Book::factory()->for($admin)->create(['series' => 'Dune', 'status' => 'read', 'finished_at' => now()]);

        $this->get(route('admin.users.edit', $other))->assertOk()->assertSee('Benutzer bearbeiten')->assertSee('Gefahrenbereich')
            ->assertDontSee('Edit User')->assertDontSee('Save Changes')->assertDontSee('app.');
        $this->get(route('admin.users'))->assertOk()->assertSee('Aktionen')->assertDontSee('Actions');
        $this->get(route('books.series', 'Dune'))->assertOk()->assertSee('Bücher in dieser Reihe: 1')->assertDontSee('Back to Books');

        $admin->update(['preferred_language' => 'en']);
        $this->get(route('challenge.index'))->assertOk()->assertSee('Congratulations!')->assertDontSee('Glückwunsch')->assertDontSee('Jahr:');
    }

    public function test_texts_with_apostrophes_do_not_break_confirmations(): void
    {
        foreach (\Illuminate\Support\Facades\File::allFiles(resource_path('views')) as $file) {
            $this->assertDoesNotMatchRegularExpression('/confirm\(\'\{\{/', $file->getContents(), $file->getRelativePathname());
        }
    }
}
