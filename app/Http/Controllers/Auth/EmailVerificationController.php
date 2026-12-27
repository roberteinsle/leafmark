<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Bestätigung der E-Mail-Adresse.
 *
 * Der Link aus der Mail zeigt nur eine Seite mit Knopf (wie beim Magic Link), damit
 * Link-Scanner nichts bestätigen. Er meldet niemanden an und geht auch auf einem anderen Gerät.
 */
class EmailVerificationController extends Controller
{
    public function __construct(private EmailVerificationService $verification)
    {
    }

    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->email_verified_at || ! $this->verification->isRequired()) {
            return redirect()->route('books.index');
        }

        return view('auth.verify-email', ['email' => $request->user()->email]);
    }

    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->email_verified_at || ! $this->verification->isRequired()) {
            return redirect()->route('books.index');
        }

        return $this->verification->send($request->user())
            ? back()->with('success', __('app.verify_email.resent'))
            : back()->with('error', __('app.verify_email.send_failed'));
    }

    public function show(Request $request): View|RedirectResponse
    {
        $token = $this->token($request);
        $resolved = $this->verification->resolve($token);

        if (! $resolved) {
            return $this->invalid($request);
        }

        return view('auth.verify-email-confirm', ['token' => $token, 'email' => $resolved['email']]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $this->verification->confirm($this->token($request));

        if (! $user) {
            return $this->invalid($request);
        }

        return redirect()
            ->route($request->user()?->is($user) ? 'books.index' : 'login')
            ->with('success', __('app.verify_email.confirmed'));
    }

    private function token(Request $request): string
    {
        $token = $request->input('token');

        return is_string($token) ? $token : '';
    }

    private function invalid(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Auf der Hinweisseite lässt sich ein neuer Link anfordern
        return redirect()
            ->route(match (true) {
                $user === null => 'login',
                $user->email_verified_at === null => 'verification.notice',
                default => 'books.index',
            })
            ->with('error', __('app.verify_email.invalid'));
    }
}
