<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Los roles de una cuenta. Se acumulan: la misma persona puede ser Admin y
 * Constructor. Se guardan con `spatie/laravel-permission`.
 */
enum Rol: string
{
    case Admin = 'admin';
    case Constructor = 'constructor';
    case Cobrador = 'cobrador';
    case Vigilancia = 'vigilancia';
    case Comite = 'comite';
    case Propietario = 'propietario';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Constructor => 'Constructor',
            self::Cobrador => 'Cobrador',
            self::Vigilancia => 'Vigilancia',
            self::Comite => 'Comité',
            self::Propietario => 'Propietario',
        };
    }
}
