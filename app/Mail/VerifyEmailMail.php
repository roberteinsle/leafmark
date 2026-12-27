<?php

namespace App\Mail;

use App\Services\EmailVerificationService;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VerifyEmailMail extends Mailable
{
    public function __construct(public string $url, public string $email)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('app.verify_email.email_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verify-email',
            with: ['minutes' => EmailVerificationService::LIFETIME_MINUTES],
        );
    }
}
