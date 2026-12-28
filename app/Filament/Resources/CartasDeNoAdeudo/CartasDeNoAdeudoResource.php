<?php

declare(strict_types=1);

namespace App\Filament\Resources\CartasDeNoAdeudo;

use App\Filament\Resources\CartasDeNoAdeudo\Pages\ListCartasDeNoAdeudo;
use App\Models\CartaDeNoAdeudo;
use App\Support\Cartas\PdfDeCarta;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Las Cartas de No Adeudo emitidas. Se emiten desde el listado; no se editan.
 */
class CartasDeNoAdeudoResource extends Resource
{
    protected static ?string $model = CartaDeNoAdeudo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?string $slug = 'cartas-de-no-adeudo';

    protected static ?string $navigationLabel = 'Cartas de no adeudo';

    protected static ?string $modelLabel = 'carta';

    protected static ?string $pluralModelLabel = 'cartas de no adeudo';

    protected static ?int $navigationSort = 67;

    public static function getBreadcrumb(): string
    {
        return 'Cartas de no adeudo';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('folio')
                    ->label('Folio')
                    ->formatStateUsing(fn (CartaDeNoAdeudo $record): string => $record->clave())
                    ->sortable(),
                TextColumn::make('propietario')
                    ->label('Propietario')
                    ->description(fn (CartaDeNoAdeudo $record): string => $record->direccion)
                    ->searchable(['propietario', 'direccion'])
                    ->wrap(),
                TextColumn::make('fecha_emision')
                    ->label('Emitida')
                    ->date('d/m/Y')
                    ->description(fn (CartaDeNoAdeudo $record): string => 'Vence '.$record->vigente_hasta->format('d/m/Y'))
                    ->sortable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->state(fn (CartaDeNoAdeudo $record): string => ucfirst($record->estado()))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Vigente' => 'success',
                        'Cancelada' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->stackedOnMobile()
            ->defaultSort('folio', 'desc')
            ->recordActions([
                Action::make('descargar')
                    ->label('Descargar PDF')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->tooltip('Descargar PDF')
                    ->action(fn (CartaDeNoAdeudo $record): StreamedResponse => self::descarga($record)),
                Action::make('cancelar')
                    ->label('Cancelar carta')
                    ->iconButton()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->tooltip('Cancelar carta')
                    ->requiresConfirmation()
                    ->modalDescription('La carta aparecerá como cancelada al validarla. No se puede deshacer.')
                    ->visible(fn (CartaDeNoAdeudo $record): bool => $record->cancelada_en === null)
                    ->action(fn (CartaDeNoAdeudo $record) => $record->forceFill(['cancelada_en' => now()])->save())
                    ->successNotificationTitle('Carta cancelada'),
            ])
            ->emptyStateHeading('Todavía no hay cartas')
            ->emptyStateDescription('Aquí aparecen las cartas que se emitan.');
    }

    public static function descarga(CartaDeNoAdeudo $carta): StreamedResponse
    {
        $pdf = PdfDeCarta::generar($carta);

        return response()->streamDownload(fn () => print ($pdf), $carta->clave().'.pdf', ['Content-Type' => 'application/pdf']);
    }

    public static function getPages(): array
    {
        return ['index' => ListCartasDeNoAdeudo::route('/')];
    }
}
