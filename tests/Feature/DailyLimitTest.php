<?php

namespace Tests\Feature;

use App\Mail\MagicLinkMail;
use App\Mail\VerifyEmailMail;
use App\Models\LoginToken;
use App\Models\SystemSetting;
use App\Services\DailyLimitService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DailyLimitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
        SystemSetting::set('smtp_enabled', 'true');
    }

    private function image(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('cover.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
    }

    private function requestLink(string $email, int $ip)
    {
        return $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$ip"])
            ->post(route('login.magic.send'), ['email' => $email])
            ->assertSessionHas('status', __('app.magic_link.sent'));
    }

    public function test_mails_per_recipient_are_limited_across_ip_addresses(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();

        for ($i = 1; $i <= DailyLimitService::MAILS_PER_RECIPIENT; $i++) {
            $this->requestLink($user->email, $i);
        }
        $lastToken = LoginToken::where('user_id', $user->id)->value('token_hash');
        $this->requestLink($user->email, 99);

        Mail::assertSent(MagicLinkMail::class, DailyLimitService::MAILS_PER_RECIPIENT);
        // Der zuletzt verschickte Link bleibt gültig
        $this->assertSame($lastToken, LoginToken::where('user_id', $user->id)->value('token_hash'));

        $this->requestLink($other->email, 100);
        Mail::assertSent(MagicLinkMail::class, fn ($mail) => $mail->hasTo($other->email));

        $this->travel(25)->hours();
        $this->requestLink($user->email, 101);
        Mail::assertSent(MagicLinkMail::class, DailyLimitService::MAILS_PER_RECIPIENT + 2);
    }

    public function test_instance_limit_stops_mails_but_not_password_sign_in(): void
    {
        $user = $this->createUser();
        RateLimiter::increment('mail-day-total', 86400, DailyLimitService::MAILS_TOTAL);

        $this->requestLink($user->email, 1);
        $this->actingAs($this->createUser(['email_verified_at' => null]))
            ->post(route('verification.resend'))->assertSessionHas('error');
        Mail::assertNotSent(MagicLinkMail::class);
        Mail::assertNotSent(VerifyEmailMail::class);

        auth()->logout();
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.setup'));
    }

    public function test_cover_uploads_are_limited_by_volume_per_user(): void
    {
        $user = $this->actingAsUser();
        $book = $user->books()->create(['title' => 'Dune', 'status' => 'read', 'added_at' => now()]);
        $upload = fn ($book) => $this->post(route('books.covers.upload', $book), ['cover_images' => [$this->image()]]);

        // Viele einzelne Bilder sind kein Problem
        for ($i = 0; $i < 30; $i++) {
            $upload($book)->assertSessionHas('success');
        }

        RateLimiter::increment('upload-day:'.$user->id, 86400, DailyLimitService::UPLOAD_MEGABYTES_PER_USER * 1024);
        $upload($book)->assertSessionHas('error', __('app.books.upload_limit_reached'));
        $this->put(route('books.update', $book), [
            'title' => 'Dune', 'status' => 'read', 'cover_image' => $this->image(),
        ])->assertSessionHas('error');
        $this->assertSame(30, $book->covers()->count());

        // Bearbeiten ohne Bild und andere Nutzer sind nicht betroffen
        $this->put(route('books.update', $book), ['title' => 'Dune 2', 'status' => 'read'])->assertSessionMissing('error');
        $other = $this->actingAsUser();
        $upload($other->books()->create(['title' => 'Momo', 'status' => 'read', 'added_at' => now()]))->assertSessionHas('success');
    }
}
