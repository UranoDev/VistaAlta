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
 * La Administración autoriza o rechaza una solicitud, desde el panel, la lista o
 * el enlace del SMS (ahí sin cuenta), y al constructor le llega un correo. Si el correo falla, la respuesta queda.
 */
class RespuestaDeSolicitud
{
    public static function dar(AutorizacionDeSabado $autorizacion, EstadoDeAutorizacion $estado, ?User $quien, ?string $nota = null): void
    {
        $autorizacion->resolver($estado, $quien, $nota);

        $autorizado = $estado === EstadoDeAutorizacion::Autorizada;
        $dia = lcfirst(Feriados::enLetra($autorizacion->fecha));
        $lineas = [
            $autorizado
                ? "Tu permiso {$autorizacion->tipo->para()} para el {$dia} quedó autorizado. Horario: ".Horario::de($autorizacion->tipo).", {$autorizacion->tipo->condiciones()}."
                : "Tu solicitud {$autorizacion->tipo->para()} para el {$dia} fue rechazada.",
        ];

        if ($autorizacion->direccion() !== '') {
            $lineas[] = 'Domicilio: '.$autorizacion->direccion().'.';
        }

        if (filled($autorizacion->nota)) {
            $lineas[] = 'Nota de la Administración: '.$autorizacion->nota;
        }

        try {
            Mail::to($autorizacion->constructor->email)->send(new AvisoDeSabados(
                asunto: 'Permiso '.($autorizacion->maquinaria ? 'de maquinaria' : 'de trabajo').($autorizado ? ' autorizado' : ' rechazado'),
                saludo: 'Hola, '.$autorizacion->constructor->name.'.',
                lineas: $lineas,
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
