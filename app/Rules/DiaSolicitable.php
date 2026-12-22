<?php

declare(strict_types=1);

namespace App\Rules;

use App\Enums\EstadoDeAutorizacion;
use App\Models\AutorizacionDeSabado;
use App\Support\Feriados;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * El día de una solicitud, sea del constructor o capturada en el panel: futuro, de
 * 2027 o antes, sábado o feriado opcional, y uno que ese constructor no haya pedido.
 */
class DiaSolicitable implements ValidationRule
{
    public function __construct(private readonly int $constructorId) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $fecha = CarbonImmutable::hasFormat((string) $value, 'Y-m-d')
            ? CarbonImmutable::createFromFormat('!Y-m-d', (string) $value)
            : null;

        if ($fecha === null) {
            return;
        }

        if (! $fecha->isAfter(today())) {
            $fail('Elige un día posterior a hoy.');
        } elseif ($fecha->year > Feriados::ANIO) {
            $fail('Por ahora solo se piden días hasta el 31 de diciembre de '.Feriados::ANIO.'.');
        } elseif (Feriados::esObligatorio($fecha)) {
            $fail('Ese día es feriado obligatorio ('.Feriados::buscar($fecha)['nombre'].'): no se permite ninguna actividad.');
        } elseif (! Feriados::admiteSolicitud($fecha)) {
            $fail('Elige un sábado o un feriado opcional.');
        } elseif (AutorizacionDeSabado::query()
            ->where('constructor_id', $this->constructorId)
            ->whereDate('fecha', $fecha)
            ->where('estado', '!=', EstadoDeAutorizacion::Rechazada)
            ->exists()) {
            $fail('Ya hay una solicitud para ese día.');
        }
    }
}
