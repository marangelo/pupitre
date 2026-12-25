<?php

namespace Tests\Feature\Academico;

use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\Grado;
use App\Models\Materia;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GradosTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sin_rol_administrador_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create());
        $grado = Grado::factory()->create();

        $this->get('/grados')->assertForbidden();
        $this->put("/grados/{$grado->id}/plan", [])->assertForbidden();
    }

    public function test_crea_lista_edita_y_elimina(): void
    {
        $this->actingAs($this->admin());
        $this->get('/grados/nuevo')->assertOk();

        $this->post('/grados', ['nombre' => ' Grado Prueba Uno ', 'orden' => 9001])->assertSessionHasNoErrors();
        $grado = Grado::where('nombre', 'Grado Prueba Uno')->firstOrFail();

        $this->get('/grados')->assertOk()->assertSee('Grado Prueba Uno');
        $this->get('/grados/buscar?q=Prueba Uno&f=sin_plan')->assertOk()->assertSee('Grado Prueba Uno');
        $this->get('/grados/buscar?f=con_plan&q=Prueba Uno')->assertOk()->assertDontSee('Grado Prueba Uno');
        $this->get("/grados/{$grado->id}/editar")->assertOk()->assertSee('Plan de estudio');

        $this->put("/grados/{$grado->id}", ['nombre' => 'Grado Prueba Dos', 'orden' => 9002])->assertRedirect('/grados');
        $this->assertSame(9002, $grado->fresh()->orden);

        $this->delete("/grados/{$grado->id}")->assertRedirect('/grados');
        $this->assertModelMissing($grado);
    }

    public function test_nombre_y_orden_unicos(): void
    {
        $this->actingAs($this->admin());
        Grado::factory()->create(['nombre' => 'Grado Repetido', 'orden' => 9100]);

        $this->post('/grados', ['nombre' => 'Grado Repetido', 'orden' => 9100])
            ->assertSessionHasErrors(['nombre' => 'Ya existe un grado con ese nombre.', 'orden' => 'Otro grado ya usa ese número de orden.']);
    }

    public function test_plan_de_estudio_con_casillas(): void
    {
        $this->actingAs($this->admin());
        $grado = Grado::factory()->create();
        [$a, $b, $c] = Materia::factory()->count(3)->create();

        $this->put("/grados/{$grado->id}/plan", ['materias' => [$a->id, $b->id]])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $grado->materias()->pluck('materias.id')->all());
        $this->get("/grados/{$grado->id}/editar")->assertOk()->assertSee($c->codigo)->assertSee("Guardar plan");

        $this->put("/grados/{$grado->id}/plan", ['materias' => [$c->id]])->assertSessionHasNoErrors();
        $this->assertSame([$c->id], $grado->materias()->pluck('materias.id')->all());

        $this->put("/grados/{$grado->id}/plan", [])->assertSessionHasNoErrors();
        $this->assertSame(0, $grado->materias()->count());

        $this->put("/grados/{$grado->id}/plan", ['materias' => [999999999]])->assertSessionHasErrors('materias.0');
    }

    public function test_no_quita_del_plan_una_materia_con_docente_asignado(): void
    {
        $this->actingAs($this->admin());
        $grado = Grado::factory()->create();
        $materia = Materia::factory()->create(['nombre' => 'Materia Con Docente']);
        $grado->materias()->attach($materia->id);
        $seccion = Seccion::factory()->create(['grado_id' => $grado->id, 'periodo_id' => PeriodoLectivo::factory()->create(['fecha_inicio' => now()->subMonth()->toDateString(), 'fecha_fin' => now()->addMonth()->toDateString()])->id]);
        Asignacion::factory()->create(['seccion_id' => $seccion->id, 'materia_id' => $materia->id]);

        $this->put("/grados/{$grado->id}/plan", ['materias' => []])
            ->assertSessionHasErrors(['materias' => 'No se puede quitar Materia Con Docente: tiene docentes asignados en una sección de este grado.']);
        $this->assertSame(1, $grado->materias()->count());
    }

    public function test_no_elimina_un_grado_con_secciones(): void
    {
        $this->actingAs($this->admin());
        $seccion = Seccion::factory()->create();

        $this->delete("/grados/{$seccion->grado_id}")->assertSessionHas('aviso');
        $this->assertModelExists($seccion->grado);
    }
}
