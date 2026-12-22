<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Ajuste;
use App\Models\Feriado;
use App\Support\Feriados;
use App\Support\Telefono;
use BackedEnum;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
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
        $this->form->fill(['celular_del_admin' => Ajuste::valor(Ajuste::CELULAR_DEL_ADMIN)]);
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
        ]);
    }

    public function guardar(): void
    {
        $celular = Telefono::aDiezDigitos((string) ($this->form->getState()['celular_del_admin'] ?? ''));

        Ajuste::guardar(Ajuste::CELULAR_DEL_ADMIN, $celular === '' ? null : $celular);
        $this->form->fill(['celular_del_admin' => $celular]);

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
