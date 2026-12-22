<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EstadoDeAutorizacion;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * La solicitud de un constructor para trabajar un sábado, de 7:00 a 13:00, sin
 * herramientas mecánicas ni ruido. Nace pendiente; la Administración la autoriza
 * o la rechaza desde el panel.
 */
#[Fillable(['constructor_id', 'fecha', 'condiciones_aceptadas_en', 'capturada_por'])]
class AutorizacionDeSabado extends Model
{
    protected $table = 'autorizaciones_de_sabado';

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'estado' => EstadoDeAutorizacion::class,
            'condiciones_aceptadas_en' => 'datetime',
            'resuelta_en' => 'datetime',
        ];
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

    public function resolver(EstadoDeAutorizacion $estado, User $quien, ?string $nota = null): void
    {
        $this->forceFill([
            'estado' => $estado,
            'resuelta_en' => now(),
            'resuelta_por' => $quien->id,
            'nota' => filled($nota) ? trim($nota) : null,
        ])->save();
    }
}
