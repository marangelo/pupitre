<?php

namespace Tests\Feature\Notas;

use App\Enums\Rol;
use App\Models\AsistenciaCorte;
use App\Models\Calificacion;
use App\Models\Seccion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AsistenciaCortesBoletinesTest extends TestCase
{
    use ArmaAnioEscolar;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->armarAnio();
    }

    /* ---------- Asistencia ---------- */

    public function test_el_guia_registra_la_asistencia(): void
    {
        $guia = $this->docente();
        $this->hacerGuia($guia);
        $a = $this->matricula();
        $b = $this->matricula();
        $corte = $this->cortes[1];

        $this->actingAs($guia)->get('/asistencia')->assertOk()->assertSee('Por confirmar')->assertSee('% asistencia');

        $this->put("/asistencia/secciones/{$this->seccion->id}/cortes/{$corte->id}", ['filas' => [
            $a->id => ['asistencia' => '95,5', 'puntualidad' => '90', 'inasistencias' => '2'],
            $b->id => ['asistencia' => '', 'puntualidad' => '', 'inasistencias' => ''],
        ]])->assertRedirect()->assertSessionHas('ok');

        $r = AsistenciaCorte::where('matricula_id', $a->id)->where('corte_id', $corte->id)->firstOrFail();
        $this->assertSame(['95.50', '90.00', 2, $guia->id], [$r->porcentaje_asistencia, $r->porcentaje_puntualidad, $r->inasistencias, (int) $r->registrado_por]);
        $this->assertFalse(AsistenciaCorte::where('matricula_id', $b->id)->exists());

        // Se corrige sin duplicar (un registro por alumno y corte).
        $this->put("/asistencia/secciones/{$this->seccion->id}/cortes/{$corte->id}", ['filas' => [$a->id => ['asistencia' => 100, 'puntualidad' => 100, 'inasistencias' => 0]]]);
        $this->assertSame(1, AsistenciaCorte::where('matricula_id', $a->id)->count());
        $this->assertSame('100.00', AsistenciaCorte::where('matricula_id', $a->id)->value('porcentaje_asistencia'));
    }

    public function test_asistencia_valida_rangos_y_alumnos(): void
    {
        $guia = $this->docente();
        $this->hacerGuia($guia);
        $a = $this->matricula();
        $ajeno = $this->matricula(Seccion::factory()->create(['grado_id' => $this->grado->id, 'periodo_id' => $this->periodo->id, 'nombre' => 'B']));
        $url = "/asistencia/secciones/{$this->seccion->id}/cortes/{$this->cortes[1]->id}";
        $this->actingAs($guia);

        $this->put($url, ['filas' => [$a->id => ['asistencia' => 101, 'puntualidad' => -1, 'inasistencias' => 1.5]]])
            ->assertSessionHasErrors(["filas.{$a->id}.asistencia", "filas.{$a->id}.puntualidad", "filas.{$a->id}.inasistencias"]);
        $this->put($url, ['filas' => [$a->id => ['asistencia' => 90, 'puntualidad' => '', 'inasistencias' => '']]])
            ->assertSessionHasErrors("filas.{$a->id}.puntualidad");
        $this->put($url, ['filas' => [$ajeno->id => ['asistencia' => 90, 'puntualidad' => 90, 'inasistencias' => 0]]])
            ->assertSessionHasErrors('filas');
        $this->assertSame(0, AsistenciaCorte::whereIn('matricula_id', [$a->id, $ajeno->id])->count());
    }

    public function test_asistencia_solo_la_ingresa_el_guia(): void
    {
        $mate = $this->materia('Matemática', 1);
        $docente = $this->docente($mate); // da clases en la sección, pero no es guía
        $a = $this->matricula();
        $url = "/asistencia/secciones/{$this->seccion->id}/cortes/{$this->cortes[1]->id}";
        $filas = ['filas' => [$a->id => ['asistencia' => 90, 'puntualidad' => 90, 'inasistencias' => 0]]];

        $this->actingAs($docente)->get('/asistencia')->assertOk()->assertSee('No eres docente guía');
        $this->put($url, $filas)->assertForbidden();
        $this->actingAs($this->admin())->put($url, $filas)->assertForbidden();
        $this->assertFalse(AsistenciaCorte::where('matricula_id', $a->id)->exists());

        // Con el corte cerrado, ni el guía.
        $guia = $this->docente();
        $this->hacerGuia($guia);
        $this->cortes[1]->forceFill(['cerrado' => true])->save();
        $this->actingAs($guia)->put($url, $filas)->assertSessionHasErrors('filas');
        $this->assertFalse(AsistenciaCorte::where('matricula_id', $a->id)->exists());
    }

    /* ---------- Cierre de cortes ---------- */

    public function test_cierre_y_reapertura_solo_admin(): void
    {
        $corte = $this->cortes[2];
        $docente = $this->docente($this->materia('Matemática', 1));

        $this->actingAs($docente)->patch("/cortes/{$corte->id}/estado", ['cerrado' => 1])->assertForbidden();
        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create())->patch("/cortes/{$corte->id}/estado", ['cerrado' => 1])->assertForbidden();
        $this->assertFalse($corte->fresh()->cerrado);

        $this->actingAs($this->admin());
        $this->patch("/cortes/{$corte->id}/estado", ['cerrado' => 1])->assertRedirect()->assertSessionHas('ok');
        $this->assertTrue($corte->fresh()->cerrado);
        $this->patch("/cortes/{$corte->id}/estado", ['cerrado' => 0])->assertRedirect();
        $this->assertFalse($corte->fresh()->cerrado);
    }

    public function test_pantalla_de_cortes_con_avance(): void
    {
        $mate = $this->materia('Matemática', 1);
        $this->materia('Inglés', 2);
        $a = $this->matricula();
        $b = $this->matricula();
        $e = $this->evaluacion($mate, 1);
        Calificacion::factory()->create(['evaluacion_id' => $e->id, 'matricula_id' => $a->id, 'puntos' => 50]);

        $this->actingAs($this->admin());
        $this->get("/cortes?periodo={$this->periodo->id}")->assertOk()
            ->assertSee('Corte 1')->assertSee('Corte 4')
            ->assertSeeInOrder(['Clases completas', '0 / 2', 'Con evaluaciones', '1']);

        Calificacion::factory()->create(['evaluacion_id' => $e->id, 'matricula_id' => $b->id, 'puntos' => 70]);
        $this->get("/cortes?periodo={$this->periodo->id}")->assertSeeInOrder(['Clases completas', '1 / 2']);
    }

    /* ---------- Boletines ---------- */

    public function test_boletines_solo_admin_y_muestran_el_formato(): void
    {
        $mate = $this->materia('Matemática', 1);
        $a = $this->matricula();
        foreach ([1 => 63, 2 => 56, 3 => 49, 4 => 42.7] as $n => $nota) {
            Calificacion::factory()->create(['evaluacion_id' => $this->evaluacion($mate, $n, null, ['nombre' => "T{$n}"])->id, 'matricula_id' => $a->id, 'puntos' => $nota]);
        }
        AsistenciaCorte::factory()->create(['matricula_id' => $a->id, 'corte_id' => $this->cortes[1]->id, 'porcentaje_asistencia' => 97, 'porcentaje_puntualidad' => 93, 'inasistencias' => 1]);

        $this->actingAs($this->docente($mate))->get("/boletines/matriculas/{$a->id}")->assertForbidden();

        $this->actingAs($this->admin());
        $this->get("/boletines?periodo={$this->periodo->id}")->assertOk()->assertSee($a->alumno->apellidos);
        $this->get("/boletines/buscar?periodo={$this->periodo->id}&seccion={$this->seccion->id}&q=".urlencode($a->alumno->codigo))->assertOk()->assertSee('Ver boletín');

        // Solo acumulativo (de 70): 63, 56, 49, 42.7 → Sem I 59.5→60, Sem II 45.85→46, Final 52.675→53, AI.
        $this->get("/boletines/matriculas/{$a->id}")->assertOk()
            ->assertSeeInOrder(['Matemática', '63', '56', '60', '49', '43', '46', '53', 'AI'])
            ->assertSee('Nota mínima para aprobar')
            ->assertSeeInOrder(['% asistencia', '97']);

        $this->get("/boletines/secciones/{$this->seccion->id}")->assertOk()->assertSee('Imprimir todos')->assertSee($a->alumno->nombres);
    }
}
