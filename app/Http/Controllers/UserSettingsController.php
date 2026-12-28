<?php

namespace App\Http\Controllers;

use App\Services\AccountDeletionService;
use App\Services\EmailVerificationService;
use App\Services\LanguageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class UserSettingsController extends Controller
{
    public function __construct(
        private LanguageService $languageService,
        private EmailVerificationService $verification
    ) {}

    public function edit(AccountDeletionService $accounts): View
    {
        return view('settings.edit', [
            'user' => auth()->user(),
            'availableLanguages' => $this->languageService->getLanguageNames(),
            'isLastAdmin' => $accounts->isLastAdmin(auth()->user()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $availableLanguages = $this->languageService->getAvailableLanguages();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . auth()->id(),
            'preferred_language' => 'required|in:' . implode(',', $availableLanguages),
            'current_password' => 'nullable|string',
            'password' => ['nullable', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ]);

        // Handle password change
        if ($request->filled('password')) {
            // Verify current password
            if (!$request->filled('current_password')) {
                return back()->withErrors(['current_password' => 'Current password is required to set a new password.']);
            }

            if (!\Hash::check($request->current_password, auth()->user()->password)) {
                return back()->withErrors(['current_password' => 'The current password is incorrect.']);
            }

            // Update password
            $validated['password'] = \Hash::make($request->password);
        } else {
            // Remove password fields if not changing password
            unset($validated['password'], $validated['current_password']);
        }

        // Remove current_password from validated data (we don't want to save it)
        unset($validated['current_password']);

        // A new address only applies once it has been confirmed
        $newEmail = null;
        if ($validated['email'] !== auth()->user()->email && $this->verification->isRequired()) {
            $newEmail = $validated['email'];
            unset($validated['email']);
        }

        auth()->user()->update($validated);

        if ($newEmail !== null) {
            return $this->verification->send(auth()->user(), $newEmail)
                ? redirect()->route('settings.edit')->with('success', __('app.verify_email.change_sent', ['email' => $newEmail]))
                : redirect()->route('settings.edit')->withErrors(['email' => __('app.verify_email.send_failed')])->withInput($request->only('email'));
        }

        return redirect()->route('settings.edit')
            ->with('success', 'Settings updated successfully!');
    }

    /**
     * Users delete their own account, confirmed with the password
     */
    public function destroy(Request $request, AccountDeletionService $accounts): RedirectResponse
    {
        $user = $request->user();
        $back = redirect()->route('settings.edit', ['tab' => 'data']);

        if ($accounts->isLastAdmin($user)) {
            return $back->withErrors(['delete_password' => __('app.delete_account.last_admin')]);
        }

        $validator = Validator::make($request->only('delete_password'), [
            'delete_password' => ['required', 'string', 'max:255', 'current_password'],
        ], [
            'delete_password' => __('app.delete_account.wrong_password'),
        ]);

        if ($validator->fails()) {
            return $back->withErrors($validator);
        }

        // Before the deletion: logging out still writes to the user's row
        Auth::logout();
        $accounts->delete($user);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', __('app.delete_account.done'));
    }
}
