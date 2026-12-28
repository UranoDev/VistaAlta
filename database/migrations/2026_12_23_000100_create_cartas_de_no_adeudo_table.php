<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // La lista de nombres de la administración no cabe en 255 caracteres.
        Schema::table('ajustes', fn (Blueprint $table) => $table->text('valor')->nullable()->change());

        Schema::create('cartas_de_no_adeudo', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('folio')->unique();
            // Lo que lleva el QR: no se puede adivinar a partir del folio.
            $table->string('codigo', 40)->unique();
            $table->string('tratamiento', 10);
            $table->string('propietario');
            $table->string('direccion');
            $table->date('fecha_emision');
            $table->date('sin_adeudos_hasta');
            $table->date('vigente_hasta');
            $table->foreignId('emisor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('emisor_nombre');
            $table->foreignId('registro_de_propietario_id')->nullable()->constrained('registros_de_propietarios')->nullOnDelete();
            // Teléfono, correo, domicilio y administración como estaban al emitir.
            $table->json('datos');
            $table->string('sello', 100);
            $table->timestamp('cancelada_en')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartas_de_no_adeudo');
    }
};
