<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modelo v15: usuarios.debe_cambiar_contrasena y usuarios.ultimo_acceso.
 *
 * Una base instalada con el script v15 ya los tiene: entonces no hace nada.
 * Solo los agrega a una base creada con el script v14.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('usuarios')) {
            return;
        }

        Schema::table('usuarios', function (Blueprint $table) {
            if (! Schema::hasColumn('usuarios', 'debe_cambiar_contrasena')) {
                $table->boolean('debe_cambiar_contrasena')->default(true)->after('activo')
                    ->comment('La clave la puso el administrador: se cambia al iniciar sesión');
            }
            if (! Schema::hasColumn('usuarios', 'ultimo_acceso')) {
                $table->timestamp('ultimo_acceso')->nullable()->after('debe_cambiar_contrasena')
                    ->comment('Último inicio de sesión. Vacío = nunca ha entrado');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('usuarios')) {
            Schema::table('usuarios', fn (Blueprint $table) => $table->dropColumn(['debe_cambiar_contrasena', 'ultimo_acceso']));
        }
    }
};
