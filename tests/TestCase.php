<?php

namespace Tests;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Las pruebas corren contra db_acm_tests (MySQL 8.4), con el esquema real del script.
 * Cada prueba debe usar DatabaseTransactions: lo que escribe se deshace al terminar.
 */
abstract class TestCase extends BaseTestCase
{
    private static bool $basePreparada = false;

    protected function setUp(): void
    {
        // RefreshDatabase / DatabaseMigrations / DatabaseTruncation borran el esquema del
        // script (migrate:fresh deja solo las migraciones) o los datos.
        $peligrosos = array_intersect(class_uses_recursive(static::class), [RefreshDatabase::class, DatabaseMigrations::class, DatabaseTruncation::class]);
        if ($peligrosos) {
            $this->fail(static::class.' usa '.implode(', ', array_map('class_basename', $peligrosos)).': borraría el esquema. Usa DatabaseTransactions.');
        }

        parent::setUp();
    }

    /** Antes de abrir la transacción de cada prueba: confirma la base y la pone al día. */
    protected function setUpTraits()
    {
        if (! self::$basePreparada) {
            $base = DB::connection()->getDatabaseName();
            if (! str_ends_with((string) $base, '_tests')) {
                throw new RuntimeException("Las pruebas solo corren en una base *_tests y la conexión apunta a «{$base}». Revisa DB_DATABASE en phpunit.xml.");
            }

            if (! DB::getSchemaBuilder()->hasTable('usuarios')) {
                throw new RuntimeException("{$base} no tiene el esquema del colegio. Créala con: docker exec cn_acm_mysql sh /docker-entrypoint-initdb.d/03-base-de-pruebas.sh");
            }

            // Mismas migraciones que db_acm. migrate no borra nada: solo aplica las pendientes.
            Artisan::call('migrate', ['--force' => true]);
            self::$basePreparada = true;
        }

        return parent::setUpTraits();
    }

    protected function admin(array $datos = []): Usuario
    {
        return Usuario::factory()->administrador()->create($datos);
    }
}
