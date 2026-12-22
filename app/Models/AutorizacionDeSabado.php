<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Calle;
use App\Enums\EstadoDeAutorizacion;
use App\Enums\TipoDeAutorizacion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * La solicitud de un constructor para un sábado o un feriado opcional, de 7:00 a
 * 13:00: trabajar o meter maquinaria (`tipo`). Nace pendiente; la Administración la autoriza
 * o la rechaza desde el panel.
 */
#[Fillable(['constructor_id', 'fecha', 'condiciones_aceptadas_en', 'capturada_por', 'tipo', 'maquinaria', 'calle', 'numero'])]
class AutorizacionDeSabado extends Model
{
    protected $attributes = ['tipo' => 'trabajo'];

    protected $table = 'autorizaciones_de_sabado';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'tipo' => TipoDeAutorizacion::class,
            'calle' => Calle::class,
            'estado' => EstadoDeAutorizacion::class,
            'condiciones_aceptadas_en' => 'datetime',
            'resuelta_en' => 'datetime',
            'enlace_expira_en' => 'datetime',
        ];
    }

    /**
     * Las que se muestran en las listas: la de una fecha que ya pasó se ve todavía
     * al día siguiente y después ya no. El registro no se borra.
     *
     * @param  Builder<AutorizacionDeSabado>  $consulta
     */
    public function scopeVigentes(Builder $consulta): void
    {
        // El «hoy» del fraccionamiento, no el del servidor (UTC).
        $consulta->whereDate('fecha', '>=', now('America/Mexico_City')->subDay()->toDateString());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function constructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'constructor_id');
    }

    /**
     * Quien la capturó desde el panel a nombre del constructor; vacío si la pidió él.
     *
     * @return BelongsTo<User, $this>
     */
    public function capturista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'capturada_por');
    }

    /** «Margarita 128» o «Nube Mz 3 lote 5»; vacío si es anterior a que se preguntara. */
    public function direccion(): string
    {
        return trim($this->calle?->value.' '.$this->numero);
    }

    public function resolver(EstadoDeAutorizacion $estado, ?User $quien, ?string $nota = null): void
    {
        $this->forceFill([
            'estado' => $estado,
            'resuelta_en' => now(),
            'resuelta_por' => $quien?->id,
            'nota' => filled($nota) ? trim($nota) : null,
        ])->save();
    }
}
