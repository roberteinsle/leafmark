<?php

namespace App\Mail;

use App\Models\SystemSetting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Thanks after the address is confirmed: the request is now with the operator */
class InvitationReceivedMail extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: __('app.invitation.received_subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invitation', with: [
            'url' => null,
            'intro' => self::thanks(),
            'notes' => [],
        ]);
    }

    /** Also shown on the page after the confirmation */
    public static function thanks(): string
    {
        $name = SystemSetting::getInvitationContactName();

        return $name !== '' ? __('app.invitation.received_text', ['name' => $name]) : __('app.invitation.received_text_operator');
    }
}
