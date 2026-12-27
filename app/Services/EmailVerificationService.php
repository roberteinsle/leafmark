<?php

namespace App\Services;

use App\Mail\VerifyEmailMail;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Bestätigung von E-Mail-Adressen, bei der Registrierung und beim Ändern der Adresse.
 *
 * Nur aktiv, wenn SMTP eingerichtet ist. Der Link enthält ein verschlüsseltes Token (APP_KEY),
 * das an die bisherige Adresse des Kontos gebunden ist. Es braucht deshalb keine eigene Tabelle.
 */
class EmailVerificationService
{
    public const LIFETIME_MINUTES = 60;

    private const PURPOSE = 'verify-email';

    private const MAX_MAILS_PER_HOUR = 5;

    public function __construct(private DailyLimitService $limits)
    {
    }

    public function isRequired(): bool
    {
        return SystemSetting::isSmtpEnabled();
    }

    /**
     * Schickt den Bestätigungslink an die Adresse des Kontos oder an eine neue Adresse.
     *
     * @return bool false, wenn das Limit erreicht ist oder der Versand scheitert
     */
    public function send(User $user, ?string $newEmail = null): bool
    {
        $email = $newEmail ?? $user->email;
        $key = 'verify-email:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, self::MAX_MAILS_PER_HOUR)) {
            return false;
        }
        RateLimiter::hit($key, 3600);

        if (! $this->limits->allowMail($email)) {
            return false;
        }

        $token = Crypt::encrypt([
            'purpose' => self::PURPOSE,
            'user' => $user->id,
            'from' => $user->email,
            'to' => $email,
            'expires' => now()->addMinutes(self::LIFETIME_MINUTES)->getTimestamp(),
        ]);

        try {
            Mail::to($email)
                ->locale($user->preferred_language)
                ->send(new VerifyEmailMail(route('verification.confirm', ['token' => $token]), $email));
        } catch (\Throwable $e) {
            Log::error('Verification email failed: '.$e->getMessage());

            return false;
        }

        return true;
    }

    /**
     * Prüft ein Token, ohne es einzulösen.
     *
     * @return array{user: User, email: string}|null
     */
    public function resolve(string $token): ?array
    {
        try {
            $data = Crypt::decrypt($token);
        } catch (DecryptException) {
            return null;
        }

        if (! is_array($data) || ($data['purpose'] ?? null) !== self::PURPOSE || $data['expires'] < now()->getTimestamp()) {
            return null;
        }

        $user = User::find($data['user']);

        // Ungültig, sobald die Adresse geändert oder bestätigt wurde
        if (! $user || $user->email !== $data['from'] || ($data['to'] === $user->email && $user->email_verified_at)) {
            return null;
        }

        if ($data['to'] !== $user->email && User::where('email', $data['to'])->exists()) {
            return null;
        }

        return ['user' => $user, 'email' => $data['to']];
    }

    /**
     * Löst das Token ein: übernimmt die Adresse und markiert sie als bestätigt.
     */
    public function confirm(string $token): ?User
    {
        $resolved = $this->resolve($token);

        if (! $resolved) {
            return null;
        }

        ['user' => $user, 'email' => $email] = $resolved;

        $isRegistration = $email === $user->email;
        $user->forceFill(['email' => $email, 'email_verified_at' => now()]);

        // ADMIN_EMAIL macht erst zum Admin, wenn die Adresse bei der Registrierung bestätigt wurde
        if ($isRegistration && config('app.admin_email') && $email === config('app.admin_email')) {
            $user->is_admin = true;
        }

        $user->save();

        return $user;
    }
}
