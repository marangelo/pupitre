<?php

namespace Tests\Feature\Notas;

use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\Calificacion;
use App\Models\Evaluacion;
use App\Models\Seccion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PlanillaTest extends TestCase
{
    use ArmaAnioEscolar;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->armarAnio();
    }

    public function test_mis_clases_muestra_solo_asignaciones_vigentes(): void
    {
        $mate = $this->materia('Matemática', 1);
        $ingles = $this->materia('Inglés', 2);
        $docente = $this->docente($mate);
        // Asignación ya terminada (relevo): no aparece.
        Asignacion::factory()->finalizada(now()->subDay()->toDateString())->create([
            'seccion_id' => $this->seccion->id, 'materia_id' => $ingles->id, 'docente_id' => $docente->docente_id,
            'fecha_inicio' => now()->subMonths(3)->toDateString(),
        ]);

        $this->actingAs($docente)->get('/notas')->assertOk()->assertSee('Matemática')->assertDontSee('Inglés');
    }

    public function test_solo_docentes_entran(): void
    {
        $this->actingAs($this->admin())->get('/notas')->assertForbidden();
        $this->actingAs(Usuario::factory()->conRol(Rol::Docente)->create())->get('/notas')->assertOk()->assertSee('no está vinculada');
    }

    public function test_planilla_y_calificar_con_nota_del_corte(): void
    {
        $mate = $this->materia('Matemática', 1);
        $docente = $this->docente($mate);
        $asignacion = Asignacion::where('docente_id', $docente->docente_id)->firstOrFail();
        $m = $this->matricula();
        $acum = $this->evaluacion($mate, 1, $this->acumulativo, ['nombre' => 'Acumulativo']);
        $ex = $this->evaluacion($mate, 1, $this->examen, ['nombre' => 'Examen', 'puntaje_maximo' => 20]);

        $this->actingAs($docente)->get("/notas/clases/{$asignacion->id}?corte={$this->cortes[1]->id}")
            ->assertOk()->assertSee('Acumulativo')->assertSee('Examen')->assertSee('inputmode="decimal"', false);

        $this->postJson("/notas/evaluaciones/{$acum->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => '63'])
            ->assertOk()->assertJson(['ok' => true, 'nota_corte' => 63]);
        $r = $this->postJson("/notas/evaluaciones/{$ex->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => '15,5'])
            ->assertOk();
        // Se suman los puntos: 63 + 15.5 = 78.5 → 79
        $this->assertSame(79, $r->json('nota_corte'));

        $c = Calificacion::where('evaluacion_id', $ex->id)->where('matricula_id', $m->id)->firstOrFail();
        $this->assertSame($docente->id, (int) $c->registrado_por);
        $this->assertNotNull($c->registrado_en);
        $this->assertNull($c->modificado_por);

        // Cambiarla registra quién y cuándo.
        $this->postJson("/notas/evaluaciones/{$ex->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => 18])->assertOk();
        $c->refresh();
        $this->assertSame('18.00', $c->puntos);
        $this->assertSame($docente->id, (int) $c->modificado_por);
        $this->assertNotNull($c->modificado_en);

        // Vacía = sin calificar.
        $this->postJson("/notas/evaluaciones/{$ex->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => ''])
            ->assertOk()->assertJson(['puntos' => null, 'nota_corte' => 63]);
        $this->assertFalse(Calificacion::whereKey($c->id)->exists());
    }

    public function test_docente_sin_asignacion_vigente_recibe_403(): void
    {
        $mate = $this->materia('Matemática', 1);
        $e = $this->evaluacion($mate, 1);
        $m = $this->matricula();

        // Docente sin ninguna asignación.
        $otro = $this->docente();
        $this->actingAs($otro)->postJson("/notas/evaluaciones/{$e->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => 50])->assertForbidden();

        // Asignación terminada (relevo): ya no puede.
        Asignacion::factory()->finalizada(now()->subDay()->toDateString())->create([
            'seccion_id' => $this->seccion->id, 'materia_id' => $mate->id, 'docente_id' => $otro->docente_id,
            'fecha_inicio' => now()->subMonths(3)->toDateString(),
        ]);
        $asig = Asignacion::where('docente_id', $otro->docente_id)->firstOrFail();
        $this->postJson("/notas/evaluaciones/{$e->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => 50])->assertForbidden();
        $this->get("/notas/clases/{$asig->id}")->assertForbidden();
        $this->post("/notas/clases/{$asig->id}/evaluaciones", ['nombre' => 'X'])->assertForbidden();
        $this->assertSame(0, Calificacion::where('evaluacion_id', $e->id)->count());
    }

    public function test_guia_no_puede_calificar_otra_materia(): void
    {
        $mate = $this->materia('Matemática', 1);
        $ingles = $this->materia('Inglés', 2);
        $guia = $this->docente($mate);
        $this->hacerGuia($guia);
        $eIngles = $this->evaluacion($ingles, 1);
        $m = $this->matricula();

        $this->actingAs($guia)->postJson("/notas/evaluaciones/{$eIngles->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => 80])->assertForbidden();
        $this->get("/notas/evaluaciones/{$eIngles->id}/editar")->assertForbidden();
        $this->delete("/notas/evaluaciones/{$eIngles->id}")->assertForbidden();
        $this->assertTrue(Evaluacion::whereKey($eIngles->id)->exists());
    }

    public function test_corte_cerrado_bloquea_cambios(): void
    {
        $mate = $this->materia('Matemática', 1);
        $docente = $this->docente($mate);
        $asignacion = Asignacion::where('docente_id', $docente->docente_id)->firstOrFail();
        $e = $this->evaluacion($mate, 1);
        $m = $this->matricula();
        Calificacion::factory()->create(['evaluacion_id' => $e->id, 'matricula_id' => $m->id, 'puntos' => 40]);
        $this->cortes[1]->forceFill(['cerrado' => true])->save();

        $this->actingAs($docente);
        $this->postJson("/notas/evaluaciones/{$e->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => 90])
            ->assertUnprocessable()->assertJsonValidationErrors('puntos');
        $this->assertSame('40.00', Calificacion::where('evaluacion_id', $e->id)->value('puntos'));

        $this->post("/notas/clases/{$asignacion->id}/evaluaciones", ['nombre' => 'Nueva', 'corte_id' => $this->cortes[1]->id, 'componente_id' => $this->acumulativo->id, 'puntaje_maximo' => 10])
            ->assertSessionHasErrors('corte_id');
        $this->put("/notas/evaluaciones/{$e->id}", ['nombre' => 'Cambio', 'corte_id' => $this->cortes[2]->id, 'componente_id' => $this->acumulativo->id, 'puntaje_maximo' => 100])
            ->assertSessionHasErrors('corte_id');
        $this->delete("/notas/evaluaciones/{$e->id}")->assertSessionHas('aviso');
        $this->assertTrue(Evaluacion::whereKey($e->id)->exists());

        $this->get("/notas/clases/{$asignacion->id}?corte={$this->cortes[1]->id}")->assertOk()->assertSee('solo de lectura')->assertSee('disabled', false);
    }

    public function test_puntos_mayores_que_el_maximo_o_negativos_se_rechazan(): void
    {
        $mate = $this->materia('Matemática', 1);
        $docente = $this->docente($mate);
        $e = $this->evaluacion($mate, 1, null, ['puntaje_maximo' => 10]);
        $m = $this->matricula();

        $this->actingAs($docente);
        $this->postJson("/notas/evaluaciones/{$e->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => 10.5])
            ->assertUnprocessable()->assertJsonValidationErrors(['puntos' => 'Máximo 10 puntos.']);
        $this->postJson("/notas/evaluaciones/{$e->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => -1])
            ->assertUnprocessable()->assertJsonValidationErrors('puntos');
        $this->postJson("/notas/evaluaciones/{$e->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => 'diez'])
            ->assertUnprocessable()->assertJsonValidationErrors('puntos');
        $this->postJson("/notas/evaluaciones/{$e->id}/calificaciones", ['matricula_id' => $m->id, 'puntos' => 10])->assertOk();
    }

    public function test_alumno_de_otra_seccion_o_retirado_se_rechaza(): void
    {
        $mate = $this->materia('Matemática', 1);
        $docente = $this->docente($mate);
        $e = $this->evaluacion($mate, 1);
        $otraSeccion = Seccion::factory()->create(['grado_id' => $this->grado->id, 'periodo_id' => $this->periodo->id, 'nombre' => 'B']);
        $ajeno = $this->matricula($otraSeccion);
        $retirado = $this->matricula(null, ['estado' => 'retirada', 'fecha_retiro' => now()->toDateString(), 'motivo_retiro' => 'Traslado']);

        $this->actingAs($docente);
        $this->postJson("/notas/evaluaciones/{$e->id}/calificaciones", ['matricula_id' => $ajeno->id, 'puntos' => 50])
            ->assertUnprocessable()->assertJsonValidationErrors('matricula_id');
        $this->postJson("/notas/evaluaciones/{$e->id}/calificaciones", ['matricula_id' => $retirado->id, 'puntos' => 50])
            ->assertUnprocessable()->assertJsonValidationErrors('matricula_id');
        $this->assertSame(0, Calificacion::where('evaluacion_id', $e->id)->count());
    }

    public function test_crud_de_evaluaciones(): void
    {
        $mate = $this->materia('Matemática', 1);
        $docente = $this->docente($mate);
        $asignacion = Asignacion::where('docente_id', $docente->docente_id)->firstOrFail();
        $this->actingAs($docente);

        $this->get("/notas/clases/{$asignacion->id}/evaluaciones/nueva?corte={$this->cortes[2]->id}&plantilla=acumulativo")
            ->assertOk()->assertSee('Acumulativo con el total');

        $datos = ['nombre' => ' Tarea 1 ', 'corte_id' => $this->cortes[2]->id, 'componente_id' => $this->acumulativo->id, 'puntaje_maximo' => '10,5', 'fecha' => now()->toDateString()];
        $this->post("/notas/clases/{$asignacion->id}/evaluaciones", $datos)->assertRedirect()->assertSessionHas('ok');
        $e = Evaluacion::where('seccion_id', $this->seccion->id)->where('nombre', 'Tarea 1')->firstOrFail();
        $this->assertSame('10.50', $e->puntaje_maximo);
        $this->assertSame($docente->id, (int) $e->creado_por);

        // Nombre repetido en el mismo corte, puntaje 0, componente o corte de otro año.
        $this->post("/notas/clases/{$asignacion->id}/evaluaciones", $datos)->assertSessionHasErrors('nombre');
        $otroAnio = $this->evaluacionDeOtroAnio();
        $this->post("/notas/clases/{$asignacion->id}/evaluaciones", ['nombre' => 'X', 'corte_id' => $otroAnio->corte_id, 'componente_id' => $otroAnio->componente_id, 'puntaje_maximo' => 0])
            ->assertSessionHasErrors(['corte_id', 'componente_id', 'puntaje_maximo']);

        // No se baja el máximo por debajo de una nota ya puesta.
        $m = $this->matricula();
        Calificacion::factory()->create(['evaluacion_id' => $e->id, 'matricula_id' => $m->id, 'puntos' => 9]);
        $this->put("/notas/evaluaciones/{$e->id}", ['nombre' => 'Tarea 1', 'corte_id' => $this->cortes[2]->id, 'componente_id' => $this->acumulativo->id, 'puntaje_maximo' => 8])
            ->assertSessionHasErrors('puntaje_maximo');
        $this->put("/notas/evaluaciones/{$e->id}", ['nombre' => 'Tarea uno', 'corte_id' => $this->cortes[2]->id, 'componente_id' => $this->examen->id, 'puntaje_maximo' => 20])
            ->assertRedirect()->assertSessionHas('ok');
        $this->assertSame('Tarea uno', $e->fresh()->nombre);

        // Borrar se lleva sus notas.
        $this->delete("/notas/evaluaciones/{$e->id}")->assertRedirect()->assertSessionHas('ok');
        $this->assertFalse(Evaluacion::whereKey($e->id)->exists());
        $this->assertSame(0, Calificacion::where('evaluacion_id', $e->id)->count());
    }

    public function test_pantallas_con_estados_vacios(): void
    {
        $mate = $this->materia('Matemática', 1);
        $docente = $this->docente($mate);
        $this->hacerGuia($docente);
        $asignacion = Asignacion::where('docente_id', $docente->docente_id)->firstOrFail();
        $this->actingAs($docente);

        $this->get('/notas')->assertOk()->assertSee('Guía')->assertSee('C1');
        $this->get("/notas/clases/{$asignacion->id}?corte={$this->cortes[3]->id}")->assertOk()->assertSee('Aún no hay evaluaciones en el corte 3');
        $e = $this->evaluacion($mate, 3);
        $this->get("/notas/clases/{$asignacion->id}?corte={$this->cortes[3]->id}")->assertOk()->assertSee('No hay alumnos activos');
        $this->get("/notas/evaluaciones/{$e->id}/editar")->assertOk()->assertSee('Borrar evaluación');
        $this->get('/asistencia')->assertOk()->assertSee('No hay alumnos activos');
    }

    private function evaluacionDeOtroAnio(): Evaluacion
    {
        return Evaluacion::factory()->create();
    }

    public function test_lo_que_valen_las_evaluaciones_no_pasa_de_70_y_30(): void
    {
        $mate = $this->materia('Matemática', 1);
        $docente = $this->docente($mate);
        $asignacion = Asignacion::where('docente_id', $docente->docente_id)->firstOrFail();
        $this->actingAs($docente);
        $base = ['corte_id' => $this->cortes[1]->id, 'componente_id' => $this->acumulativo->id];

        $this->post("/notas/clases/{$asignacion->id}/evaluaciones", $base + ['nombre' => 'Tarea 1', 'puntaje_maximo' => 50])->assertSessionHas('ok');
        $this->post("/notas/clases/{$asignacion->id}/evaluaciones", $base + ['nombre' => 'Tarea 2', 'puntaje_maximo' => 25])
            ->assertSessionHasErrors(['puntaje_maximo' => 'Acumulativo vale 70 pts y ya tiene 50: esta evaluación puede valer como máximo 20.']);
        $this->post("/notas/clases/{$asignacion->id}/evaluaciones", $base + ['nombre' => 'Tarea 2', 'puntaje_maximo' => 20])->assertSessionHas('ok');

        // Editar no se cuenta a sí misma.
        $t1 = Evaluacion::where('nombre', 'Tarea 1')->where('seccion_id', $this->seccion->id)->firstOrFail();
        $this->put("/notas/evaluaciones/{$t1->id}", $base + ['nombre' => 'Tarea 1', 'puntaje_maximo' => 50])->assertSessionHas('ok');

        // Examen: hasta 30.
        $this->post("/notas/clases/{$asignacion->id}/evaluaciones", ['nombre' => 'Examen', 'corte_id' => $this->cortes[1]->id, 'componente_id' => $this->examen->id, 'puntaje_maximo' => 40])
            ->assertSessionHasErrors('puntaje_maximo');
    }
}
