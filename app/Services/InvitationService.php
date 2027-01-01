<?php

namespace App\Services;

use App\Mail\InvitationMail;
use App\Mail\InvitationRequestMail;
use App\Models\Family;
use App\Models\Invitation;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class InvitationService
{
    public const CLUB_INVITATIONS_PER_DAY = 10;

    public function __construct(private DailyLimitService $limits)
    {
    }

    /**
     * Stores a visitor's request and tells the admins. A second request for the same address changes
     * nothing while the first one is open, decided or invited: anybody can enter a foreign address.
     *
     * @param  array{first_name: string, last_name: string, email: string, phone: ?string, message: string}  $data
     */
    public function request(array $data): void
    {
        $existing = Invitation::requests()->forEmail($data['email'])->first();

        if ($existing && ! $existing->isExpired()) {
            return;
        }

        $existing?->delete();
        $invitation = Invitation::create($data + ['status' => Invitation::PENDING, 'locale' => app()->getLocale()]);

        foreach (User::where('is_admin', true)->whereNotNull('email_verified_at')->get() as $admin) {
            if (! SystemSetting::isSmtpEnabled() || ! $this->limits->allowNotification($admin->email)) {
                continue;
            }

            try {
                Mail::to($admin->email)->locale($admin->preferred_language)->send(new InvitationRequestMail($invitation->fullName()));
            } catch (\Throwable $e) {
                Log::error('Invitation request notification failed: '.$e->getMessage());
            }
        }
    }

    /**
     * Sends a new link; an older link of the same invitation stops working.
     *
     * @return bool false if the mail could not be sent, the invitation then stays as it was
     */
    public function send(Invitation $invitation): bool
    {
        if (! SystemSetting::isSmtpEnabled() || ! $this->limits->allowMail($invitation->email)) {
            return false;
        }

        $token = Str::random(64);

        try {
            Mail::to($invitation->email)->locale($invitation->locale)->send(new InvitationMail(
                route('invitations.accept', $token),
                $invitation->inviter?->name,
                $invitation->family?->name,
            ));
        } catch (\Throwable $e) {
            Log::error('Invitation email failed: '.$e->getMessage());

            return false;
        }

        $invitation->fill([
            'status' => Invitation::INVITED,
            'token_hash' => Invitation::hash($token),
            'expires_at' => now()->addDays(Invitation::LIFETIME_DAYS),
            'decided_at' => now(),
        ])->save();

        return true;
    }

    public function reject(Invitation $invitation): void
    {
        $invitation->update([
            'status' => Invitation::REJECTED,
            'token_hash' => null,
            'expires_at' => null,
            'decided_at' => now(),
        ]);
    }

    /**
     * Invites somebody to a book club. Works the same whether or not the address has an account,
     * so the owner cannot find out who uses this instance.
     */
    public function inviteToClub(User $owner, Family $family, string $email): bool
    {
        $key = 'club-invitations:'.$owner->id;

        if (RateLimiter::tooManyAttempts($key, self::CLUB_INVITATIONS_PER_DAY)) {
            return false;
        }
        RateLimiter::hit($key, 86400);

        $invitation = Invitation::where('family_id', $family->id)->forEmail($email)->first()
            ?? new Invitation(['email' => $email, 'family_id' => $family->id]);

        return $this->send($invitation->fill(['invited_by' => $owner->id, 'locale' => $owner->preferred_language ?: app()->getLocale()]));
    }
}
