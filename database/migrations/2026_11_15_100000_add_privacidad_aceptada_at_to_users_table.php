<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * RGPD (art. 7.1): hay que poder DEMOSTRAR que el cliente aceptó la política de privacidad.
 * Se guarda la fecha y hora en que la aceptó al registrarse (o al crear la cuenta con Google).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('privacidad_aceptada_at')->nullable()->after('perfil_completado_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('privacidad_aceptada_at');
        });
    }
};
