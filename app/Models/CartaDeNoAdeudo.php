<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\Cartas\DatosDeLaCarta;
use App\Support\Cartas\SelloDigital;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Una Carta de No Adeudo emitida. No se edita: se cancela y se emite otra. El
 * sitio no lleva pagos, así que dice lo que declara quien la emite.
 */
#[Fillable(['tratamiento', 'propietario', 'direccion', 'registro_de_propietario_id'])]
class CartaDeNoAdeudo extends Model
{
    public const DIAS_DE_VIGENCIA = 30;

    protected $table = 'cartas_de_no_adeudo';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'folio' => 'integer',
            'fecha_emision' => 'immutable_date',
            'sin_adeudos_hasta' => 'immutable_date',
            'vigente_hasta' => 'immutable_date',
            'cancelada_en' => 'datetime',
            'datos' => 'array',
        ];
    }

    /**
     * Emite la carta: le da folio, fechas y sello.
     *
     * @param  array{tratamiento: string, propietario: string, direccion: string, registro_de_propietario_id?: int|string|null}  $campos
     */
    public static function emitir(array $campos, User $emisor): self
    {
        if (($faltan = DatosDeLaCarta::faltantes()) !== []) {
            throw new RuntimeException('Falta: '.implode(', ', $faltan).'.');
        }

        $hoy = CarbonImmutable::parse(now('America/Mexico_City')->toDateString());
        $limpiar = fn (string $texto): string => Str::squish(str_replace('|', ' ', $texto));

        for ($intento = 0; $intento < 5; $intento++) {
            try {
                return DB::transaction(function () use ($campos, $emisor, $hoy, $limpiar): self {
                    $carta = new self([
                        'tratamiento' => $campos['tratamiento'],
                        'propietario' => $limpiar($campos['propietario']),
                        'direccion' => $limpiar($campos['direccion']),
                        'registro_de_propietario_id' => $campos['registro_de_propietario_id'] ?? null,
                    ]);

                    $carta->forceFill([
                        'folio' => max((int) Ajuste::valor(DatosDeLaCarta::SIGUIENTE_FOLIO), (int) self::query()->max('folio') + 1),
                        'codigo' => Str::random(32),
                        'fecha_emision' => $hoy,
                        'sin_adeudos_hasta' => $hoy->endOfMonth()->startOfDay(),
                        'vigente_hasta' => $hoy->addDays(self::DIAS_DE_VIGENCIA),
                        'emisor_id' => $emisor->id,
                        'emisor_nombre' => $limpiar($emisor->nombreCompleto()),
                        'datos' => DatosDeLaCarta::actuales(),
                    ]);
                    $carta->sello = SelloDigital::sellar($carta->cadenaOriginal());
                    $carta->save();

                    // Se avanza aquí para que la numeración siga aunque se depuren las viejas.
                    Ajuste::guardar(DatosDeLaCarta::SIGUIENTE_FOLIO, (string) ($carta->folio + 1));

                    return $carta;
                });
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new RuntimeException('No se pudo asignar un folio a la carta.');
    }

    /** «CNA012». */
    public function clave(): string
    {
        return 'CNA'.str_pad((string) $this->folio, 3, '0', STR_PAD_LEFT);
    }

    /** Lo que se sella: cambia cualquiera de estos datos y el sello ya no corresponde. */
    public function cadenaOriginal(): string
    {
        return '||'.implode('|', [
            '1.0',
            $this->clave(),
            $this->fecha_emision->format('Y-m-d'),
            $this->tratamiento,
            $this->propietario,
            $this->direccion,
            $this->sin_adeudos_hasta->format('Y-m-d'),
            $this->vigente_hasta->format('Y-m-d'),
            $this->emisor_nombre,
        ]).'||';
    }

    public function selloValido(): bool
    {
        return SelloDigital::corresponde($this->cadenaOriginal(), $this->sello);
    }

    /** `vigente`, `vencida` o `cancelada`. */
    public function estado(): string
    {
        return match (true) {
            $this->cancelada_en !== null => 'cancelada',
            $this->vigente_hasta->toDateString() < now('America/Mexico_City')->toDateString() => 'vencida',
            default => 'vigente',
        };
    }

    public function enlaceDeValidacion(): string
    {
        // De APP_URL y no de la petición, para que el Host no decida a dónde apunta el QR.
        return rtrim((string) config('app.url'), '/').route('validar.carta', ['codigo' => $this->codigo], false);
    }
}
