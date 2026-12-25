<?php

namespace Tests;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Las pruebas corren contra la base del .env (db_acm, MySQL 8.4), con el esquema real.
 * Cada prueba debe usar DatabaseTransactions: todo lo que escribe se deshace al terminar.
 */
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // RefreshDatabase / DatabaseMigrations / DatabaseTruncation borran tablas o datos de db_acm.
        $peligrosos = array_intersect(class_uses_recursive(static::class), [RefreshDatabase::class, DatabaseMigrations::class, DatabaseTruncation::class]);
        if ($peligrosos) {
            $this->fail(static::class.' usa '.implode(', ', array_map('class_basename', $peligrosos)).': borraría db_acm. Usa DatabaseTransactions.');
        }

        parent::setUp();
    }

    protected function admin(array $datos = []): Usuario
    {
        return Usuario::factory()->administrador()->create($datos);
    }
}
