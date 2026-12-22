<?php

namespace App\Providers;

use App\Support\Otp\ArrayOtpSender;
use App\Support\Otp\AwsOtpSender;
use App\Support\Otp\LogOtpSender;
use App\Support\Otp\OtpSender;
use App\Support\Otp\TwilioOtpSender;
use Aws\PinpointSMSVoiceV2\PinpointSMSVoiceV2Client;
use Filament\Tables\Table;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(OtpSender::class, fn () => match (config('services.otp.channel')) {
            'array' => new ArrayOtpSender,
            'twilio' => new TwilioOtpSender,
            'aws' => new AwsOtpSender(new PinpointSMSVoiceV2Client([
                'region' => config('services.aws_sms.region'),
                'version' => 'latest',
                'credentials' => [
                    'key' => (string) config('services.aws_sms.key'),
                    'secret' => (string) config('services.aws_sms.secret'),
                ],
                // Quien pide el código está esperando la página.
                'http' => ['connect_timeout' => 5, 'timeout' => 10],
            ])),
            default => new LogOtpSender,
        });

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Las tablas del panel abren con 50 renglones.
        Table::configureUsing(fn (Table $table) => $table->defaultPaginationPageOption(50));
    }
}
