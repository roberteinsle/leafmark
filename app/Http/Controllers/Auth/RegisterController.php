<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\SystemSetting;
use App\Services\EmailVerificationService;
use App\Services\LanguageService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showRegistrationForm(Request $request): View
    {
        // Check if registration is enabled
        if (!SystemSetting::isRegistrationEnabled()) {
            abort(403, 'Registration is currently disabled.');
        }

        return view('auth.register');
    }

    public function register(Request $request, EmailVerificationService $verification, LanguageService $languages): RedirectResponse
    {
        // Check if registration is enabled
        if (!SystemSetting::isRegistrationEnabled()) {
            abort(403, 'Registration is currently disabled.');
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
                    'email' => 'Email domain is not allowed for registration.',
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
                    'registration_code' => 'Invalid registration code.',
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

        // Browser language if available; the first entry (APP_LOCALE) applies when nothing matches
        $language = $request->getPreferredLanguage(
            array_values(array_unique([config('app.locale', 'en'), ...$languages->getAvailableLanguages()]))
        );

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'email_verified_at' => $needsVerification ? null : now(),
            'is_admin' => $isAdmin,
            'preferred_language' => $language,
        ]);

        event(new Registered($user));

        // Log in the user automatically
        Auth::login($user);

        if ($needsVerification) {
            $sent = $verification->send($user);

            return redirect()->route('verification.notice')
                ->with($sent ? [] : ['error' => __('app.verify_email.send_failed')]);
        }

        return redirect()->route('books.index')->with('success', 'Welcome to Leafmark!');
    }
}
