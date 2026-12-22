<?php

declare(strict_types=1);

namespace App\Support\Registro;

/**
 * Lo que `ConfirmacionDelRegistro` necesita saber de quien se verifica: qué
 * medios dio, cuáles ya verificó y a dónde lleva el enlace del correo. Lo
 * cumplen el registro de propietarios y el de constructores.
 */
interface Verificable
{
    public function tieneCorreo(): bool;

    public function tieneTelefono(): bool;

    public function correoVerificado(): bool;

    public function telefonoVerificado(): bool;

    public function correoVencido(): bool;

    public function telefonoVencido(): bool;

    /** La dirección que el correo ofrece como botón; el GET solo muestra una página con botón. */
    public function enlaceDeCorreo(string $token): string;
}
