<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Family;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeleteAccountTest extends TestCase
{
    private function signIn(array $overrides = []): User
    {
        return $this->actingAsUser(['password' => Hash::make('right-password'), ...$overrides]);
    }

    public function test_user_deletes_the_own_account_with_books_and_covers(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('covers/mine.jpg', 'image');
        $other = Book::factory()->create(['user_id' => $this->createAdmin()->id]);
        $user = $this->signIn();
        $book = Book::factory()->create(['user_id' => $user->id, 'local_cover_path' => 'covers/mine.jpg']);

        $this->delete(route('settings.account.destroy'), ['delete_password' => 'right-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', __('app.delete_account.done'));

        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertModelMissing($book);
        $this->assertModelExists($other);
        Storage::disk('public')->assertMissing('covers/mine.jpg');
    }

    public function test_wrong_or_missing_password_keeps_the_account(): void
    {
        $user = $this->signIn();

        foreach (['wrong', ''] as $password) {
            $this->delete(route('settings.account.destroy'), ['delete_password' => $password])
                ->assertRedirect(route('settings.edit', ['tab' => 'data']))
                ->assertSessionHasErrors(['delete_password' => __('app.delete_account.wrong_password')]);
        }

        $this->assertAuthenticatedAs($user);
        $this->assertModelExists($user);
    }

    public function test_last_admin_cannot_leave_the_instance_without_an_admin(): void
    {
        $admin = $this->signIn(['is_admin' => true]);
        $this->get(route('settings.edit'))->assertSee(__('app.delete_account.last_admin'));

        $this->delete(route('settings.account.destroy'), ['delete_password' => 'right-password'])
            ->assertSessionHasErrors('delete_password');
        $this->assertModelExists($admin);

        $this->createAdmin();
        $this->delete(route('settings.account.destroy'), ['delete_password' => 'right-password']);
        $this->assertModelMissing($admin);
    }

    public function test_deleting_the_owner_dissolves_the_family_but_keeps_its_members(): void
    {
        $owner = $this->signIn();
        $family = Family::create(['name' => 'Family', 'owner_id' => $owner->id]);
        $owner->update(['family_id' => $family->id]);
        $member = $this->createUser(['family_id' => $family->id]);
        $this->get(route('settings.edit'))->assertSee(__('app.delete_account.family_warning'));

        $this->delete(route('settings.account.destroy'), ['delete_password' => 'right-password']);

        $this->assertModelMissing($owner);
        $this->assertModelMissing($family);
        $this->assertNull($member->fresh()->family_id);
    }

    public function test_guests_are_sent_to_the_login(): void
    {
        $this->delete(route('settings.account.destroy'))->assertRedirect(route('login'));
    }

    public function test_all_languages_have_the_same_keys(): void
    {
        foreach (['de', 'fr', 'it', 'pl', 'es'] as $locale) {
            $this->assertSame(array_keys(trans('app.delete_account', [], 'en')), array_keys(trans('app.delete_account', [], $locale)));
        }
    }
}
