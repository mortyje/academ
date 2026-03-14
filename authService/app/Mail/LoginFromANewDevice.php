<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class LoginFromANewDevice extends Mailable
{
    use Queueable, SerializesModels;

    public string $loginWasAt;
    public string $userAgent;
    public string $token;

    /**
     * Create a new message instance.
     */
    public function __construct(string $userAgent, string $token)
    {
        $this->userAgent = $userAgent;
        $this->loginWasAt = Carbon::createFromTimestamp(now(), 'Europe/Moscow')->toDateTimeString();
        $this->token = $token;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Login From A New Device',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.loginFromANewDevice',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
