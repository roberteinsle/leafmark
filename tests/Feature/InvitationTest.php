<?php

namespace Tests\Feature;

use App\Mail\InvitationMail;
use App\Mail\InvitationRequestMail;
use App\Models\Family;
use App\Models\Invitation;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\DailyLimitService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        SystemSetting::set('smtp_enabled', 'true');
        SystemSetting::set('registration_mode', 'invitation');
    }

    private function details(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Erika', 'last_name' => 'Mustermann', 'email' => 'erika@example.com',
            'phone' => '', 'message' => 'From the choir',
        ], $overrides);
    }

    private function invitation(array $overrides = []): Invitation
    {
        return Invitation::create($overrides + ['status' => Invitation::PENDING, 'locale' => 'de'] + $this->details());
    }

    /** @return string path of the link in the mail */
    private function link(): string
    {
        $url = null;
        Mail::assertSent(InvitationMail::class, function (InvitationMail $mail) use (&$url) {
            $url = $mail->url;

            return true;
        });

        return parse_url($url, PHP_URL_PATH);
    }

    private function register(string $token, array $overrides = [])
    {
        return $this->post('/register', $overrides + [
            'invitation' => $token, 'name' => 'Erika', 'password' => 'password123', 'password_confirmation' => 'password123',
        ]);
    }

    public function test_nobody_gets_an_account_without_an_invitation(): void
    {
        $account = ['name' => 'X', 'email' => 'x@example.com', 'password' => 'password123', 'password_confirmation' => 'password123'];

        $this->get('/register')->assertRedirect(route('invitations.request'));
        $this->post('/register', $account)->assertRedirect(route('invitations.request'));
        $this->post('/register', $account + ['invitation' => 'wrong'])->assertRedirect(route('login'));
        $this->post('/login/magic', ['email' => 'x@example.com']);
        $this->post('/user/passkeys', [])->assertRedirect(route('login'));

        $this->assertSame(0, User::count());
        Mail::assertNothingSent();
    }

    public function test_request_is_stored_and_admins_are_told_only_the_name(): void
    {
        $admin = $this->createAdmin();
        $this->createUser();

        $this->get(route('invitations.request'))->assertOk();
        $this->post(route('invitations.request'), $this->details(['phone' => '0123']))->assertRedirect(route('invitations.request'));

        $this->assertDatabaseHas('invitations', ['email' => 'erika@example.com', 'phone' => '0123', 'status' => 'pending']);
        Mail::assertSentCount(1);
        Mail::assertSent(InvitationRequestMail::class, function ($mail) use ($admin) {
            $html = $mail->render();

            return $mail->hasTo($admin->email) && str_contains($html, 'Erika Mustermann')
                && ! str_contains($html, 'erika@example.com') && ! str_contains($html, 'choir');
        });
    }

    public function test_phone_is_optional_and_the_rest_is_required(): void
    {
        $this->post(route('invitations.request'), [])->assertSessionHasErrors(['first_name', 'last_name', 'email', 'message'])
            ->assertSessionDoesntHaveErrors('phone');
    }

    public function test_bots_and_repeated_requests_change_nothing(): void
    {
        $this->post(route('invitations.request'), $this->details(['website' => 'spam']))->assertSessionHas('requested');
        $this->assertSame(0, Invitation::count());

        $this->post(route('invitations.request'), $this->details());
        $this->post(route('invitations.request'), $this->details(['email' => 'ERIKA@example.com', 'message' => 'Other']))->assertSessionHas('requested');
        $this->assertSame('From the choir', Invitation::sole()->message);

        Invitation::sole()->update(['status' => 'invited', 'expires_at' => now()->subDay()]);
        $this->post(route('invitations.request'), $this->details(['message' => 'Again']));
        $this->assertSame(['pending', 'Again'], [Invitation::sole()->status, Invitation::sole()->message]);
    }

    public function test_request_notifications_do_not_use_up_sign_in_mails(): void
    {
        $admin = $this->createAdmin();
        for ($i = 0; $i < DailyLimitService::NOTIFICATIONS_PER_RECIPIENT; $i++) {
            $this->assertTrue(app(DailyLimitService::class)->allowNotification($admin->email));
        }

        $this->post(route('invitations.request'), $this->details());

        $this->assertSame(1, Invitation::count());
        Mail::assertNothingSent();
        $this->assertTrue(app(DailyLimitService::class)->allowMail($admin->email));
    }

    public function test_form_only_exists_in_invitation_mode_and_shows_the_configured_name(): void
    {
        $this->get(route('invitations.request'))->assertSee(__('app.invitation.message_operator'));
        SystemSetting::set('invitation_contact_name', 'Alex');
        $this->get(route('invitations.request'))->assertSee('How do you know Alex?');

        foreach ([['registration_mode', 'open'], ['registration_enabled', 'false']] as [$key, $value]) {
            SystemSetting::set('registration_mode', 'invitation');
            SystemSetting::set($key, $value);
            $this->get(route('invitations.request'))->assertNotFound();
            $this->post(route('invitations.request'), $this->details())->assertNotFound();
        }
    }

    public function test_admin_invites_and_the_link_creates_exactly_one_confirmed_account(): void
    {
        $invitation = $this->invitation();
        $this->actingAsAdmin();
        $this->get(route('admin.index'))->assertSee('1 open request');
        $this->get(route('admin.invitations'))->assertOk()->assertSee('From the choir');
        $this->post(route('admin.invitations.invite', $invitation))->assertSessionHas('success');
        auth()->logout();

        $link = $this->link();
        $token = basename($link);
        $this->assertStringNotContainsString($token, json_encode($invitation->fresh()->getAttributes()));
        $this->assertTrue($invitation->fresh()->expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)));

        // Opening the link (also by a mail scanner) does not use it up
        $this->get($link)->assertOk();
        $this->get($link)->assertOk()->assertSee('erika@example.com')->assertSee('Erika Mustermann');

        // The address in the form is ignored
        $this->register($token, ['email' => 'other@example.com'])->assertRedirect(route('books.index'));
        $user = User::where('email', 'erika@example.com')->sole();
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->is_admin);
        $this->assertSame(0, Invitation::count());

        auth()->logout();
        $this->register($token)->assertRedirect(route('login'));
        $this->get($link)->assertRedirect(route('login'));
        $this->assertSame(2, User::count());
    }

    public function test_expired_rejected_and_replaced_links_do_not_work(): void
    {
        $token = str_repeat('a', 64);
        $invitation = $this->invitation(['status' => 'invited', 'token_hash' => Invitation::hash($token), 'expires_at' => now()->subMinute()]);
        $this->register($token)->assertRedirect(route('login'));

        $invitation->update(['expires_at' => now()->addDay()]);
        SystemSetting::set('registration_enabled', 'false');
        $this->register($token)->assertForbidden();
        $this->get(route('invitations.accept', $token))->assertRedirect(route('login'));
        SystemSetting::set('registration_enabled', 'true');

        $this->actingAsAdmin();
        $this->post(route('admin.invitations.invite', $invitation));
        auth()->logout();
        $this->register($token)->assertRedirect(route('login'));

        $new = basename($this->link());
        $this->actingAsAdmin();
        $this->post(route('admin.invitations.reject', $invitation))->assertSessionHas('success');
        auth()->logout();
        $this->register($new)->assertRedirect(route('login'));
        $this->assertDatabaseMissing('users', ['email' => 'erika@example.com']);
    }

    public function test_only_admins_decide(): void
    {
        $invitation = $this->invitation();
        $this->post(route('admin.invitations.invite', $invitation))->assertRedirect(route('login'));

        $this->actingAsUser();
        $this->get(route('admin.invitations'))->assertForbidden();
        $this->post(route('admin.invitations.invite', $invitation))->assertForbidden();
        $this->post(route('admin.invitations.reject', $invitation))->assertForbidden();
        $this->assertSame('pending', $invitation->fresh()->status);
    }

    public function test_failed_mail_leaves_the_request_open(): void
    {
        SystemSetting::set('smtp_enabled', 'false');
        $invitation = $this->invitation();
        $this->actingAsAdmin();

        $this->post(route('admin.invitations.invite', $invitation))->assertSessionHas('error');
        $this->assertSame('pending', $invitation->fresh()->status);
    }

    public function test_addresses_with_an_account_are_marked_for_the_admin_only(): void
    {
        $this->createUser(['email' => 'Erika@example.com']);
        $this->post(route('invitations.request'), $this->details())->assertSessionHas('requested');
        $this->actingAsAdmin();

        $this->get(route('admin.invitations'))->assertSee(__('app.invitation.admin_has_account'));
        $this->post(route('admin.invitations.invite', Invitation::sole()))->assertSessionHas('error');
        Mail::assertNotSent(InvitationMail::class);
    }

    public function test_old_requests_are_deleted_by_a_page_view(): void
    {
        $this->invitation(['email' => 'a@example.com', 'status' => 'rejected', 'decided_at' => now()->subDays(31)]);
        $this->invitation(['email' => 'b@example.com', 'status' => 'invited', 'expires_at' => now()->subDays(31)]);
        $this->invitation(['email' => 'c@example.com', 'status' => 'rejected', 'decided_at' => now()->subDays(29)]);
        $this->invitation(['email' => 'd@example.com']);

        $this->get('/login')->assertOk();

        $this->assertSame(['c@example.com', 'd@example.com'], Invitation::orderBy('email')->pluck('email')->all());
    }

    public function test_club_owner_brings_in_new_people(): void
    {
        $owner = $this->actingAsUser(['name' => 'Alex']);
        $family = Family::create(['name' => 'Monday readers', 'owner_id' => $owner->id]);
        $owner->update(['family_id' => $family->id]);

        $this->get(route('family.index'))->assertSee(__('app.invitation.club_title'));
        $this->post(route('family.invitations.store'), ['email' => 'erika@example.com'])->assertSessionHas('success');
        $this->get(route('family.index'))->assertSee('erika@example.com');
        Mail::assertSent(InvitationMail::class, fn ($mail) => str_contains($mail->render(), 'Alex') && str_contains($mail->render(), 'Monday readers'));
        auth()->logout();

        $this->register(basename($this->link()))->assertRedirect(route('books.index'));
        $this->assertSame($family->id, User::where('email', 'erika@example.com')->sole()->family_id);

        // Club invitations are not requests: admins neither see nor change them
        $this->actingAs($owner);
        $this->post(route('family.invitations.store'), ['email' => 'kim@example.com']);
        $invitation = Invitation::sole();
        $this->get(route('family.index')); // shows the flash message with the address
        $this->actingAsAdmin();
        $this->get(route('admin.invitations'))->assertDontSee('kim@example.com');
        $this->post(route('admin.invitations.invite', $invitation))->assertNotFound();
        $this->delete(route('family.invitations.destroy', $invitation))->assertNotFound();
        $this->actingAs($owner)->delete(route('family.invitations.destroy', $invitation))->assertSessionHas('success');
        $this->assertSame(0, Invitation::count());
    }

    public function test_club_invitation_for_an_existing_account_shows_the_join_code(): void
    {
        $member = $this->createUser(['email' => 'erika@example.com']);
        $owner = $this->actingAsUser();
        $family = Family::create(['name' => 'Club', 'owner_id' => $owner->id]);
        $owner->update(['family_id' => $family->id]);
        $this->post(route('family.invitations.store'), ['email' => 'erika@example.com'])->assertSessionHas('success');

        $this->actingAs($member)->get($this->link())->assertOk()->assertSee($family->join_code);
    }

    public function test_only_club_owners_invite_and_only_in_invitation_mode(): void
    {
        $owner = $this->createUser();
        $family = Family::create(['name' => 'Club', 'owner_id' => $owner->id]);
        $owner->update(['family_id' => $family->id]);

        $this->actingAsUser(['family_id' => $family->id]);
        $this->post(route('family.invitations.store'), ['email' => 'x@example.com'])->assertForbidden();
        $this->actingAsUser();
        $this->post(route('family.invitations.store'), ['email' => 'x@example.com'])->assertForbidden();

        SystemSetting::set('registration_mode', 'open');
        $this->actingAs($owner)->post(route('family.invitations.store'), ['email' => 'x@example.com'])->assertForbidden();
        $this->get(route('family.index'))->assertDontSee(__('app.invitation.club_title'));
        Mail::assertNothingSent();
    }

    public function test_settings_need_smtp_for_invitation_mode(): void
    {
        $this->actingAsAdmin();
        $data = ['registration_enabled' => '1', 'registration_mode' => 'invitation', 'invitation_contact_name' => 'Alex'];
        SystemSetting::set('registration_mode', 'open');
        SystemSetting::set('smtp_enabled', 'false');

        $this->patch(route('admin.settings.update'), $data)->assertSessionHasErrors('registration_mode');
        $this->assertFalse(SystemSetting::isInvitationOnly());

        SystemSetting::set('smtp_enabled', 'true');
        $this->patch(route('admin.settings.update'), $data)->assertSessionHasNoErrors();
        $this->assertTrue(SystemSetting::isInvitationOnly());
        $this->get(route('admin.settings'))->assertOk()->assertSee('Alex');
    }

    public function test_start_pages_offer_the_invitation_instead_of_an_account(): void
    {
        foreach ([null, 'owner/leafmark'] as $repository) {
            config(['app.project_repository' => $repository]);
            foreach (['/', '/login'] as $path) {
                $this->get($path)->assertOk()->assertSee(route('invitations.request'))->assertDontSee(route('register'));
            }
        }

        $this->get('/')->assertSee('id="start"', false)->assertSee(__('app.landing.faq.items.invitation.answer'))
            ->assertSee(config('app.server_guide_url'));
        $this->get('/llms.txt')->assertSee('/invitation)', false);

        SystemSetting::set('registration_mode', 'open');
        $this->get('/')->assertDontSee('id="start"', false)->assertDontSee(route('invitations.request'));
    }

    public function test_privacy_policy_and_terms_describe_invitations(): void
    {
        SystemSetting::set('legal_published', 'true');

        $this->get('/datenschutz?lang=de')->assertSee('Einladungen</h3>', false)->assertSee('30 Tage nach der Ablehnung');
        $this->get('/datenschutz?lang=en')->assertSee('Invitations</h3>', false);
        $this->get('/nutzungsbedingungen?lang=de')->assertSee('nur mit einer Einladung');
        $this->get('/nutzungsbedingungen?lang=en')->assertSee('with an invitation');
        $this->get(route('invitations.request'))->assertSee(route('legal.privacy'));

        SystemSetting::set('registration_mode', 'open');
        $this->get('/datenschutz?lang=de')->assertDontSee('Einladungen</h3>', false);
    }

    public function test_all_languages_have_the_same_keys(): void
    {
        $keys = fn ($locale) => array_keys(Arr::dot(trans('app.invitation', [], $locale)));

        foreach (['de', 'fr', 'it', 'pl', 'es'] as $locale) {
            $this->assertSame($keys('en'), $keys($locale));
        }
    }
}
