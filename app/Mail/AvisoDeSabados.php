<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * El correo de `/constructores`, en todas sus formas: el código de acceso, el aviso a la
 * Administración de un registro o de una solicitud nueva, y la respuesta a quien
 * pidió el permiso. Cambian el asunto, los renglones y, si lo hay, el botón.
 */
class AvisoDeSabados extends Mailable
{
    /**
     * @param  list<string>  $lineas
     */
    public function __construct(
        public readonly string $asunto,
        public readonly string $saludo,
        public readonly array $lineas,
        public readonly ?string $codigo = null,
        public readonly ?string $botonTexto = null,
        public readonly ?string $botonUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->asunto);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.aviso-de-sabados');
    }
}
