<?php

namespace Tests\Feature\Academico;

use App\Enums\Rol;
use App\Models\Grado;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Una sola sección por grado y año (config academico.secciones_por_grado = 1). */
class SeccionUnicaTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['academico.abrir_seccion_por_grado' => true, 'academico.secciones_por_grado' => 1, 'academico.nombre_seccion' => 'A', 'academico.cupo_sugerido' => 30]);
        $this->actingAs(Usuario::factory()->conRol(Rol::Administrador)->create());
    }

    public function test_al_crear_el_anio_cada_grado_recibe_su_seccion(): void
    {
        Grado::factory()->count(3)->create(); // la base de pruebas puede no tener grados
        $grados = Grado::count();

        $this->post('/anios', ['nombre' => '2093', 'fecha_inicio' => '2093-02-01', 'fecha_fin' => '2093-11-30', 'nota_minima' => 60])
            ->assertSessionHasNoErrors()->assertSessionHas('ok');

        $periodo = PeriodoLectivo::where('nombre', '2093')->firstOrFail();
        $secciones = Seccion::where('periodo_id', $periodo->id)->get();
        $this->assertCount($grados, $secciones);
        $this->assertSame(['A'], $secciones->pluck('nombre')->unique()->values()->all());
        $this->assertSame($grados, $secciones->pluck('grado_id')->unique()->count());
        $this->assertTrue($secciones->every(fn ($s) => $s->cupo_maximo === 30));
    }

    public function test_no_deja_abrir_una_segunda_seccion_en_el_mismo_grado(): void
    {
        $periodo = PeriodoLectivo::factory()->anio(2094)->create();
        $grado = Grado::factory()->create();
        Seccion::factory()->create(['periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => 'A']);

        $this->post('/secciones', ['periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => 'B', 'cupo_maximo' => 25])
            ->assertSessionHasErrors(['grado_id' => 'Cada grado tiene una sola sección: este grado ya tiene la sección A en ese año.']);
        $this->assertSame(1, Seccion::where('periodo_id', $periodo->id)->where('grado_id', $grado->id)->count());

        // En otro año sí puede tener la suya.
        $otro = PeriodoLectivo::factory()->anio(2095)->create();
        $this->post('/secciones', ['periodo_id' => $otro->id, 'grado_id' => $grado->id, 'nombre' => 'A', 'cupo_maximo' => 25])
            ->assertSessionHasNoErrors();
    }

    public function test_editar_la_unica_seccion_sigue_permitido(): void
    {
        $periodo = PeriodoLectivo::factory()->anio(2096)->create();
        $seccion = Seccion::factory()->create(['periodo_id' => $periodo->id, 'nombre' => 'A', 'cupo_maximo' => 30]);

        $this->put("/secciones/{$seccion->id}", ['periodo_id' => $periodo->id, 'grado_id' => $seccion->grado_id, 'nombre' => 'A', 'cupo_maximo' => 35])
            ->assertSessionHasNoErrors();
        $this->assertSame(35, $seccion->fresh()->cupo_maximo);
    }

    public function test_abre_las_secciones_de_los_grados_que_faltan(): void
    {
        $periodo = PeriodoLectivo::factory()->anio(2097)->create();
        $nuevo = Grado::factory()->create(['nombre' => 'Grado Sin Seccion']);

        $this->get("/secciones?periodo={$periodo->id}")->assertOk()->assertSee('Grado Sin Seccion')->assertSee('Nueva sección');
        $this->post("/secciones/abrir-faltantes?periodo={$periodo->id}")->assertRedirect()->assertSessionHas('ok');

        $this->assertTrue(Seccion::where('periodo_id', $periodo->id)->where('grado_id', $nuevo->id)->where('nombre', 'A')->exists());
        $this->assertSame(Grado::count(), Seccion::where('periodo_id', $periodo->id)->count());
        // Ya completo: ni aviso ni "Nueva sección".
        $this->get("/secciones?periodo={$periodo->id}")->assertOk()->assertDontSee('no tienen sección')->assertDontSee('Nueva sección');
        $this->post("/secciones/abrir-faltantes?periodo={$periodo->id}")->assertSessionHas('aviso');
    }
}
