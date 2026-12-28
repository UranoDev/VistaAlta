<?php

declare(strict_types=1);

namespace App\Filament\Resources\CartasDeNoAdeudo\Pages;

use App\Filament\Pages\Configuracion;
use App\Filament\Resources\CartasDeNoAdeudo\CartasDeNoAdeudoResource;
use App\Models\CartaDeNoAdeudo;
use App\Models\LoteRegistrado;
use App\Support\Cartas\DatosDeLaCarta;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListCartasDeNoAdeudo extends ListRecords
{
    protected static string $resource = CartasDeNoAdeudoResource::class;

    public function getTitle(): string
    {
        return 'Cartas de no adeudo';
    }

    public function getHeading(): string
    {
        return 'Cartas de no adeudo';
    }

    public function getSubheading(): ?string
    {
        $faltan = DatosDeLaCarta::faltantes();

        return $faltan === [] ? null : 'Para emitir falta: '.implode(', ', $faltan).'.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('configurar')
                ->label('Ir a Configuración')
                ->color('gray')
                ->url(fn (): string => Configuracion::getUrl())
                ->visible(fn (): bool => DatosDeLaCarta::faltantes() !== []),
            Action::make('emitir')
                ->label('Emitir carta')
                ->modalHeading('Emitir carta de no adeudo')
                ->modalDescription('La carta declara que la propiedad está al corriente hasta el último día de este mes.')
                ->modalSubmitActionLabel('Emitir y descargar')
                ->visible(fn (): bool => DatosDeLaCarta::faltantes() === [])
                ->schema([
                    Select::make('lote_id')
                        ->label('Tomar de Registros (opcional)')
                        ->options(fn (): array => self::lotes()->mapWithKeys(
                            fn (LoteRegistrado $l): array => [$l->id => $l->registro->nombre.' · '.self::direccion($l)],
                        )->all())
                        ->searchable()
                        ->optionsLimit(500)
                        ->live()
                        ->afterStateUpdated(function (mixed $state, Set $set): void {
                            $lote = $state ? LoteRegistrado::query()->with('registro')->find($state) : null;

                            if ($lote !== null) {
                                $set('propietario', $lote->registro->nombre);
                                $set('direccion', self::direccion($lote));
                            }
                        }),
                    Radio::make('tratamiento')
                        ->label('Tratamiento')
                        ->options(['Sr.' => 'Sr.', 'Sra.' => 'Sra.'])
                        ->inline()
                        ->required(),
                    TextInput::make('propietario')
                        ->label('Nombre del propietario')
                        ->maxLength(120)
                        ->required(),
                    TextInput::make('direccion')
                        ->label('Dirección de la propiedad')
                        ->placeholder('Margarita #8')
                        ->maxLength(120)
                        ->required(),
                ])
                ->action(function (array $data): StreamedResponse {
                    $lote = filled($data['lote_id'] ?? null) ? LoteRegistrado::query()->find($data['lote_id']) : null;

                    $carta = CartaDeNoAdeudo::emitir(
                        [...$data, 'registro_de_propietario_id' => $lote?->registro_de_propietario_id],
                        Auth::user(),
                    );

                    Notification::make()->title('Carta '.$carta->clave().' emitida')->success()->send();

                    return CartasDeNoAdeudoResource::descarga($carta);
                }),
        ];
    }

    /**
     * @return Collection<int, LoteRegistrado>
     */
    private static function lotes(): Collection
    {
        return LoteRegistrado::query()->with('registro')->orderBy('calle')->orderBy('numero_oficial')->get();
    }

    private static function direccion(LoteRegistrado $lote): string
    {
        return $lote->numero_oficial !== ''
            ? $lote->calle->value.' #'.$lote->numero_oficial
            : trim($lote->calle->value.' '.$lote->ubicacion());
    }
}
