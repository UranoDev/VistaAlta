<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\CalendarioDeFeriados;
use App\Support\Feriados;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Un día feriado. Se generan por año desde «Configuración» y de ahí los lee
 * {@see Feriados}.
 */
#[Fillable(['fecha', 'nombre', 'obligatorio', 'movido'])]
class Feriado extends Model
{
    protected $table = 'feriados';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['fecha' => 'immutable_date', 'obligatorio' => 'boolean', 'movido' => 'boolean'];
    }

    protected static function booted(): void
    {
        $olvidar = fn () => app()->forgetInstance('feriados');

        static::saved($olvidar);
        static::deleted($olvidar);
    }

    /**
     * Crea o actualiza los feriados de un año según las reglas. Los que la
     * Administración movió a obligatorios se quedan así.
     */
    public static function generar(int $anio): void
    {
        DB::transaction(function () use ($anio): void {
            $reglas = CalendarioDeFeriados::de($anio);
            $guardados = self::query()->whereYear('fecha', $anio)->get()->keyBy(fn (self $f): string => $f->fecha->format('Y-m-d'));

            foreach ($reglas as $fecha => [$nombre, $obligatorio]) {
                $feriado = $guardados->get($fecha) ?? new self(['fecha' => $fecha, 'movido' => false]);
                $feriado->fill(['nombre' => $nombre, 'obligatorio' => $obligatorio || $feriado->movido])->save();
            }

            // Los que ya no salen de las reglas. `toBase()`: el `except()` de Eloquent compara ids.
            $guardados->toBase()->except(array_keys($reglas))->where('movido', false)->each->delete();
        });
    }

    /** Pasa un opcional a obligatorio, o lo regresa. Los obligatorios por regla no cambian. */
    public function mover(bool $aObligatorio): void
    {
        if ($aObligatorio === $this->obligatorio || (! $aObligatorio && ! $this->movido)) {
            return;
        }

        $this->update(['obligatorio' => $aObligatorio, 'movido' => $aObligatorio]);
    }
}
