<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\TipoDeAutorizacion;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Los días feriados de 2027 en México.
 *
 * **Obligatorios** son los de descanso obligatorio de la Ley Federal del Trabajo
 * (art. 74), y en ellos el fraccionamiento no admite ninguna actividad de obra.
 * **Opcionales** son los que muchos centros de trabajo respetan sin que la ley
 * los obligue; no cierran la obra. Solo cuentan los que caen de lunes a sábado.
 *
 * El 1 de octubre de cada seis años (cambio de Poder Ejecutivo) no cae en 2027, y
 * sí lo hace la jornada electoral federal del 6 de junio.
 */
final class Feriados
{
    public const ANIO = 2027;

    /**
     * @return list<array{fecha: CarbonImmutable, nombre: string, obligatorio: bool}>
     */
    public static function de2027(): array
    {
        $lista = [
            ['2027-01-01', 'Año Nuevo', true],
            ['2027-01-06', 'Día de Reyes', false],
            ['2027-02-01', 'Día de la Constitución (primer lunes de febrero)', true],
            ['2027-02-02', 'Día de la Candelaria', false],
            ['2027-03-15', 'Natalicio de Benito Juárez (tercer lunes de marzo)', true],
            ['2027-03-25', 'Jueves Santo', false],
            ['2027-03-26', 'Viernes Santo', false],
            ['2027-03-27', 'Sábado de Gloria', false],
            ['2027-05-01', 'Día del Trabajo', true],
            ['2027-05-05', 'Batalla de Puebla', false],
            ['2027-05-10', 'Día de las Madres', false],
            ['2027-06-06', 'Jornada electoral federal', true],
            ['2027-09-16', 'Día de la Independencia', true],
            ['2027-11-02', 'Día de Muertos', false],
            ['2027-11-15', 'Día de la Revolución (tercer lunes de noviembre)', true],
            ['2027-12-12', 'Día de la Virgen de Guadalupe', false],
            ['2027-12-24', 'Nochebuena', false],
            ['2027-12-25', 'Navidad', true],
            ['2027-12-31', 'Fin de año', false],
        ];

        $feriados = array_map(fn (array $f): array => [
            'fecha' => CarbonImmutable::parse($f[0]),
            'nombre' => $f[1],
            'obligatorio' => $f[2],
        ], $lista);

        // Un opcional solo cuenta si cae de lunes a sábado.
        return array_values(array_filter($feriados, fn (array $f): bool => $f['obligatorio'] || ! $f['fecha']->isSunday()));
    }

    /**
     * @return list<array{fecha: CarbonImmutable, nombre: string, obligatorio: bool}>
     */
    public static function obligatorios(): array
    {
        return array_values(array_filter(self::de2027(), fn (array $f): bool => $f['obligatorio']));
    }

    /**
     * @return list<array{fecha: CarbonImmutable, nombre: string, obligatorio: bool}>
     */
    public static function opcionales(): array
    {
        return array_values(array_filter(self::de2027(), fn (array $f): bool => ! $f['obligatorio']));
    }

    /**
     * Si se puede pedir ese día. Nunca un feriado obligatorio. Para trabajar, los
     * sábados y los feriados opcionales; para maquinaria, de lunes a viernes.
     */
    public static function admiteSolicitud(CarbonInterface $fecha, TipoDeAutorizacion $tipo = TipoDeAutorizacion::Trabajo): bool
    {
        if (self::esObligatorio($fecha)) {
            return false;
        }

        return match ($tipo) {
            TipoDeAutorizacion::Trabajo => $fecha->isSaturday() || self::buscar($fecha) !== null,
            TipoDeAutorizacion::Maquinaria => $fecha->isWeekday(),
        };
    }

    /**
     * Los días que se pueden pedir, desde mañana hasta fin de 2027.
     *
     * @return array<string, string> fecha `AAAA-MM-DD` => la fecha en letra, con el nombre del feriado si lo es.
     */
    public static function diasSolicitables(TipoDeAutorizacion $tipo = TipoDeAutorizacion::Trabajo): array
    {
        $fin = CarbonImmutable::create(self::ANIO, 12, 31);
        $lista = [];

        for ($dia = CarbonImmutable::tomorrow(); $dia->lte($fin); $dia = $dia->addDay()) {
            if (! self::admiteSolicitud($dia, $tipo)) {
                continue;
            }

            $feriado = self::buscar($dia);

            $lista[$dia->format('Y-m-d')] = self::enLetra($dia).($feriado ? ' · '.$feriado['nombre'] : '');
        }

        return $lista;
    }

    public static function enLetra(CarbonInterface $fecha): string
    {
        return Str::ucfirst($fecha->locale('es_MX')->isoFormat('dddd D [de] MMMM [de] YYYY'));
    }

    public static function esObligatorio(CarbonInterface $fecha): bool
    {
        // Lo que queda de 2026 también se puede pedir, y su Navidad no está en la lista.
        if ($fecha->format('Y-m-d') === '2026-12-25') {
            return true;
        }

        return self::buscar($fecha)['obligatorio'] ?? false;
    }

    /**
     * El feriado de esa fecha, si lo hay.
     *
     * @return array{fecha: CarbonImmutable, nombre: string, obligatorio: bool}|null
     */
    public static function buscar(CarbonInterface $fecha): ?array
    {
        foreach (self::de2027() as $feriado) {
            if ($feriado['fecha']->isSameDay($fecha)) {
                return $feriado;
            }
        }

        return null;
    }
}
