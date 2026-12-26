<?php

namespace Tests\Feature\Matricula;

use App\Models\Alumno;
use App\Models\Docente;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\SeccionGuia;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Las pantallas del módulo se dibujan sin errores (incluidos los estados vacíos). */
class PantallasTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pantallas_de_matricula(): void
    {
        $this->actingAs($this->admin());
        $vacio = PeriodoLectivo::factory()->create(['fecha_inicio' => '2035-02-01', 'fecha_fin' => '2035-11-30']);
        $this->get('/matriculas?periodo='.$vacio->id)->assertOk()->assertSee('Aún no hay secciones en '.$vacio->nombre);
        $this->get('/matriculas/continuidad?periodo='.$vacio->id)->assertOk();
        $this->get('/asignaciones?periodo='.$vacio->id)->assertOk()->assertSee('Aún no hay secciones');

        $periodo = PeriodoLectivo::factory()->create(['fecha_inicio' => '2036-02-01', 'fecha_fin' => '2036-11-30']);
        $a = Seccion::factory()->create(['periodo_id' => $periodo->id, 'nombre' => 'A']);
        Seccion::factory()->create(['periodo_id' => $periodo->id, 'nombre' => 'B']);
        $m = Matricula::factory()->for($a)->create();

        $this->get("/matriculas/{$m->id}")->assertOk()->assertSee('Cambiar de sección')->assertSee('Retirar');
        $this->get("/matriculas/nueva?alumno={$m->alumno_id}&periodo={$periodo->id}")->assertOk()->assertSee('ya está matriculado');
        $this->get('/matriculas/nueva?alumno='.Alumno::factory()->create()->id."&periodo={$periodo->id}")->assertOk()->assertSee('Matricular');
        $this->get('/matriculas/continuidad?periodo='.$periodo->id)->assertOk();

        $guia = SeccionGuia::factory()->create(['seccion_id' => $a->id, 'docente_id' => Docente::factory()->create()->id]);
        $this->get("/asignaciones/guia?seccion={$a->id}")->assertOk()->assertSee('Relevo de docente guía');
        $this->get("/asignaciones/guia/{$guia->id}/cerrar")->assertOk();
        $this->get("/asignaciones?periodo={$periodo->id}&seccion={$a->id}")->assertOk()->assertSee('aún no tiene plan');
        $this->get('/asignaciones/salida')->assertOk();
    }
}
