<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DiagramSharedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $sharedBy,
        public string $diagramName,
        public string $permission,
        public string $openUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Te compartieron un diagrama — Editor de Diagramas');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.diagram-shared');
    }
}
