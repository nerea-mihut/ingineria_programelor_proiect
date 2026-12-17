<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// E-mailul care trimite utilizatorului linkul de resetare a parolei.
class LinkResetareParola extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $numeComplet,
        public readonly string $linkResetare,
        public readonly int $minuteValabilitate
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Resetare parolă · M.E.S.H.',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.resetare-parola',
        );
    }
}
