<?php

namespace Tests\Feature\Auth;

use App\Mail\MagicLinkMail;
use App\Mail\VerifyEmailMail;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        SystemSetting::set('smtp_enabled', 'true');
    }

    private function register(string $email = 'new@example.com')
    {
        return $this->post('/register', [
            'name' => 'New User',
            'email' => $email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
    }

    private function sentUrl(string $to): string
    {
        return Mail::sent(VerifyEmailMail::class, fn ($mail) => $mail->hasTo($to))->last()->url;
    }

    private function tokenFrom(string $url): string
    {
        parse_str(parse_url($url, PHP_URL_QUERY), $query);

        return $query['token'];
    }

    public function test_registration_requires_confirmation_before_the_app_can_be_used(): void
    {
        $this->createUser();
        $this->register()->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'new@example.com')->first();
        $this->assertNull($user->email_verified_at);
        $this->get(route('verification.notice'))->assertOk()->assertSee('new@example.com');

        foreach (['books.index', 'settings.edit', 'family.index', 'library.export', 'admin.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('verification.notice'));
        }
        $this->getJson(route('books.index'))->assertForbidden();

        // GET (z. B. durch Link-Scanner) bestätigt noch nichts
        $url = $this->sentUrl('new@example.com');
        $this->get($url)->assertOk()->assertSee(__('app.verify_email.confirm_button'));
        $this->assertNull($user->fresh()->email_verified_at);

        $this->post(route('verification.confirm.submit'), ['token' => $this->tokenFrom($url)])
            ->assertRedirect(route('books.index'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->actingAs($user->fresh())->get(route('books.index'))->assertOk();
        $this->get(route('verification.notice'))->assertRedirect(route('books.index'));
    }

    public function test_link_works_on_another_device_without_signing_in(): void
    {
        $this->createUser();
        $this->register();
        $token = $this->tokenFrom($this->sentUrl('new@example.com'));
        $this->post(route('logout'));

        $this->post(route('verification.confirm.submit'), ['token' => $token])->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotNull(User::where('email', 'new@example.com')->first()->email_verified_at);

        // Nur einmal gültig
        $this->post(route('verification.confirm.submit'), ['token' => $token])->assertSessionHas('error');
    }

    public function test_expired_and_forged_links_are_rejected(): void
    {
        $user = $this->createUser(['email_verified_at' => null]);
        $this->actingAs($user)->post(route('verification.resend'))->assertSessionHas('success');
        $token = $this->tokenFrom($this->sentUrl($user->email));

        foreach (['', 'nonsense', encrypt(['user' => $user->id]), encrypt('text')] as $bad) {
            $this->post(route('verification.confirm.submit'), ['token' => $bad])->assertSessionHas('error');
        }

        $this->travel(61)->minutes();
        $this->get(route('verification.confirm', ['token' => $token]))->assertRedirect(route('verification.notice'));
        $this->post(route('verification.confirm.submit'), ['token' => $token])->assertSessionHas('error');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_number_of_mails_per_account_is_limited(): void
    {
        $user = $this->actingAsUser(['email_verified_at' => null]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('verification.resend'))->assertSessionHas('success');
        }
        $this->post(route('verification.resend'))->assertSessionHas('error');
        Mail::assertSent(VerifyEmailMail::class, 5);
    }

    public function test_admin_email_becomes_admin_only_after_confirmation(): void
    {
        config(['app.admin_email' => 'admin@example.com']);
        $this->createUser();
        $this->register('admin@example.com');

        $user = User::where('email', 'admin@example.com')->first();
        $this->assertFalse($user->is_admin);

        $this->post(route('verification.confirm.submit'), ['token' => $this->tokenFrom($this->sentUrl('admin@example.com'))]);
        $this->assertTrue($user->fresh()->is_admin);
    }

    public function test_without_smtp_registration_works_as_before(): void
    {
        SystemSetting::set('smtp_enabled', 'false');
        $this->createUser();

        $this->register()->assertRedirect(route('books.index'));
        $this->assertNotNull(User::where('email', 'new@example.com')->first()->email_verified_at);
        Mail::assertNothingSent();

        // Auch ein unbestätigtes Konto wird ohne SMTP nicht ausgesperrt
        $this->actingAsUser(['email_verified_at' => null]);
        $this->get(route('books.index'))->assertOk();
    }

    public function test_magic_link_for_unverified_account_sends_confirmation_instead(): void
    {
        $user = $this->createUser(['email_verified_at' => null]);

        $this->post(route('login.magic.send'), ['email' => $user->email])
            ->assertSessionHas('status', __('app.magic_link.sent'));

        Mail::assertNotSent(MagicLinkMail::class);
        Mail::assertSent(VerifyEmailMail::class, 1);
    }

    public function test_changed_address_applies_only_after_confirmation(): void
    {
        $user = $this->actingAsUser(['email' => 'old@example.com']);

        $this->patch('/settings', ['name' => 'New Name', 'email' => 'changed@example.com', 'preferred_language' => 'de'])
            ->assertRedirect(route('settings.edit'));

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('old@example.com', $user->email);

        $token = $this->tokenFrom($this->sentUrl('changed@example.com'));
        $this->post(route('verification.confirm.submit'), ['token' => $token])->assertRedirect(route('books.index'));
        $this->assertSame('changed@example.com', $user->fresh()->email);
    }

    public function test_changed_address_is_rejected_when_taken_in_the_meantime(): void
    {
        $user = $this->actingAsUser(['email' => 'old@example.com']);
        $this->patch('/settings', ['name' => 'Name', 'email' => 'changed@example.com', 'preferred_language' => 'en']);
        $this->createUser(['email' => 'changed@example.com']);

        $this->post(route('verification.confirm.submit'), ['token' => $this->tokenFrom($this->sentUrl('changed@example.com'))])
            ->assertSessionHas('error');
        $this->assertSame('old@example.com', $user->fresh()->email);
    }
}
