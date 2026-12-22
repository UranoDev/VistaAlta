<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dónde es la obra. Vacíos solo en lo que se pidió antes de preguntarlo.
        Schema::table('autorizaciones_de_sabado', function (Blueprint $table) {
            $table->string('calle', 40)->nullable();
            // Número oficial o manzana y lote, como lo escriba quien pide.
            $table->string('numero', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('autorizaciones_de_sabado', function (Blueprint $table) {
            $table->dropColumn(['calle', 'numero']);
        });
    }
};
