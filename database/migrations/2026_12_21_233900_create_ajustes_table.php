<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lo que la Administración cambia desde el panel, sin tocar el servidor.
        Schema::create('ajustes', function (Blueprint $table) {
            $table->string('clave')->primary();
            $table->string('valor')->nullable();
            $table->timestamps();
        });

        // El enlace que llega por SMS para autorizar sin entrar al panel.
        Schema::table('autorizaciones_de_sabado', function (Blueprint $table) {
            $table->string('enlace_hash', 64)->nullable()->unique();
            $table->timestamp('enlace_expira_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('autorizaciones_de_sabado', function (Blueprint $table) {
            $table->dropUnique(['enlace_hash']);
            $table->dropColumn(['enlace_hash', 'enlace_expira_en']);
        });

        Schema::dropIfExists('ajustes');
    }
};
