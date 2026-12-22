<?php

declare(strict_types=1);

namespace App\Support\Otp;

use Aws\PinpointSMSVoiceV2\PinpointSMSVoiceV2Client;

/**
 * Envío por SMS con AWS End User Messaging (ver docs/adr/0001).
 */
class AwsOtpSender implements OtpSender
{
    public function __construct(private readonly PinpointSMSVoiceV2Client $aws) {}

    public function send(string $destinatario, string $codigo): void
    {
        // El mismo texto que por Twilio: cabe en un segmento.
        $this->mensaje($destinatario, TwilioOtpSender::cuerpo($codigo));
    }

    public function mensaje(string $destinatario, string $texto): void
    {
        $this->aws->sendTextMessage([
            'DestinationPhoneNumber' => $this->normalizarTelefono($destinatario),
            'MessageBody' => $texto,
            'MessageType' => 'TRANSACTIONAL',
        ]);
    }

    /**
     * Para AWS un celular de México va con `+52`, sin el `1` que pide Twilio:
     * con `+521` el mensaje no llega.
     */
    private function normalizarTelefono(string $telefono): string
    {
        return str_starts_with($telefono, '+')
            ? $telefono
            : config('services.aws_sms.pais_lada').$telefono;
    }
}
