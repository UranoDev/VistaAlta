<?php

declare(strict_types=1);

namespace App\Enums;

enum EstadoDeAutorizacion: string
{
    case Pendiente = 'pendiente';
    case Autorizada = 'autorizada';
    case Rechazada = 'rechazada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Autorizada => 'Autorizada',
            self::Rechazada => 'Rechazada',
        };
    }
}
