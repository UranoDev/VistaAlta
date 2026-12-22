<?php

declare(strict_types=1);

namespace App\Rules;

use App\Enums\EstadoDeAutorizacion;
use App\Enums\TipoDeAutorizacion;
use App\Models\AutorizacionDeSabado;
use App\Support\Feriados;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * El día de una solicitud, sea del constructor o capturada en el panel: futuro, de
 * el último año generado o antes, nunca feriado obligatorio —sábado u opcional para trabajar, lunes a
 * viernes para maquinaria—, y uno que ese constructor no haya pedido
 * para lo mismo.
 */
class DiaSolicitable implements ValidationRule
{
    public function __construct(
        private readonly int $constructorId,
        private readonly TipoDeAutorizacion $tipo = TipoDeAutorizacion::Trabajo,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $fecha = CarbonImmutable::hasFormat((string) $value, 'Y-m-d')
            ? CarbonImmutable::createFromFormat('!Y-m-d', (string) $value)
            : null;

        if ($fecha === null) {
            return;
        }

        if ($fecha->toDateString() <= now('America/Mexico_City')->toDateString()) {
            $fail('Elige un día posterior a hoy.');
        } elseif ($fecha->year > Feriados::ultimoAnio()) {
            $fail('Por ahora solo se piden días hasta el 31 de diciembre de '.Feriados::ultimoAnio().'.');
        } elseif (Feriados::esObligatorio($fecha)) {
            $fail('Ese día es feriado obligatorio: no se permite ninguna actividad.');
        } elseif (! Feriados::admiteSolicitud($fecha, $this->tipo)) {
            $fail($this->tipo === TipoDeAutorizacion::Maquinaria ? 'Elige un día de lunes a viernes.' : 'Elige un sábado o un feriado opcional.');
        } elseif (AutorizacionDeSabado::query()
            ->where('constructor_id', $this->constructorId)
            ->whereDate('fecha', $fecha)
            ->where('tipo', $this->tipo)
            ->where('estado', '!=', EstadoDeAutorizacion::Rechazada)
            ->exists()) {
            $fail('Ya hay una solicitud para ese día.');
        }
    }
}
