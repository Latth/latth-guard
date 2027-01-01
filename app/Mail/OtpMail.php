<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Mağaza panelinin giriş kodu. */
class OtpMail extends Mailable
{
    public function __construct(public string $code, public string $storeName = '') {}

    public function envelope(): Envelope
    {
        // Kod konuda yazmaz: kilit ekranındaki bildirimde görünmemeli
        return new Envelope(subject: __('Your login code for :app', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp');
    }
}
