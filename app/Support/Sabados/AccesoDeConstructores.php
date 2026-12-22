<?php

declare(strict_types=1);

namespace App\Support\Sabados;

use App\Mail\AvisoDeSabados;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Entrar a `/constructores`: la persona escribe su correo, le llega un código de seis
 * dígitos y, al escribirlo, queda con sesión por 30 días.
 *
 * El código se guarda con hash, vence en 10 minutos y se anula tras 5 intentos
 * fallidos. Solo entran las cuentas con correo y celular verificados.
 */
class AccesoDeConstructores
{
    public const VIGENCIA_MINUTOS = 10;

    public const MAX_INTENTOS = 5;

    public const ESPERA_ENTRE_ENVIOS = 60;

    /** Lo que dura la sesión: 30 días, en minutos. */
    public const SESION_MINUTOS = 30 * 24 * 60;

    /**
     * Segundos que faltan para poder pedir otro código, o 0.
     */
    public function espera(User $usuario): int
    {
        if ($usuario->acceso_enviado_en === null) {
            return 0;
        }

        return max(0, self::ESPERA_ENTRE_ENVIOS - (int) $usuario->acceso_enviado_en->diffInSeconds(now(), true));
    }

    /**
     * Manda un código nuevo; el anterior deja de servir.
     */
    public function enviarCodigo(User $usuario): void
    {
        $codigo = (string) random_int(100000, 999999);

        $usuario->forceFill([
            'acceso_codigo_hash' => Hash::make($codigo),
            'acceso_expira_en' => now()->addMinutes(self::VIGENCIA_MINUTOS),
            'acceso_intentos' => 0,
            'acceso_enviado_en' => now(),
        ])->save();

        try {
            Mail::to($usuario->email)->send(new AvisoDeSabados(
                asunto: 'Tu código para entrar a Vista Alta',
                saludo: 'Hola, '.$usuario->name.'.',
                lineas: ['Escribe este código para entrar. Sirve por '.self::VIGENCIA_MINUTOS.' minutos. Si tú no lo pediste, ignora este correo.'],
                codigo: $codigo,
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function codigoCorrecto(User $usuario, string $codigo): bool
    {
        if ($usuario->acceso_codigo_hash === null
            || $usuario->accesoVencido()
            || $usuario->acceso_intentos >= self::MAX_INTENTOS) {
            return false;
        }

        if (! Hash::check($codigo, $usuario->acceso_codigo_hash)) {
            $usuario->increment('acceso_intentos');

            return false;
        }

        // Un código sirve una sola vez.
        $usuario->forceFill(['acceso_codigo_hash' => null, 'acceso_expira_en' => null])->save();

        return true;
    }

    /**
     * Abre la sesión de 30 días.
     */
    public function iniciarSesion(User $usuario): void
    {
        $guard = Auth::guard('constructores');
        $guard->setRememberDuration(self::SESION_MINUTOS);
        $guard->login($usuario, remember: true);
    }
}
