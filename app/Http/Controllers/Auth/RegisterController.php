<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\User;
use App\Models\SystemSetting;
use App\Services\EmailVerificationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showRegistrationForm(Request $request): View|RedirectResponse
    {
        // Check if registration is enabled
        if (!SystemSetting::isRegistrationEnabled()) {
            abort(403, __('app.register.disabled'));
        }

        if (SystemSetting::isInvitationOnly()) {
            return redirect()->route('invitations.request');
        }

        return view('auth.register');
    }

    public function register(Request $request, EmailVerificationService $verification): RedirectResponse
    {
        // Check if registration is enabled
        if (!SystemSetting::isRegistrationEnabled()) {
            abort(403, __('app.register.disabled'));
        }

        if ($request->filled('invitation')) {
            return $this->registerInvited($request);
        }

        // No account without an invitation
        if (SystemSetting::isInvitationOnly()) {
            return redirect()->route('invitations.request');
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Check registration mode
        $registrationMode = SystemSetting::getRegistrationMode();

        if ($registrationMode === 'domain') {
            // Check if email domain is allowed
            if (!SystemSetting::isEmailDomainAllowed($request->email)) {
                return back()->withErrors([
                    'email' => __('app.register.domain_not_allowed'),
                ])->withInput();
            }
        }

        if ($registrationMode === 'code') {
            // Check registration code
            $request->validate([
                'registration_code' => ['required', 'string'],
            ]);

            if ($request->registration_code !== SystemSetting::getRegistrationCode()) {
                return back()->withErrors([
                    'registration_code' => __('app.register.invalid_code'),
                ])->withInput();
            }
        }

        // Check if this is the first user (will become admin)
        $isFirstUser = User::count() === 0;

        // Check if email matches ADMIN_EMAIL (config app.admin_email)
        $adminEmail = config('app.admin_email');
        $isAdminEmail = !empty($adminEmail) && $request->email === $adminEmail;

        // Without SMTP nobody could confirm an address, so it counts as verified
        $needsVerification = $verification->isRequired();

        // User becomes admin if: first user OR email matches ADMIN_EMAIL.
        // If the address must be confirmed, ADMIN_EMAIL applies after that (EmailVerificationService::confirm)
        $isAdmin = $isFirstUser || ($isAdminEmail && !$needsVerification);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'email_verified_at' => $needsVerification ? null : now(),
            'is_admin' => $isAdmin,
            // Chosen on the start page or taken from the browser (SetUserLocale)
            'preferred_language' => app()->getLocale(),
        ]);

        event(new Registered($user));

        // Log in the user automatically
        Auth::login($user);

        if ($needsVerification) {
            $sent = $verification->send($user);

            return redirect()->route('verification.notice')
                ->with($sent ? [] : ['error' => __('app.verify_email.send_failed')]);
        }

        return redirect()->route('books.index')->with('success', __('app.register.welcome'));
    }

    /**
     * Uses an invitation up. The address comes from the invitation, never from the form, and counts
     * as confirmed because the link was sent to it.
     */
    private function registerInvited(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invitation' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($validated) {
            // The lock makes sure that a link creates only one account
            $invitation = Invitation::findValid($validated['invitation'], lock: true);

            if (! $invitation || $invitation->account()) {
                return null;
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $invitation->email,
                'password' => Hash::make($validated['password']),
                'email_verified_at' => now(),
                'is_admin' => config('app.admin_email') && $invitation->email === config('app.admin_email'),
                'preferred_language' => app()->getLocale(),
                'family_id' => $invitation->family_id,
            ]);

            // The details of the request are no longer needed
            Invitation::forEmail($invitation->email)->delete();

            return $user;
        });

        if (! $user) {
            return redirect()->route('login')->with('error', __('app.invitation.invalid'));
        }

        event(new Registered($user));
        Auth::login($user);

        return redirect()->route('books.index')->with('success', __('app.register.welcome'));
    }
}
