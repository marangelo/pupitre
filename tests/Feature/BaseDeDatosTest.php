<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Las pruebas corren contra el MySQL real, con el esquema del script del colegio. */
class BaseDeDatosTest extends TestCase
{
    public function test_corre_en_mysql_con_el_esquema_del_colegio(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());

        $esquema = DB::selectOne(
            "SELECT
               (SELECT COUNT(*) FROM information_schema.tables
                 WHERE table_schema = DATABASE() AND table_name <> 'migraciones') AS tablas,
               (SELECT COUNT(*) FROM information_schema.table_constraints
                 WHERE table_schema = DATABASE() AND constraint_type = 'FOREIGN KEY') AS relaciones"
        );

        $this->assertSame([29, 49], [(int) $esquema->tablas, (int) $esquema->relaciones]);
    }
}
