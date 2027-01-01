<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\SystemSetting;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Requests for an invitation with a confirmed address. Invitations to book clubs are not listed, they belong to the club owner.
 */
class InvitationController extends Controller
{
    public function index(): View
    {
        return view('admin.invitations', [
            'invitations' => Invitation::requests()->where('status', '!=', Invitation::UNCONFIRMED)
                ->orderByRaw('status = ? desc', [Invitation::PENDING])->latest()->paginate(50),
        ]);
    }

    public function invite(Invitation $invitation, InvitationService $invitations): RedirectResponse
    {
        abort_if($invitation->family_id || $invitation->status === Invitation::UNCONFIRMED, 404);

        if (! SystemSetting::isRegistrationEnabled()) {
            return back()->with('error', __('app.invitation.registration_closed'));
        }

        if ($invitation->account()) {
            return back()->with('error', __('app.invitation.admin_has_account'));
        }

        return $invitations->send($invitation)
            ? back()->with('success', __('app.invitation.sent', ['email' => $invitation->email]))
            : back()->with('error', __('app.invitation.send_failed'));
    }

    public function reject(Invitation $invitation, InvitationService $invitations): RedirectResponse
    {
        abort_if($invitation->family_id || $invitation->status === Invitation::UNCONFIRMED, 404);

        $invitations->reject($invitation);

        return back()->with('success', __('app.invitation.rejected', ['days' => Invitation::RETENTION_DAYS]));
    }

    /** Frees the address for a new request at once. An account with this address is not touched. */
    public function destroy(Invitation $invitation, InvitationService $invitations): RedirectResponse
    {
        abort_if($invitation->family_id || $invitation->status === Invitation::UNCONFIRMED, 404);

        $invitations->delete($invitation);

        return back()->with('success', __('app.invitation.deleted', ['email' => $invitation->email]));
    }
}
