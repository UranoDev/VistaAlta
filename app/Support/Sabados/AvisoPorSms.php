<?php

declare(strict_types=1);

namespace App\Support\Sabados;

use App\Enums\TipoDeAutorizacion;
use App\Models\Ajuste;
use App\Models\AutorizacionDeSabado;
use App\Support\Otp\OtpSender;
use Illuminate\Support\Str;

/**
 * El SMS al celular de la Administración por cada solicitud que envía un
 * constructor, con un enlace de una hora que la autoriza. Sin celular configurado
 * no se manda nada; si el envío falla, la solicitud queda igual.
 */
class AvisoPorSms
{
    public const VIGENCIA_EN_MINUTOS = 60;

    public function __construct(private readonly OtpSender $sms) {}

    public function enviar(AutorizacionDeSabado $autorizacion): void
    {
        $celular = Ajuste::valor(Ajuste::CELULAR_DEL_ADMIN);

        if (blank($celular)) {
            return;
        }

        $token = Str::random(20);

        $autorizacion->forceFill([
            'enlace_hash' => hash('sha256', $token),
            'enlace_expira_en' => now()->addMinutes(self::VIGENCIA_EN_MINUTOS),
        ])->save();

        // El dominio sale de APP_URL y no de la petición: quien manda el formulario
        // podría falsear el Host y hacer que el enlace apunte a otro sitio.
        $enlace = rtrim((string) config('app.url'), '/').route('autorizar.enlace', ['token' => $token], false);

        $constructor = $autorizacion->constructor;
        $solicitud = $autorizacion->tipo === TipoDeAutorizacion::Maquinaria ? 'maquinaria' : 'trabajo';

        // Sin acentos y con el nombre recortado, para que quepa en un SMS.
        $texto = Str::ascii(Str::limit($constructor->constructora ?: $constructor->nombreCompleto(), 40, ''))
            .' solicita '.$solicitud.' el '.$autorizacion->fecha->format('d/m')
            .', para autorizar dar click aqui: '.$enlace;

        try {
            $this->sms->mensaje($celular, $texto);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
