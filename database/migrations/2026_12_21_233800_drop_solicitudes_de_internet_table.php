<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Se retiró la lista de espera de internet. **Borra los domicilios y celulares
     * anotados**: `down()` vuelve a crear la tabla, vacía.
     */
    public function up(): void
    {
        Schema::dropIfExists('solicitudes_de_internet');
    }

    public function down(): void
    {
        Schema::create('solicitudes_de_internet', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('numero')->unique();
            $table->string('calle');
            $table->string('numero_oficial', 20);
            $table->string('manzana', 20);
            $table->string('lote', 20);
            $table->string('celular', 10);
            $table->timestamps();

            $table->unique(['calle', 'numero_oficial', 'manzana', 'lote'], 'solicitudes_de_internet_domicilio_unico');
            $table->index('celular');
        });
    }
};
