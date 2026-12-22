<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Agrega roles a una cuenta. Es como se le da el panel a una cuenta recién creada
 * con `make:filament-user`, que nace sin ninguno.
 */
class AsignarRol extends Command
{
    protected $signature = 'usuario:rol {correo} {roles* : admin, constructor, cobrador, vigilancia, comite, propietario}';

    protected $description = 'Agrega uno o más roles a una cuenta';

    public function handle(): int
    {
        $usuario = User::query()->where('email', $this->argument('correo'))->first();

        if ($usuario === null) {
            $this->error('No hay ninguna cuenta con ese correo.');

            return self::FAILURE;
        }

        $roles = [];

        foreach ((array) $this->argument('roles') as $nombre) {
            $rol = Rol::tryFrom($nombre);

            if ($rol === null) {
                $this->error("No existe el rol «{$nombre}». Son: ".implode(', ', array_column(Rol::cases(), 'value')).'.');

                return self::FAILURE;
            }

            $roles[] = $rol->value;
        }

        $usuario->assignRole($roles);
        $this->info($usuario->email.': '.$usuario->getRoleNames()->implode(', '));

        return self::SUCCESS;
    }
}
