<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Ajuste;
use App\Support\Telefono;
use BackedEnum;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Configuracion extends Page
{
    protected string $view = 'filament.pages.configuracion';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $slug = 'configuracion';

    protected static ?string $title = 'Configuración';

    protected static ?int $navigationSort = 95;

    /** @var array<string, mixed> */
    public array $data = [];

    public function mount(): void
    {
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
}
