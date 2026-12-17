<?php

namespace Morched\Platform\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Morched\Platform\Models\Tenant;

class ShopReady extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Tenant $tenant) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your shop '.$this->tenant->shop_name.' is ready');
    }

    public function content(): Content
    {
        return new Content(view: 'morched::emails.shop-ready', with: ['tenant' => $this->tenant]);
    }
}
