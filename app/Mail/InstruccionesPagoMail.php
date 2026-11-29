<?php

namespace App\Mail;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InstruccionesPagoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Lead $lead,
        public string $programa,
        public float $monto,
        public array $datosBancarios,
        public string $urlSeguimiento
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Instrucciones de Pago - UNEXO FICCT',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.instrucciones-pago',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
