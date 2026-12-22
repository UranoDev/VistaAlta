<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lo que declara y verifica quien se registra en `/constructores`. Las
        // cuentas del panel dejan todo esto vacío.
        Schema::table('users', function (Blueprint $table) {
            $table->string('apellido')->nullable();
            $table->string('constructora')->nullable();
            $table->string('telefono', 10)->nullable()->index();
            $table->timestamp('declaro_constructor_en')->nullable();
            $table->timestamp('aceptado_en')->nullable();
            $table->string('aviso_version')->nullable();

            $table->string('correo_codigo_hash')->nullable();
            $table->string('correo_enlace_hash', 64)->nullable();
            $table->timestamp('correo_expira_en')->nullable();
            $table->unsignedTinyInteger('correo_intentos')->default(0);
            $table->timestamp('correo_enviado_en')->nullable();
            $table->timestamp('correo_verificado_en')->nullable();
            $table->string('correo_verificado_por', 20)->nullable();

            $table->string('telefono_codigo_hash')->nullable();
            $table->timestamp('telefono_expira_en')->nullable();
            $table->unsignedTinyInteger('telefono_intentos')->default(0);
            $table->timestamp('telefono_enviado_en')->nullable();
            $table->timestamp('telefono_verificado_en')->nullable();

            // El código que llega por correo para iniciar sesión.
            $table->string('acceso_codigo_hash')->nullable();
            $table->timestamp('acceso_expira_en')->nullable();
            $table->unsignedTinyInteger('acceso_intentos')->default(0);
            $table->timestamp('acceso_enviado_en')->nullable();

            // Cuándo se le avisó a la Administración de este registro.
            $table->timestamp('avisado_en')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['telefono']);
            $table->dropColumn([
                'apellido', 'constructora', 'telefono', 'declaro_constructor_en', 'aceptado_en', 'aviso_version',
                'correo_codigo_hash', 'correo_enlace_hash', 'correo_expira_en', 'correo_intentos', 'correo_enviado_en',
                'correo_verificado_en', 'correo_verificado_por', 'telefono_codigo_hash', 'telefono_expira_en',
                'telefono_intentos', 'telefono_enviado_en', 'telefono_verificado_en', 'acceso_codigo_hash',
                'acceso_expira_en', 'acceso_intentos', 'acceso_enviado_en', 'avisado_en',
            ]);
        });
    }
};
