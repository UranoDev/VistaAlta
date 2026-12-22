<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El acceso de maquinaria no pide casilla: ahí no hay aceptación que fechar.
        Schema::table('autorizaciones_de_sabado', function (Blueprint $table) {
            $table->timestamp('condiciones_aceptadas_en')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('autorizaciones_de_sabado', function (Blueprint $table) {
            $table->timestamp('condiciones_aceptadas_en')->nullable(false)->useCurrent()->change();
        });
    }
};
