<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MerchantAccountCreatedMail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public string $storeName,
        public string $ownerName,
        public string $email,
        public string $storeSlug,
        public string $plainPassword,
        public string $loginUrl,
        public string $dashboardUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Akun Mitra Pedagang CibendaMart - {$this->storeName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.merchant_account_created',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
