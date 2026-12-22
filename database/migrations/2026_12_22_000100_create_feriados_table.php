<?php

use App\Models\Feriado;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feriados', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->unique();
            $table->string('nombre');
            $table->boolean('obligatorio');
            // La Administración lo pasó de opcional a obligatorio: al actualizar se respeta.
            $table->boolean('movido')->default(false);
            $table->timestamps();
        });

        // Lo que queda de 2026 y todo 2027, para que el sitio no quede sin feriados al desplegar.
        Feriado::generar(2026);
        Feriado::generar(2027);
    }

    public function down(): void
    {
        Schema::dropIfExists('feriados');
    }
};
