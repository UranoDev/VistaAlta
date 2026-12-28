<?php

declare(strict_types=1);

namespace App\Support\Cartas;

use App\Models\Ajuste;

/**
 * Lo que la carta toma de «Configuración».
 */
final class DatosDeLaCarta
{
    public const TELEFONO = 'carta_telefono';

    public const CORREO = 'carta_correo';

    public const DOMICILIO = 'carta_domicilio';

    public const ADMINISTRACION = 'carta_administracion';

    public const SIGUIENTE_FOLIO = 'carta_siguiente_folio';

    /**
     * @return array{telefono: string, correo: string, domicilio: string, administracion: list<array{nombre: string, cargo: string}>}
     */
    public static function actuales(): array
    {
        return [
            'telefono' => (string) Ajuste::valor(self::TELEFONO),
            'correo' => (string) Ajuste::valor(self::CORREO),
            'domicilio' => (string) Ajuste::valor(self::DOMICILIO),
            'administracion' => array_values((array) json_decode((string) Ajuste::valor(self::ADMINISTRACION), true)),
        ];
    }

    /**
     * Lo que impide emitir, con los nombres que se ven en pantalla.
     *
     * @return list<string>
     */
    public static function faltantes(): array
    {
        $datos = self::actuales();

        $faltan = array_keys(array_filter([
            'teléfono de administración' => $datos['telefono'] === '',
            'correo de administración' => $datos['correo'] === '',
            'domicilio del fraccionamiento' => $datos['domicilio'] === '',
            'nombres de la administración' => $datos['administracion'] === [],
            'siguiente folio' => blank(Ajuste::valor(self::SIGUIENTE_FOLIO)),
            'llave para sellar (CARTAS_LLAVE en el servidor)' => ! SelloDigital::disponible(),
        ]));

        return $faltan;
    }
}
