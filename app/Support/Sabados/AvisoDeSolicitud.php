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
        $dia = lcfirst(Feriados::enLetra($autorizacion->fecha)).', '.Horario::de($autorizacion->tipo).'.';

        try {
            Mail::to(config('contenido.correo_contacto'))->send(new AvisoDeSabados(
                asunto: 'Solicitud '.($autorizacion->maquinaria ? 'de acceso de maquinaria' : 'de permiso de trabajo').': '.$autorizacion->fecha->format('d/m/Y'),
                saludo: 'Hay una solicitud nueva.',
                lineas: [
                    $autorizacion->capturista
                        ? $autorizacion->capturista->name.' registró en el panel un permiso '.$autorizacion->tipo->para().' a nombre de '.$quien.' para el '.$dia
                        : $quien.' pide permiso '.$autorizacion->tipo->para().' para el '.$dia,
                    'Domicilio: '.$autorizacion->direccion().'.',
                    'Celular: '.$usuario->telefono.'. Correo: '.$usuario->email.'.',
                    ...($autorizacion->maquinaria ? ['Maquinaria: '.$autorizacion->maquinaria.'.'] : []),
                    ...($autorizacion->condiciones_aceptadas_en ? ['Con el compromiso: '.$autorizacion->tipo->condiciones().'.'] : []),
                ],
                botonTexto: 'Revisar en el panel',
                botonUrl: url('/admin/autorizaciones-de-sabado'),
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
