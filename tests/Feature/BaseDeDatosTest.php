<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Las pruebas corren en db_acm_tests (MySQL real), con el esquema del script del colegio. */
class BaseDeDatosTest extends TestCase
{
    public function test_corre_en_db_acm_tests_con_el_esquema_del_colegio(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_acm_tests', DB::connection()->getDatabaseName());

        $esquema = DB::selectOne(
            "SELECT
               (SELECT COUNT(*) FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name <> 'migraciones') AS tablas,
               (SELECT COUNT(*) FROM information_schema.table_constraints
                 WHERE table_schema = DATABASE() AND constraint_type = 'FOREIGN KEY') AS relaciones"
        );

        $this->assertSame([32, 57], [(int) $esquema->tablas, (int) $esquema->relaciones]);
    }
}
