<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Otp;

use App\Support\Otp\AwsOtpSender;
use Aws\MockHandler;
use Aws\PinpointSMSVoiceV2\PinpointSMSVoiceV2Client;
use Aws\Result;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AwsOtpSenderTest extends TestCase
{
    public static function destinos(): array
    {
        return [
            'diez dígitos, con +52 y sin el 1' => ['5512345678', '+525512345678'],
            'ya en E.164 se respeta' => ['+12025550123', '+12025550123'],
        ];
    }

    #[DataProvider('destinos')]
    public function test_manda_el_codigo_como_sms_transaccional(string $destino, string $esperado): void
    {
        config(['services.aws_sms.pais_lada' => '+52']);
        $simulado = new MockHandler([new Result(['MessageId' => 'm-1'])]);

        (new AwsOtpSender(new PinpointSMSVoiceV2Client([
            'region' => 'us-east-1',
            'version' => 'latest',
            'credentials' => ['key' => 'k', 'secret' => 's'],
            'handler' => $simulado,
        ])))->send($destino, '123456');

        $comando = $simulado->getLastCommand();
        $this->assertSame('SendTextMessage', $comando->getName());
        $this->assertSame($esperado, $comando['DestinationPhoneNumber']);
        $this->assertSame('TRANSACTIONAL', $comando['MessageType']);
        $this->assertStringContainsString('123456', $comando['MessageBody']);
    }
}
