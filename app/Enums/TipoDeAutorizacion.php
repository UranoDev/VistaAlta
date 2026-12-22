<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lo que se pide para un día. Trabajar: sábado o feriado opcional. Maquinaria: de
 * lunes a viernes. En los feriados obligatorios, ninguna.
 */
enum TipoDeAutorizacion: string
{
    case Trabajo = 'trabajo';
    case Maquinaria = 'maquinaria';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Trabajo => 'Trabajo',
            self::Maquinaria => 'Maquinaria',
        };
    }

    /** Completa «permiso …», «solicitud …». */
    public function para(): string
    {
        return match ($this) {
            self::Trabajo => 'para trabajar',
            self::Maquinaria => 'de acceso de maquinaria',
        };
    }

    /** A qué se obliga quien lo pide. */
    public function condiciones(): string
    {
        return match ($this) {
            self::Trabajo => 'sin herramientas mecánicas y sin ruido excesivo',
            self::Maquinaria => 'con la maquinaria dentro del horario y sin ruido excesivo',
        };
    }
}
