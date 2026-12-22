<?php

declare(strict_types=1);

namespace App\Filament\Resources\AutorizacionesDeSabado\Pages;

use App\Filament\Resources\AutorizacionesDeSabado\AutorizacionesDeSabadoResource;
use App\Mail\AvisoDeSabados;
use App\Models\AutorizacionDeSabado;
use App\Models\User;
use App\Rules\DiaSolicitable;
use App\Support\Feriados;
use App\Support\Sabados\AvisoDeSolicitud;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class ListAutorizacionesDeSabado extends ListRecords
{
    protected static string $resource = AutorizacionesDeSabadoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pedir')
                ->label('Pedir autorización')
                ->modalHeading('Pedir autorización a nombre de un constructor')
                ->modalSubmitActionLabel('Enviar solicitud')
                ->schema([
                    Select::make('constructor_id')
                        ->label('Constructor')
                        ->options(fn (): array => User::query()
                            ->constructores()
                            ->orderBy('name')
                            ->orderBy('apellido')
                            ->get()
                            ->mapWithKeys(fn (User $c): array => [$c->id => $c->nombreCompleto().($c->constructora ? ' · '.$c->constructora : '')])
                            ->all())
                        ->searchable()
                        ->required()
                        ->helperText('Aparecen quienes ya se registraron y verificaron su correo y su celular.'),
                    Select::make('fecha')
                        ->label('Día')
                        ->options(fn (): array => Feriados::diasSolicitables())
                        ->searchable()
                        ->required()
                        ->rules([fn (Get $get): DiaSolicitable => new DiaSolicitable((int) $get('constructor_id'))]),
                    Checkbox::make('acepto_condiciones')
                        ->label('El constructor se compromete a no usar herramientas mecánicas, a no hacer ruido excesivo y a trabajar solo de 7:00 a 13:00.')
                        ->accepted()
                        ->validationMessages(['accepted' => 'Marca esta casilla para enviar la solicitud.']),
                ])
                ->action(function (array $data): void {
                    $autorizacion = AutorizacionDeSabado::query()->create([
                        'constructor_id' => $data['constructor_id'],
                        'fecha' => $data['fecha'],
                        'condiciones_aceptadas_en' => now(),
                        'capturada_por' => Auth::id(),
                    ]);

                    $this->avisarAlConstructor($autorizacion);
                    AvisoDeSolicitud::enviar($autorizacion);
                })
                ->successNotificationTitle('Solicitud registrada'),
        ];
    }

    private function avisarAlConstructor(AutorizacionDeSabado $autorizacion): void
    {
        try {
            Mail::to($autorizacion->constructor->email)->send(new AvisoDeSabados(
                asunto: 'Se pidió un permiso de trabajo a tu nombre',
                saludo: 'Hola, '.$autorizacion->constructor->name.'.',
                lineas: [
                    'La Administración registró a tu nombre una solicitud para trabajar el '.lcfirst(Feriados::enLetra($autorizacion->fecha)).', de 7:00 a 13:00, sin herramientas mecánicas y sin ruido excesivo.',
                    'Todavía no está autorizada. Te avisamos por correo cuando lo esté.',
                ],
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function getHeading(): string
    {
        return 'Trabajo en sábado';
    }

    public function getSubheading(): string
    {
        return 'Las solicitudes de los constructores. Al autorizar o rechazar, se les avisa por correo. La página para compartir es '.url('/constructores').'.';
    }
}
