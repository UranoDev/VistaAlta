<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Las reglas de los días feriados de cualquier año.
 *
 * Son **obligatorios** los de descanso de la Ley Federal del Trabajo (art. 74) y,
 * por regla del fraccionamiento, Viernes Santo, Sábado Santo, Día de las Madres,
 * 2 de noviembre, 12, 24 y 31 de diciembre. Los **opcionales** no cierran la obra y
 * solo cuentan de lunes a sábado.
 */
final class CalendarioDeFeriados
{
    /**
     * @return array<string, array{string, bool}> fecha `AAAA-MM-DD` => [nombre, si es obligatorio], en orden.
     */
    public static function de(int $anio): array
    {
        $dia = fn (int $mes, int $numero): CarbonImmutable => CarbonImmutable::create($anio, $mes, $numero);
        $lunes = fn (int $mes, int $cual): CarbonImmutable => $dia($mes, 1)->subDay()->modify('next monday')->addWeeks($cual - 1);
        $pascua = self::domingoDePascua($anio);

        $lista = [
            [$dia(1, 1), 'Año Nuevo', true],
            [$dia(1, 6), 'Día de Reyes', false],
            [$lunes(2, 1), 'Día de la Constitución (primer lunes de febrero)', true],
            [$dia(2, 2), 'Día de la Candelaria', false],
            [$lunes(3, 3), 'Natalicio de Benito Juárez (tercer lunes de marzo)', true],
            [$pascua->subDays(3), 'Jueves Santo', false],
            [$pascua->subDays(2), 'Viernes Santo', true],
            [$pascua->subDay(), 'Sábado Santo', true],
            [$dia(5, 1), 'Día del Trabajo', true],
            [$dia(5, 5), 'Batalla de Puebla', false],
            [$dia(5, 10), 'Día de las Madres', true],
            [$dia(9, 16), 'Día de la Independencia', true],
            [$dia(11, 2), 'Día de Muertos', true],
            [$lunes(11, 3), 'Día de la Revolución (tercer lunes de noviembre)', true],
            [$dia(12, 12), 'Día de la Virgen de Guadalupe', true],
            [$dia(12, 24), 'Nochebuena', true],
            [$dia(12, 25), 'Navidad', true],
            [$dia(12, 31), 'Fin de año', true],
        ];

        // Elecciones federales: cada tres años, el primer domingo de junio.
        if (($anio - 2024) % 3 === 0) {
            $lista[] = [$dia(6, 1)->subDay()->modify('next sunday'), 'Jornada electoral federal', true];
        }

        // Cambio del Poder Ejecutivo: cada seis años.
        if (($anio - 2024) % 6 === 0) {
            $lista[] = [$dia(10, 1), 'Transmisión del Poder Ejecutivo Federal', true];
        }

        $feriados = [];

        foreach ($lista as [$fecha, $nombre, $obligatorio]) {
            if (! $obligatorio && $fecha->isSunday()) {
                continue;
            }

            $clave = $fecha->format('Y-m-d');

            // Dos feriados el mismo día (la Candelaria cae en el primer lunes de
            // febrero de 2026): un solo renglón, obligatorio si alguno lo es.
            [$otro, $yaObligatorio] = $feriados[$clave] ?? [null, false];

            $feriados[$clave] = [$otro === null ? $nombre : "{$otro} · {$nombre}", $obligatorio || $yaObligatorio];
        }

        ksort($feriados);

        return $feriados;
    }

    /** El algoritmo gregoriano anónimo, para no depender de la extensión `calendar`. */
    private static function domingoDePascua(int $anio): CarbonImmutable
    {
        $a = $anio % 19;
        $b = intdiv($anio, 100);
        $c = $anio % 100;
        $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $n = $h + $l - 7 * $m + 114;

        return CarbonImmutable::create($anio, intdiv($n, 31), $n % 31 + 1);
    }
}
