<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['admin', 'constructor', 'cobrador', 'vigilancia', 'comite', 'propietario'] as $rol) {
            Role::findOrCreate($rol, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Hasta hoy tener cuenta era ser de la Mesa Directiva: las que existen
        // quedan como Admin para que nadie pierda el panel.
        User::query()->get()->each->assignRole('admin');
    }

    public function down(): void
    {
        Role::query()->whereIn('name', ['admin', 'constructor', 'cobrador', 'vigilancia', 'comite', 'propietario'])->delete();
    }
};
