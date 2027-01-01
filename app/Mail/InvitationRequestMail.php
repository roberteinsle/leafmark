<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells an admin about a new request. Contains only the name: mailboxes keep mails longer
 * than Leafmark keeps rejected requests.
 */
class InvitationRequestMail extends Mailable
{
    public function __construct(public string $name)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('app.invitation.notify_subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invitation', with: [
            'url' => route('admin.invitations'),
            'intro' => __('app.invitation.notify_intro', ['name' => $this->name]),
            'button' => __('app.invitation.notify_button'),
            'notes' => [],
        ]);
    }
}
