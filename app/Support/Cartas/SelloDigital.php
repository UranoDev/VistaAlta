<?php

declare(strict_types=1);

namespace App\Support\Cartas;

use RuntimeException;

/**
 * El sello de una carta: firma Ed25519 de su cadena original, como el sello de un
 * CFDI. Solo quien tiene la llave privada puede producirlo.
 */
final class SelloDigital
{
    public static function disponible(): bool
    {
        return strlen((string) base64_decode((string) config('cartas.llave'), true)) === SODIUM_CRYPTO_SIGN_SEEDBYTES;
    }

    public static function sellar(string $cadena): string
    {
        $firma = sodium_crypto_sign_detached($cadena, sodium_crypto_sign_secretkey(self::llaves()));

        return sodium_bin2base64($firma, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }

    public static function corresponde(string $cadena, string $sello): bool
    {
        if (! self::disponible()) {
            return false;
        }

        try {
            $firma = sodium_base642bin($sello, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);

            return sodium_crypto_sign_verify_detached($firma, $cadena, sodium_crypto_sign_publickey(self::llaves()));
        } catch (\SodiumException) {
            return false;
        }
    }

    private static function llaves(): string
    {
        if (! self::disponible()) {
            throw new RuntimeException('Falta CARTAS_LLAVE en el .env (php artisan cartas:llave).');
        }

        return sodium_crypto_sign_seed_keypair((string) base64_decode((string) config('cartas.llave'), true));
    }
}
