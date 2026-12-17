<?php

namespace Morched\Platform\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Morched\Platform\Models\Tenant;

/**
 * Simple notice email: license reminders, deletion warnings.
 */
class Notice extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Tenant $tenant, public string $title, public string $body, public ?string $buttonUrl = null, public ?string $buttonText = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    public function content(): Content
    {
        return new Content(view: 'morched::emails.notice');
    }
}
