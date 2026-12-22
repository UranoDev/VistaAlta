<?php

declare(strict_types=1);

namespace App\Support\Sabados;

use App\Enums\EstadoDeAutorizacion;
use App\Mail\AvisoDeSabados;
use App\Models\AutorizacionDeSabado;
use App\Models\User;
use App\Support\Feriados;
use Illuminate\Support\Facades\Mail;

/**
 * La Administración autoriza o rechaza una solicitud, desde el panel o desde la
 * lista, y al constructor le llega un correo. Si el correo falla, la respuesta queda.
 */
class RespuestaDeSolicitud
{
    public static function dar(AutorizacionDeSabado $autorizacion, EstadoDeAutorizacion $estado, User $quien, ?string $nota = null): void
    {
        $autorizacion->resolver($estado, $quien, $nota);

        $autorizado = $estado === EstadoDeAutorizacion::Autorizada;
        $dia = lcfirst(Feriados::enLetra($autorizacion->fecha));
        $lineas = [
            $autorizado
                ? "Tu permiso para trabajar el {$dia} quedó autorizado. Horario: de 7:00 a 13:00, sin herramientas mecánicas y sin ruido excesivo."
                : "Tu solicitud para trabajar el {$dia} fue rechazada.",
        ];

        if (filled($autorizacion->nota)) {
            $lineas[] = 'Nota de la Administración: '.$autorizacion->nota;
        }

        try {
            Mail::to($autorizacion->constructor->email)->send(new AvisoDeSabados(
                asunto: $autorizado ? 'Permiso de trabajo autorizado' : 'Permiso de trabajo rechazado',
                saludo: 'Hola, '.$autorizacion->constructor->name.'.',
                lineas: $lineas,
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
