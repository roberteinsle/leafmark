<?php

namespace App\Services;

use App\Mail\InvitationConfirmMail;
use App\Mail\InvitationMail;
use App\Mail\InvitationReceivedMail;
use App\Mail\InvitationRequestMail;
use App\Models\Family;
use App\Models\Invitation;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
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
     * Stores a visitor's request and asks for a confirmation of the address. Admins hear nothing yet.
     * A confirmed request for the same address stays as it is, because anybody can enter a foreign address.
     *
     * @param  array{first_name: string, last_name: string, email: string, phone: ?string, message: string}  $data
     * @return bool false if the mail could not be sent, nothing is stored then
     */
    public function request(array $data): bool
    {
        $existing = Invitation::requests()->forEmail($data['email'])->first();

        if ($existing && $existing->status !== Invitation::UNCONFIRMED && ! $existing->isExpired()) {
            return true;
        }

        if (! SystemSetting::isSmtpEnabled() || ! $this->limits->allowConfirmation($data['email'])) {
            return false;
        }

        $token = Str::random(64);

        if (! $this->mail($data['email'], app()->getLocale(), new InvitationConfirmMail(route('invitations.confirm', $token)))) {
            return false;
        }

        $existing?->delete();
        Invitation::create($data + [
            'status' => Invitation::UNCONFIRMED,
            'locale' => app()->getLocale(),
            'token_hash' => Invitation::hash($token),
            'expires_at' => now()->addDays(Invitation::LIFETIME_DAYS),
        ]);

        return true;
    }

    /**
     * Uses the confirmation link up: tells the admins and thanks the visitor.
     */
    public function confirm(string $token): ?Invitation
    {
        $invitation = DB::transaction(function () use ($token) {
            $invitation = Invitation::findValid($token, lock: true, status: Invitation::UNCONFIRMED);
            $invitation?->update(['status' => Invitation::PENDING, 'token_hash' => null, 'expires_at' => null]);

            return $invitation;
        });

        // Somebody who already has an account only needs to sign in
        if (! $invitation || $invitation->account()) {
            $invitation?->delete();

            return $invitation;
        }

        foreach (User::where('is_admin', true)->whereNotNull('email_verified_at')->get() as $admin) {
            if ($this->limits->allowNotification($admin->email)) {
                $this->mail($admin->email, $admin->preferred_language, new InvitationRequestMail($invitation->fullName()));
            }
        }

        if ($this->limits->allowMail($invitation->email)) {
            $this->mail($invitation->email, $invitation->locale, new InvitationReceivedMail());
        }

        return $invitation;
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

        $mail = new InvitationMail(route('invitations.accept', $token), $invitation->inviter?->name, $invitation->family?->name);

        if (! $this->mail($invitation->email, $invitation->locale, $mail)) {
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

    /** Deletes a request and lets its address send a new one at once */
    public function delete(Invitation $invitation): void
    {
        $invitation->delete();
        $this->limits->clearConfirmations($invitation->email);
    }

    private function mail(string $email, ?string $locale, Mailable $mail): bool
    {
        try {
            Mail::to($email)->locale($locale)->send($mail);
        } catch (\Throwable $e) {
            Log::error(class_basename($mail).' failed: '.$e->getMessage());

            return false;
        }

        return true;
    }
}
