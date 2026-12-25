<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

/**
 * Usar en lugar de RefreshDatabase.
 *
 * Las pruebas usan SQLite en memoria; el esquema real sale de db/db_colegio_mysql57.sql
 * (MySQL). Aquí se crean las tablas que necesitan las pruebas, con las mismas columnas.
 * Si cambia una de estas tablas en el modelo, cambiarla también aquí.
 */
trait BaseDePrueba
{
    use RefreshDatabase;

    // Va en el trait (no en TestCase): el hook vacío de RefreshDatabase le ganaría al heredado.
    protected function afterRefreshingDatabase()
    {
        if (! Schema::hasTable('usuarios')) {
            Schema::create('usuarios', function (Blueprint $t) {
                $t->increments('id');
                $t->string('nombre', 150);
                $t->string('correo', 150)->unique();
                $t->string('contrasena_hash', 255);
                $t->integer('docente_id')->nullable()->unique();
                $t->integer('encargado_id')->nullable()->unique();
                $t->boolean('activo')->default(true);
                $t->boolean('debe_cambiar_contrasena')->default(true);
                $t->timestamp('ultimo_acceso')->nullable();
                $t->timestamp('creado_en')->useCurrent();
            });
        }

        if (! Schema::hasTable('usuario_roles')) {
            Schema::create('usuario_roles', function (Blueprint $t) {
                $t->integer('usuario_id');
                $t->enum('rol', ['administrador', 'docente', 'caja', 'encargado']);
                $t->primary(['usuario_id', 'rol']);
            });
        }
    }
}
