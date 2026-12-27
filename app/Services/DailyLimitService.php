<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Tageslimits, die nicht an einer einzelnen Route hängen. Normale Nutzung erreicht sie nicht.
 */
class DailyLimitService
{
    public const MAILS_PER_RECIPIENT = 10;

    public const MAILS_TOTAL = 500;

    public const UPLOAD_MEGABYTES_PER_USER = 2048;

    private const DAY = 86400;

    /**
     * Zählt eine Mail an diese Adresse. Gilt für Anmelde- und Bestätigungslinks zusammen.
     *
     * @return bool false, wenn heute keine Mail mehr verschickt werden darf
     */
    public function allowMail(string $email): bool
    {
        $recipientKey = 'mail-day:'.hash('sha256', Str::lower($email));

        if (RateLimiter::tooManyAttempts($recipientKey, self::MAILS_PER_RECIPIENT)) {
            return false;
        }

        if (RateLimiter::tooManyAttempts('mail-day-total', self::MAILS_TOTAL)) {
            Log::warning('Daily email limit of the instance reached.');

            return false;
        }

        RateLimiter::hit($recipientKey, self::DAY);
        RateLimiter::hit('mail-day-total', self::DAY);

        return true;
    }

    /**
     * Zählt hochgeladene Dateien nach Größe, nicht nach Anzahl: Es geht um den Speicherplatz.
     *
     * @param  array<\Illuminate\Http\UploadedFile>  $files
     * @return bool false, wenn die Dateien das Tageslimit des Nutzers überschreiten
     */
    public function allowUpload(User $user, array $files): bool
    {
        $key = 'upload-day:'.$user->id;
        $kilobytes = (int) ceil(array_sum(array_map(fn ($file) => $file->getSize(), $files)) / 1024);

        if (RateLimiter::attempts($key) + $kilobytes > self::UPLOAD_MEGABYTES_PER_USER * 1024) {
            return false;
        }

        RateLimiter::increment($key, self::DAY, $kilobytes);

        return true;
    }
}
