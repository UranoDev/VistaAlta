<?php

declare(strict_types=1);

namespace App\Support\Sabados;

use App\Enums\TipoDeAutorizacion;
use App\Models\Ajuste;

/**
 * El horario de cada permiso, para escribirlo en pantallas y correos. El de
 * trabajo en sábado se cambia en «Configuración»; el de maquinaria es fijo.
 */
final class Horario
{
    public const SABADO_DESDE = '07:00';

    public const SABADO_HASTA = '13:00';

    private const DE_MAQUINARIA = 'de 7:00 a 13:00';

    public static function de(TipoDeAutorizacion $tipo): string
    {
        return match ($tipo) {
            TipoDeAutorizacion::Trabajo => 'de '.self::hora(self::desde()).' a '.self::hora(self::hasta()),
            TipoDeAutorizacion::Maquinaria => self::DE_MAQUINARIA,
        };
    }

    /** La hora de entrada del sábado, `HH:MM`. */
    public static function desde(): string
    {
        return Ajuste::valor(Ajuste::SABADO_DESDE) ?? self::SABADO_DESDE;
    }

    /** La hora de salida del sábado, `HH:MM`. */
    public static function hasta(): string
    {
        return Ajuste::valor(Ajuste::SABADO_HASTA) ?? self::SABADO_HASTA;
    }

    /** `07:00` se escribe 7:00. */
    private static function hora(string $hhmm): string
    {
        return (int) substr($hhmm, 0, 2).substr($hhmm, 2, 3);
    }
}
