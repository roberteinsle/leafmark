<?php

namespace App\Mail;

use App\Models\Invitation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Link to confirm the address of a request. Anybody can enter a foreign address, so the mail
 * contains nothing that was typed into the form.
 */
class InvitationConfirmMail extends Mailable
{
    public function __construct(public string $url)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('app.invitation.confirm_subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invitation', with: [
            'intro' => __('app.invitation.confirm_mail_intro'),
            'button' => __('app.invitation.confirm_button'),
            'notes' => [
                __('app.invitation.mail_expiry', ['days' => Invitation::LIFETIME_DAYS]),
                __('app.invitation.confirm_mail_ignore', ['days' => Invitation::LIFETIME_DAYS]),
            ],
        ]);
    }
}
