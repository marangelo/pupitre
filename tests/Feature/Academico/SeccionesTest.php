<?php

namespace Tests\Feature\Academico;

use App\Enums\Rol;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SeccionesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sin_rol_administrador_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create());

        $this->get('/secciones')->assertForbidden();
        $this->post('/secciones', [])->assertForbidden();
    }

    public function test_lista_por_anio_con_matriculados_y_cupo(): void
    {
        $this->actingAs($this->admin());
        $periodo = PeriodoLectivo::factory()->anio(2091)->create();
        $otro = PeriodoLectivo::factory()->anio(2092)->create();
        $grado = Grado::factory()->create(['nombre' => 'Grado Sec Prueba']);
        $llena = Seccion::factory()->create(['periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => 'A', 'cupo_maximo' => 2]);
        $libre = Seccion::factory()->create(['periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => 'B', 'cupo_maximo' => 30]);
        Seccion::factory()->create(['periodo_id' => $otro->id, 'grado_id' => $grado->id, 'nombre' => 'Z']);
        Matricula::factory()->count(2)->create(['seccion_id' => $llena->id]);
        Matricula::factory()->retirada()->create(['seccion_id' => $libre->id]); // no ocupa cupo

        $this->get("/secciones?periodo={$periodo->id}")->assertOk()
            ->assertSee('2 de 2 lugares', false)->assertSee('0 de 30 lugares', false)->assertSee('Llena')->assertDontSee('>Z<', false);

        $this->get("/secciones/buscar?periodo={$periodo->id}&f=llenas")->assertOk()
            ->assertSee('data-llenas="1"', false)->assertSee('data-con_cupo="1"', false)->assertSee('2 de 2 lugares', false)->assertDontSee('0 de 30 lugares', false);
        $this->get("/secciones/buscar?periodo={$periodo->id}&f=con_cupo&q=Sec Prueba")->assertOk()->assertSee('0 de 30 lugares', false);
    }

    public function test_crea_edita_y_elimina(): void
    {
        $this->actingAs($this->admin());
        $periodo = PeriodoLectivo::factory()->anio(2091)->create();
        $grado = Grado::factory()->create();
        $this->get("/secciones/nueva?periodo={$periodo->id}")->assertOk();

        $this->post('/secciones', ['periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => ' a ', 'cupo_maximo' => 25])
            ->assertRedirect("/secciones?periodo={$periodo->id}");
        $seccion = Seccion::where(['periodo_id' => $periodo->id, 'grado_id' => $grado->id])->firstOrFail();
        $this->assertSame('A', $seccion->nombre);

        $this->post('/secciones', ['periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => 'A', 'cupo_maximo' => 25])
            ->assertSessionHasErrors(['nombre' => 'Ese grado ya tiene una sección con ese nombre en este año.']);

        $this->get("/secciones/{$seccion->id}/editar")->assertOk();
        $this->put("/secciones/{$seccion->id}", ['periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => 'B', 'cupo_maximo' => 20])
            ->assertSessionHasNoErrors();
        $this->assertSame('B', $seccion->fresh()->nombre);

        $this->delete("/secciones/{$seccion->id}")->assertRedirect("/secciones?periodo={$periodo->id}");
        $this->assertModelMissing($seccion);
    }

    public function test_con_matriculas_no_cambia_de_anio_ni_baja_el_cupo_ni_se_borra(): void
    {
        $this->actingAs($this->admin());
        $seccion = Seccion::factory()->create(['cupo_maximo' => 30]);
        Matricula::factory()->count(3)->create(['seccion_id' => $seccion->id]);
        $otro = PeriodoLectivo::factory()->create();

        $this->put("/secciones/{$seccion->id}", ['periodo_id' => $otro->id, 'grado_id' => $seccion->grado_id, 'nombre' => $seccion->nombre, 'cupo_maximo' => 2])
            ->assertSessionHasErrors(['periodo_id', 'cupo_maximo' => 'Ya hay 3 alumnos matriculados: el cupo no puede ser menor.']);

        $this->delete("/secciones/{$seccion->id}")->assertSessionHas('aviso');
        $this->assertModelExists($seccion);
    }

    public function test_nueva_seccion_en_modal_y_se_reabre_con_errores(): void
    {
        config(['academico.secciones_por_grado' => null]);
        $this->actingAs($this->admin());
        $periodo = PeriodoLectivo::factory()->anio(2098)->create();
        $grado = Grado::factory()->create(['nombre' => 'Grado Modal Prueba']);
        Seccion::factory()->create(['periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => 'A']);

        $this->get("/secciones?periodo={$periodo->id}")->assertOk()
            ->assertSee('data-modal-abrir="nueva-seccion"', false)->assertSee('<dialog id="nueva-seccion"', false)
            ->assertDontSee('data-abrir-al-cargar', false);

        // Segunda sección del mismo grado: permitida sin límite.
        $this->post('/secciones', ['_modal' => 'nueva-seccion', 'periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => 'B', 'cupo_maximo' => 25])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Seccion::where('periodo_id', $periodo->id)->where('grado_id', $grado->id)->count());

        // Con error vuelve a la lista con la modal abierta y lo escrito.
        $this->from("/secciones?periodo={$periodo->id}")
            ->post('/secciones', ['_modal' => 'nueva-seccion', 'periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => 'B', 'cupo_maximo' => 25])
            ->assertRedirect("/secciones?periodo={$periodo->id}")->assertSessionHasErrors('nombre');
        $this->followingRedirects()->from("/secciones?periodo={$periodo->id}")
            ->post('/secciones', ['_modal' => 'nueva-seccion', 'periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => 'B', 'cupo_maximo' => 27])
            ->assertOk()->assertSee('data-abrir-al-cargar', false)->assertSee('value="27"', false);
    }
}