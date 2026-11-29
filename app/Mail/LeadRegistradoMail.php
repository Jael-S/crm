<?php

namespace App\Mail;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeadRegistradoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Lead $lead,
        public string $urlSeguimiento,
        public string $programaInteres
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Recibimos tu postulacion en UNEXO FICCT',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.lead-registrado',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
