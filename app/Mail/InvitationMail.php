<?php

namespace App\Mail;

use App\Models\Invitation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

/** Invitation link, after a request (no inviter) or to a book club */
class InvitationMail extends Mailable
{
    public function __construct(public string $url, public ?string $inviter = null, public ?string $club = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('app.invitation.mail_subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.invitation', with: [
            'intro' => $this->club === null
                ? __('app.invitation.mail_intro')
                : __('app.invitation.mail_intro_club', ['name' => Str::limit((string) $this->inviter, 60), 'club' => Str::limit($this->club, 60)]),
            'button' => __('app.invitation.mail_button'),
            'notes' => [__('app.invitation.mail_expiry', ['days' => Invitation::LIFETIME_DAYS]), __('app.invitation.mail_ignore')],
        ]);
    }
}
