<?php

namespace Tests\Feature\Academico;

use App\Models\PeriodoLectivo;
use App\Servicios\Academico\PeriodoActual;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PeriodoActualTest extends TestCase
{
    use DatabaseTransactions;

    public function test_devuelve_el_vigente_en_la_fecha(): void
    {
        PeriodoLectivo::factory()->anio(2091)->create();
        $vigente = PeriodoLectivo::factory()->anio(2092)->create();
        PeriodoLectivo::factory()->anio(2093)->create();

        $this->assertTrue($vigente->is(app(PeriodoActual::class)->obtener('2092-05-10')));
        $this->assertSame($vigente->id, app(PeriodoActual::class)->id('2092-11-30'));
    }

    public function test_si_no_hay_vigente_devuelve_el_mas_reciente(): void
    {
        PeriodoLectivo::factory()->anio(2091)->create();
        $reciente = PeriodoLectivo::factory()->anio(2092)->create();

        // 25 de diciembre de 2091: entre los dos años.
        $this->assertTrue($reciente->is(app(PeriodoActual::class)->obtener('2091-12-25')));
        $this->assertTrue($reciente->is(app(PeriodoActual::class)->obtener()));
    }

    public function test_sin_anios_devuelve_null(): void
    {
        // La base de pruebas empieza vacía; si otro proceso dejó años guardados, no se puede comprobar.
        if (PeriodoLectivo::exists()) {
            $this->markTestSkipped('La base de pruebas tiene años lectivos guardados.');
        }

        $this->assertNull(app(PeriodoActual::class)->obtener());
        $this->assertNull(app(PeriodoActual::class)->id());
    }
}
