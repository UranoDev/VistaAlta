<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('autorizaciones_de_sabado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('constructor_id')->constrained('users')->cascadeOnDelete();
            $table->date('fecha');
            $table->string('estado', 20)->default('pendiente')->index();
            $table->timestamp('condiciones_aceptadas_en')->useCurrent();
            $table->timestamp('resuelta_en')->nullable();
            $table->foreignId('resuelta_por')->nullable()->constrained('users')->nullOnDelete();
            // La cuenta del panel que la capturó a nombre del constructor.
            $table->foreignId('capturada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->text('nota')->nullable();
            $table->timestamps();

            $table->index('fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('autorizaciones_de_sabado');
    }
};
