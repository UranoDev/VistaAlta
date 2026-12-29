<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registros_de_propietarios', function (Blueprint $table): void {
            $table->string('telefono_enlace_hash', 64)->nullable();
            $table->timestamp('telefono_enlace_expira_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('registros_de_propietarios', function (Blueprint $table): void {
            $table->dropColumn(['telefono_enlace_hash', 'telefono_enlace_expira_en']);
        });
    }
};
