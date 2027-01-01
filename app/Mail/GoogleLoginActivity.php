<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GoogleLoginActivity extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public readonly string $userName,
        public readonly string $storeName,
        public readonly string $location,
        public readonly string $browser,
        public readonly string $device,
        public readonly string $loggedInAt,
        public readonly string $accountUrl,
        public readonly ?string $contactEmail = null,
        public readonly ?string $contactUrl = null,
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Aktivitas Login di {$this->storeName}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.auth.google-login-activity',
            with: [
                'userName' => $this->userName,
                'storeName' => $this->storeName,
                'location' => $this->location,
                'browser' => $this->browser,
                'device' => $this->device,
                'loggedInAt' => $this->loggedInAt,
                'accountUrl' => $this->accountUrl,
                'contactEmail' => $this->contactEmail,
                'contactUrl' => $this->contactUrl,
            ],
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
