<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Mensaje del formulario de contacto, para el centro. «Responder a» es el email de quien escribe. */
class ContactoMail extends Mailable
{
    /** @param array{nombre: string, email: string, telefono: ?string, mensaje: string} $datos */
    public function __construct(public array $datos)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nuevo mensaje de contacto: ' . $this->datos['nombre'],
            replyTo: [new Address($this->datos['email'], $this->datos['nombre'])],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contacto');
    }
}
