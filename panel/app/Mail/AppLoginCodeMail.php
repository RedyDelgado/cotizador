<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Código para entrar a la app móvil de NEOESTADO. */
class AppLoginCodeMail extends Mailable
{
    use Queueable;

    public function __construct(public string $code, public int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Tu código de NEOESTADO: {$this->code}");
    }

    public function content(): Content
    {
        return new Content(view: 'mail.app-login-code', text: 'mail.app-login-code-text');
    }
}
