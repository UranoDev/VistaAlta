<?php

declare(strict_types=1);

namespace App\Filament\Resources\AutorizacionesDeSabado\Pages;

use App\Enums\Calle;
use App\Enums\TipoDeAutorizacion;
use App\Filament\Resources\AutorizacionesDeSabado\AutorizacionesDeSabadoResource;
use App\Mail\AvisoDeSabados;
use App\Models\AutorizacionDeSabado;
use App\Models\User;
use App\Rules\DiaSolicitable;
use App\Support\Feriados;
use App\Support\Sabados\Horario;
use App\Support\Sabados\AvisoDeSolicitud;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
                    Select::make('tipo')
                        ->label('Permiso')
                        ->options(collect(TipoDeAutorizacion::cases())->mapWithKeys(fn (TipoDeAutorizacion $t): array => [$t->value => $t->etiqueta()])->all())
                        ->default(TipoDeAutorizacion::Trabajo->value)
                        ->selectablePlaceholder(false)
                        ->required()
                        ->live(),
                    TextInput::make('maquinaria')
                        ->label('Maquinaria que va a entrar')
                        ->maxLength(255)
                        ->required()
                        ->visible(fn (Get $get): bool => self::tipo($get('tipo')) === TipoDeAutorizacion::Maquinaria),
                    Radio::make('calle')
                        ->label('Calle')
                        ->options(Calle::opciones())
                        ->columns(3)
                        ->required(),
                    TextInput::make('numero')
                        ->label('Número')
                        ->helperText('Número oficial, o manzana y lote.')
                        ->maxLength(60)
                        ->required(),
                    Select::make('fecha')
                        ->label('Día')
                        ->options(fn (Get $get): array => Feriados::diasSolicitables(self::tipo($get('tipo'))))
                        // Los días hábiles de un año pasan del tope de 50 opciones.
                        ->optionsLimit(400)
                        ->searchable()
                        ->required()
                        ->rules([fn (Get $get): DiaSolicitable => new DiaSolicitable((int) $get('constructor_id'), self::tipo($get('tipo')))]),
                    Checkbox::make('acepto_condiciones')
                        ->label(fn (Get $get): string => 'El constructor se compromete a cumplir el horario '.Horario::de(TipoDeAutorizacion::Trabajo).', '.self::tipo($get('tipo'))->condiciones().'.')
                        ->accepted()
                        ->visible(fn (Get $get): bool => self::tipo($get('tipo')) === TipoDeAutorizacion::Trabajo)
                        ->validationMessages(['accepted' => 'Marca esta casilla para enviar la solicitud.']),
                ])
                ->action(function (array $data): void {
                    $autorizacion = AutorizacionDeSabado::query()->create([
                        'constructor_id' => $data['constructor_id'],
                        'fecha' => $data['fecha'],
                        'tipo' => self::tipo($data['tipo']),
                        'maquinaria' => $data['maquinaria'] ?? null,
                        'calle' => $data['calle'],
                        'numero' => $data['numero'],
                        'condiciones_aceptadas_en' => self::tipo($data['tipo']) === TipoDeAutorizacion::Trabajo ? now() : null,
                        'capturada_por' => Auth::id(),
                    ]);

                    $this->avisarAlConstructor($autorizacion);
                    AvisoDeSolicitud::enviar($autorizacion);
                })
                ->successNotificationTitle('Solicitud registrada'),
        ];
    }

    private static function tipo(mixed $valor): TipoDeAutorizacion
    {
        return $valor instanceof TipoDeAutorizacion ? $valor : (TipoDeAutorizacion::tryFrom((string) $valor) ?? TipoDeAutorizacion::Trabajo);
    }

    private function avisarAlConstructor(AutorizacionDeSabado $autorizacion): void
    {
        try {
            Mail::to($autorizacion->constructor->email)->send(new AvisoDeSabados(
                asunto: 'Se pidió un permiso '.($autorizacion->maquinaria ? 'de maquinaria' : 'de trabajo').' a tu nombre',
                saludo: 'Hola, '.$autorizacion->constructor->name.'.',
                lineas: [
                    'La Administración registró a tu nombre una solicitud '.$autorizacion->tipo->para().' para el '.lcfirst(Feriados::enLetra($autorizacion->fecha)).', de 7:00 a 13:00, '.$autorizacion->tipo->condiciones().'.',
                    'Domicilio: '.$autorizacion->direccion().'.',
                    'Todavía no está autorizada. Te avisamos por correo cuando lo esté.',
                ],
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function getHeading(): string
    {
        return 'Permisos de obra';
    }

    public function getSubheading(): string
    {
        return 'Las solicitudes de trabajo y de maquinaria de los constructores. Al autorizar o rechazar, se les avisa por correo. La página para compartir es '.url('/constructores').'.';
    }
}
