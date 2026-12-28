<?php

declare(strict_types=1);

namespace App\Filament\Resources\AutorizacionesDeSabado;

use App\Enums\EstadoDeAutorizacion;
use App\Enums\TipoDeAutorizacion;
use App\Filament\Resources\AutorizacionesDeSabado\Pages\ListAutorizacionesDeSabado;
use App\Models\AutorizacionDeSabado;
use App\Support\Sabados\RespuestaDeSolicitud;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Las solicitudes de trabajo en sábado y de acceso de maquinaria. Son de lectura: las crea el
 * formulario de `/constructores`; aquí solo se autorizan o se rechazan, y la
 * respuesta le llega al constructor por correo.
 */
class AutorizacionesDeSabadoResource extends Resource
{
    protected static ?string $model = AutorizacionDeSabado::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $slug = 'autorizaciones-de-sabado';

    protected static ?string $navigationLabel = 'Permisos de obra';

    protected static ?string $modelLabel = 'solicitud';

    protected static ?string $pluralModelLabel = 'solicitudes de permiso';

    protected static ?int $navigationSort = 66;

    public static function getBreadcrumb(): string
    {
        return 'Permisos de obra';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->vigentes()->with(['constructor', 'capturista']))
            // Datos relacionados comparten celda: así cabe sin scroll horizontal.
            ->columns([
                TextColumn::make('fecha')
                    ->label('Día')
                    ->date('d/m/Y')
                    ->sortable()
                    ->description(fn (AutorizacionDeSabado $record): string => 'Pedida el '.$record->created_at->format('d/m/Y')),
                TextColumn::make('tipo')
                    ->label('Permiso')
                    ->formatStateUsing(fn (TipoDeAutorizacion $state): string => $state->etiqueta())
                    // Debajo van el domicilio de la obra y, si aplica, la maquinaria.
                    ->description(fn (AutorizacionDeSabado $record): string => implode(' · ', array_filter([
                        $record->direccion(),
                        $record->maquinaria,
                    ])))
                    ->searchable(['calle', 'numero', 'maquinaria'])
                    ->wrap(),
                TextColumn::make('constructor.name')
                    ->label('Constructor')
                    ->formatStateUsing(fn (AutorizacionDeSabado $record): string => $record->constructor->nombreCompleto())
                    ->description(fn (AutorizacionDeSabado $record): string => implode(' · ', array_filter([
                        $record->constructor->constructora,
                        $record->capturista ? 'Capturó '.$record->capturista->name : null,
                    ])))
                    ->searchable(['name', 'apellido', 'constructora'])
                    ->wrap(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (EstadoDeAutorizacion $state): string => $state->etiqueta())
                    ->color(fn (EstadoDeAutorizacion $state): string => match ($state) {
                        EstadoDeAutorizacion::Autorizada => 'success',
                        EstadoDeAutorizacion::Rechazada => 'danger',
                        EstadoDeAutorizacion::Pendiente => 'gray',
                    }),
            ])
            // En pantallas angostas cada solicitud es una tarjeta.
            ->stackedOnMobile()
            ->filters([
                SelectFilter::make('tipo')->label('Permiso')->options(
                    collect(TipoDeAutorizacion::cases())->mapWithKeys(fn ($t) => [$t->value => $t->etiqueta()])->all(),
                ),
                SelectFilter::make('estado')->label('Estado')->options(
                    collect(EstadoDeAutorizacion::cases())->mapWithKeys(fn ($e) => [$e->value => $e->etiqueta()])->all(),
                ),
            ])
            // La fecha más cercana primero; lo de ayer, que sigue a la vista, al final.
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw('case when fecha >= ? then 0 else 1 end', [now('America/Mexico_City')->toDateString()])
                ->orderBy('fecha')
                ->orderBy('id'))
            ->recordActions([
                self::accion('autorizar', 'Autorizar', EstadoDeAutorizacion::Autorizada, 'success'),
                self::accion('rechazar', 'Rechazar', EstadoDeAutorizacion::Rechazada, 'danger'),
            ])
            ->emptyStateHeading('Todavía no hay solicitudes')
            ->emptyStateDescription('Aquí aparecen las solicitudes que se envíen desde /constructores.');
    }

    private static function accion(string $nombre, string $etiqueta, EstadoDeAutorizacion $estado, string $color): Action
    {
        return Action::make($nombre)
            ->label($etiqueta)
            ->color($color)
            ->iconButton()
            ->icon($estado === EstadoDeAutorizacion::Autorizada ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedXCircle)
            ->tooltip($etiqueta)
            ->visible(fn (AutorizacionDeSabado $record): bool => $record->estado !== $estado)
            ->schema([Textarea::make('nota')->label('Nota para el constructor (opcional)')->maxLength(500)])
            ->action(function (AutorizacionDeSabado $record, array $data) use ($estado): void {
                RespuestaDeSolicitud::dar($record, $estado, Auth::user(), $data['nota'] ?? null);
            })
            ->successNotificationTitle($estado === EstadoDeAutorizacion::Autorizada ? 'Autorizada' : 'Rechazada');
    }

    public static function getPages(): array
    {
        return ['index' => ListAutorizacionesDeSabado::route('/')];
    }
}
