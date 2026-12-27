<?php

namespace App\Http\Middleware;

use App\Services\EmailVerificationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sperrt Konten mit unbestätigter E-Mail-Adresse, solange die Instanz Mails versenden kann.
 * Ohne SMTP könnte niemand bestätigen, deshalb gilt die Sperre dann nicht.
 */
class EnsureEmailIsVerified
{
    public function __construct(private EmailVerificationService $verification)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->email_verified_at && $this->verification->isRequired()) {
            return $request->expectsJson()
                ? abort(403, __('app.verify_email.title'))
                : redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
