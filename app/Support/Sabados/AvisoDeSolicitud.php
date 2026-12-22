<?php

declare(strict_types=1);

namespace App\Support\Sabados;

use App\Mail\AvisoDeSabados;
use App\Models\AutorizacionDeSabado;
use App\Support\Feriados;
use Illuminate\Support\Facades\Mail;

/**
 * El aviso a la Administración de cada solicitud nueva, la pida el constructor o
 * la capture alguien desde el panel. Si el correo falla, la solicitud queda.
 */
class AvisoDeSolicitud
{
    public static function enviar(AutorizacionDeSabado $autorizacion): void
    {
        $usuario = $autorizacion->constructor;
        $quien = $usuario->nombreCompleto().($usuario->constructora ? ' ('.$usuario->constructora.')' : '');
        $dia = lcfirst(Feriados::enLetra($autorizacion->fecha)).', de 7:00 a 13:00.';

        try {
            Mail::to(config('contenido.correo_contacto'))->send(new AvisoDeSabados(
                asunto: 'Solicitud de permiso de trabajo: '.$autorizacion->fecha->format('d/m/Y'),
                saludo: 'Hay una solicitud nueva.',
                lineas: [
                    $autorizacion->capturista
                        ? $autorizacion->capturista->name.' registró en el panel un permiso a nombre de '.$quien.' para trabajar el '.$dia
                        : $quien.' pide permiso para trabajar el '.$dia,
                    'Celular: '.$usuario->telefono.'. Correo: '.$usuario->email.'.',
                    'Con el compromiso de trabajar sin herramientas mecánicas ni ruido excesivo.',
                ],
                botonTexto: 'Revisar en el panel',
                botonUrl: url('/admin/autorizaciones-de-sabado'),
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
