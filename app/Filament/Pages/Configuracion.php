<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Ajuste;
use App\Models\CartaDeNoAdeudo;
use App\Models\Feriado;
use App\Support\Cartas\DatosDeLaCarta;
use App\Support\Feriados;
use App\Support\Sabados\Horario;
use App\Support\Telefono;
use BackedEnum;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

class Configuracion extends Page
{
    protected string $view = 'filament.pages.configuracion';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $slug = 'configuracion';

    protected static ?string $title = 'Configuración';

    protected static ?int $navigationSort = 95;

    /** @var array<string, mixed> */
    public array $data = [];

    public int $anio;

    public function mount(): void
    {
        $this->anio = Feriados::anioVigente();
        $datos = DatosDeLaCarta::actuales();

        $this->form->fill([
            'celular_del_admin' => Ajuste::valor(Ajuste::CELULAR_DEL_ADMIN),
            Ajuste::SABADO_DESDE => Horario::desde(),
            Ajuste::SABADO_HASTA => Horario::hasta(),
            DatosDeLaCarta::TELEFONO => $datos['telefono'],
            DatosDeLaCarta::CORREO => $datos['correo'],
            DatosDeLaCarta::DOMICILIO => $datos['domicilio'],
            DatosDeLaCarta::ADMINISTRACION => $datos['administracion'],
            DatosDeLaCarta::SIGUIENTE_FOLIO => Ajuste::valor(DatosDeLaCarta::SIGUIENTE_FOLIO),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            TextInput::make('celular_del_admin')
                ->label('Celular del administrador')
                ->tel()
                ->helperText('Cuando un constructor envía una solicitud, a este celular llega un SMS con un enlace que la autoriza. El enlace dura 1 hora. Si lo dejas vacío no se manda el SMS.')
                ->rule(fn (): Closure => function (string $atributo, mixed $valor, Closure $falla): void {
                    if (strlen(Telefono::aDiezDigitos((string) $valor)) !== 10) {
                        $falla('Escribe un celular de 10 dígitos.');
                    }
                }),
            Section::make('Horario de trabajo en sábado')
                ->description('Sale en la solicitud del constructor y en los correos de su permiso.')
                ->columns(['sm' => 2])
                ->schema([
                    TextInput::make(Ajuste::SABADO_DESDE)->label('Desde')->type('time')->required(),
                    TextInput::make(Ajuste::SABADO_HASTA)->label('Hasta')->type('time')->required()
                        ->rule(fn (Get $get): Closure => function (string $atributo, mixed $valor, Closure $falla) use ($get): void {
                            if ((string) $valor <= (string) $get(Ajuste::SABADO_DESDE)) {
                                $falla('La hora final debe ser después de la inicial.');
                            }
                        }),
                ]),
            Section::make('Cartas de no adeudo')
                ->description('Estos datos salen impresos en las cartas que se emitan a partir de ahora.')
                ->columns(['sm' => 2])
                ->schema([
                    TextInput::make(DatosDeLaCarta::TELEFONO)->label('Teléfono de administración')->maxLength(40),
                    TextInput::make(DatosDeLaCarta::CORREO)->label('Correo de administración')->email()->maxLength(120),
                    TextInput::make(DatosDeLaCarta::DOMICILIO)->label('Domicilio del fraccionamiento')->maxLength(200)->columnSpanFull(),
                    Repeater::make(DatosDeLaCarta::ADMINISTRACION)
                        ->label('Nombres de la administración')
                        ->schema([
                            TextInput::make('nombre')->label('Nombre')->maxLength(120)->required(),
                            TextInput::make('cargo')->label('Cargo')->maxLength(60)->required(),
                        ])
                        ->columns(2)
                        ->maxItems(8)
                        ->defaultItems(0)
                        ->reorderable()
                        ->addActionLabel('Agregar persona')
                        ->columnSpanFull(),
                    TextInput::make(DatosDeLaCarta::SIGUIENTE_FOLIO)
                        ->label('Siguiente folio')
                        ->helperText('Con 12, la siguiente carta es la CNA012.')
                        ->integer()
                        ->minValue(fn (): int => (int) CartaDeNoAdeudo::query()->max('folio') + 1),
                ]),
        ]);
    }

    public function guardar(): void
    {
        $estado = $this->form->getState();
        $celular = Telefono::aDiezDigitos((string) ($estado['celular_del_admin'] ?? ''));

        Ajuste::guardar(Ajuste::CELULAR_DEL_ADMIN, $celular === '' ? null : $celular);
        Ajuste::guardar(Ajuste::SABADO_DESDE, substr((string) $estado[Ajuste::SABADO_DESDE], 0, 5));
        Ajuste::guardar(Ajuste::SABADO_HASTA, substr((string) $estado[Ajuste::SABADO_HASTA], 0, 5));

        foreach ([DatosDeLaCarta::TELEFONO, DatosDeLaCarta::CORREO, DatosDeLaCarta::DOMICILIO, DatosDeLaCarta::SIGUIENTE_FOLIO] as $clave) {
            Ajuste::guardar($clave, filled($estado[$clave] ?? null) ? trim((string) $estado[$clave]) : null);
        }

        $administracion = array_values((array) ($estado[DatosDeLaCarta::ADMINISTRACION] ?? []));
        Ajuste::guardar(DatosDeLaCarta::ADMINISTRACION, json_encode($administracion, JSON_UNESCAPED_UNICODE));

        $this->data['celular_del_admin'] = $celular;

        Notification::make()->title('Guardado')->success()->send();
    }

    /**
     * Desde este año hasta el siguiente al último generado, para no dejar años en medio sin feriados.
     *
     * @return list<int>
     */
    public function anios(): array
    {
        $actual = (int) now('America/Mexico_City')->year;

        return range($actual, max($actual, Feriados::ultimoAnio()) + 1);
    }

    public function generarFeriados(): void
    {
        abort_unless(in_array($this->anio, $this->anios(), true), 422);

        Feriado::generar($this->anio);

        Notification::make()->title("Días de {$this->anio} actualizados")->success()->send();
    }

    public function moverFeriado(int $id, bool $aObligatorio): void
    {
        Feriado::query()->findOrFail($id)->mover($aObligatorio);
    }

    /**
     * @return Collection<int, Feriado>
     */
    public function feriados(): Collection
    {
        return Feriado::query()->whereYear('fecha', $this->anio)->orderBy('fecha')->get();
    }
}
