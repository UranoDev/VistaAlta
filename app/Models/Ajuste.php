<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Un ajuste del sitio: una clave y su valor, editables desde «Configuración».
 */
#[Fillable(['clave', 'valor'])]
class Ajuste extends Model
{
    /** A qué celular se le avisa de cada solicitud nueva. */
    public const CELULAR_DEL_ADMIN = 'celular_del_admin';

    protected $primaryKey = 'clave';

    protected $keyType = 'string';

    public $incrementing = false;

    public static function valor(string $clave): ?string
    {
        return self::query()->find($clave)?->getAttribute('valor');
    }

    public static function guardar(string $clave, ?string $valor): void
    {
        self::query()->updateOrCreate(['clave' => $clave], ['valor' => $valor]);
    }
}
