<?php

declare(strict_types=1);

namespace App\Filament\Resources\AutorizacionesDeSabado;

use App\Enums\EstadoDeAutorizacion;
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
use Illuminate\Support\Facades\Auth;

/**
 * Las solicitudes de permiso para trabajar en sábado. Son de lectura: las crea el
 * formulario de `/constructores`; aquí solo se autorizan o se rechazan, y la
 * respuesta le llega al constructor por correo.
 */
class AutorizacionesDeSabadoResource extends Resource
{
    protected static ?string $model = AutorizacionDeSabado::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $slug = 'autorizaciones-de-sabado';

    protected static ?string $navigationLabel = 'Trabajo en sábado';

    protected static ?string $modelLabel = 'solicitud';

    protected static ?string $pluralModelLabel = 'solicitudes de sábado';

    protected static ?int $navigationSort = 66;

    public static function getBreadcrumb(): string
    {
        return 'Trabajo en sábado';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['constructor', 'capturista']))
            ->columns([
                TextColumn::make('fecha')->label('Día')->date('d/m/Y')->sortable(),
                TextColumn::make('constructor.name')
                    ->label('Constructor')
                    ->formatStateUsing(fn (AutorizacionDeSabado $record): string => $record->constructor->nombreCompleto())
                    ->searchable(['name', 'apellido']),
                TextColumn::make('constructor.constructora')->label('Constructora')->placeholder('—')->searchable(),
                TextColumn::make('constructor.telefono')->label('Celular')->copyable(),
                TextColumn::make('constructor.email')->label('Correo')->copyable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (EstadoDeAutorizacion $state): string => $state->etiqueta())
                    ->color(fn (EstadoDeAutorizacion $state): string => match ($state) {
                        EstadoDeAutorizacion::Autorizada => 'success',
                        EstadoDeAutorizacion::Rechazada => 'danger',
                        EstadoDeAutorizacion::Pendiente => 'gray',
                    }),
                TextColumn::make('capturista.name')->label('Capturó')->placeholder('El constructor'),
                TextColumn::make('created_at')->label('Solicitada')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('estado')->label('Estado')->options(
                    collect(EstadoDeAutorizacion::cases())->mapWithKeys(fn ($e) => [$e->value => $e->etiqueta()])->all(),
                ),
            ])
            ->defaultSort('fecha', 'desc')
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
