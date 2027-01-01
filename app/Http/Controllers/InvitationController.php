<?php

namespace App\Http\Controllers;

use App\Mail\InvitationReceivedMail;
use App\Models\Invitation;
use App\Models\SystemSetting;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public side of the invitation mode: request an invitation, confirm the address, open the link from the mail.
 * RegisterController uses the link up, so link scanners in mail programs cannot do it.
 */
class InvitationController extends Controller
{
    public function create(): View
    {
        abort_unless(SystemSetting::isInvitationOnly(), 404);

        return view('invitations.request', ['contactName' => SystemSetting::getInvitationContactName()]);
    }

    public function store(Request $request, InvitationService $invitations): RedirectResponse
    {
        abort_unless(SystemSetting::isInvitationOnly(), 404);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        // Hidden field that only bots fill in
        if (! $request->filled('website') && ! $invitations->request($validated)) {
            return back()->withInput()->with('error', __('app.invitation.confirm_failed'));
        }

        // Always the same answer, so nobody can check who has an account or an open request
        return redirect()->route('invitations.request')->with('requested', true);
    }

    /**
     * GET from the mail: shows a button only, so link scanners cannot confirm anything
     */
    public function showConfirm(string $token): View|RedirectResponse
    {
        $invitation = SystemSetting::isInvitationOnly() ? Invitation::findValid($token, status: Invitation::UNCONFIRMED) : null;

        return $invitation
            ? view('invitations.confirm', ['invitation' => $invitation, 'token' => $token])
            : redirect()->route('login')->with('error', __('app.invitation.confirm_invalid'));
    }

    public function confirm(string $token, InvitationService $invitations): View|RedirectResponse
    {
        $invitation = SystemSetting::isInvitationOnly() ? $invitations->confirm($token) : null;

        if (! $invitation) {
            return redirect()->route('login')->with('error', __('app.invitation.confirm_invalid'));
        }

        // Deleted because the address already has an account; its owner has just proven to be the reader
        if (! $invitation->exists) {
            return redirect()->route('login')->with('success', __('app.invitation.has_account'));
        }

        return redirect()->route('invitations.request')->with('confirmed', InvitationReceivedMail::thanks());
    }

    public function accept(Request $request, string $token): View|RedirectResponse
    {
        $invitation = SystemSetting::isRegistrationEnabled() ? Invitation::findValid($token) : null;

        if (! $invitation) {
            return redirect()->route($request->user() ? 'books.index' : 'login')->with('error', __('app.invitation.invalid'));
        }

        // Club invitation for somebody who already uses Leafmark: join with the code
        if ($invitation->account()) {
            return $invitation->family
                ? view('invitations.join-club', ['club' => $invitation->family])
                : redirect()->route('login')->with('success', __('app.invitation.has_account'));
        }

        if ($request->user()) {
            return redirect()->route('books.index')->with('error', __('app.invitation.signed_in'));
        }

        return view('auth.register', ['invitation' => $invitation, 'token' => $token]);
    }
}
