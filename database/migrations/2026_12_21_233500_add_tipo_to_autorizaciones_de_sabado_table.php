<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('autorizaciones_de_sabado', function (Blueprint $table) {
            // Lo que ya existe son permisos de trabajo.
            $table->string('tipo', 20)->default('trabajo');
            $table->string('maquinaria')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('autorizaciones_de_sabado', function (Blueprint $table) {
            $table->dropColumn(['tipo', 'maquinaria']);
        });
    }
};
