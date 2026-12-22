<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\TipoDeAutorizacion;
use App\Models\Feriado;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Los días feriados, como están guardados (se generan en «Configuración» con
 * {@see CalendarioDeFeriados}).
 *
 * En los **obligatorios** el fraccionamiento no admite ninguna actividad de obra;
 * los **opcionales** no la cierran.
 */
final class Feriados
{
    /**
     * @return array<string, array{fecha: CarbonImmutable, nombre: string, obligatorio: bool}> por fecha `AAAA-MM-DD`, en orden.
     */
    public static function todos(): array
    {
        if (! app()->bound('feriados')) {
            app()->instance('feriados', Feriado::query()->orderBy('fecha')->get()->mapWithKeys(
                fn (Feriado $f): array => [$f->fecha->format('Y-m-d') => ['fecha' => $f->fecha, 'nombre' => $f->nombre, 'obligatorio' => $f->obligatorio]],
            )->all());
        }

        return app('feriados');
    }

    /**
     * El año que se muestra en `/constructores`: el actual y, desde diciembre, el
     * siguiente si ya está generado.
     */
    public static function anioVigente(): int
    {
        $anio = (int) now('America/Mexico_City')->addMonthNoOverflow()->year;

        return min($anio, self::ultimoAnio());
    }

    /** Hasta el fin de este año se pueden pedir días. */
    public static function ultimoAnio(): int
    {
        $todos = self::todos();

        return $todos === [] ? (int) now('America/Mexico_City')->year : end($todos)['fecha']->year;
    }

    /**
     * @return list<array{fecha: CarbonImmutable, nombre: string, obligatorio: bool}>
     */
    public static function obligatorios(?int $anio = null): array
    {
        return self::filtrar(true, $anio);
    }

    /**
     * @return list<array{fecha: CarbonImmutable, nombre: string, obligatorio: bool}>
     */
    public static function opcionales(?int $anio = null): array
    {
        return self::filtrar(false, $anio);
    }

    /**
     * @return list<array{fecha: CarbonImmutable, nombre: string, obligatorio: bool}>
     */
    private static function filtrar(bool $obligatorio, ?int $anio): array
    {
        return array_values(array_filter(
            self::todos(),
            fn (array $f): bool => $f['obligatorio'] === $obligatorio && ($anio === null || $f['fecha']->year === $anio),
        ));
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
     * Los días que se pueden pedir, desde mañana hasta el fin del último año generado.
     *
     * @return array<string, string> fecha `AAAA-MM-DD` => la fecha en letra, con el nombre del feriado si lo es.
     */
    public static function diasSolicitables(TipoDeAutorizacion $tipo = TipoDeAutorizacion::Trabajo): array
    {
        $fin = CarbonImmutable::create(self::ultimoAnio(), 12, 31);
        $lista = [];

        for ($dia = CarbonImmutable::parse(now('America/Mexico_City')->addDay()->toDateString()); $dia->lte($fin); $dia = $dia->addDay()) {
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
        return self::buscar($fecha)['obligatorio'] ?? false;
    }

    /**
     * El feriado de esa fecha, si lo hay.
     *
     * @return array{fecha: CarbonImmutable, nombre: string, obligatorio: bool}|null
     */
    public static function buscar(CarbonInterface $fecha): ?array
    {
        return self::todos()[$fecha->format('Y-m-d')] ?? null;
    }
}
