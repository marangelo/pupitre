<?php

namespace Tests\Feature\Matricula;

use App\Models\Asignacion;
use App\Models\Docente;
use App\Models\Grado;
use App\Models\Materia;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\SeccionGuia;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AsignacionesTest extends TestCase
{
    use DatabaseTransactions;

    private Seccion $seccion;

    private Materia $materia;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin());
        $periodo = PeriodoLectivo::factory()->create(['fecha_inicio' => '2031-02-01', 'fecha_fin' => '2031-11-30']);
        $grado = Grado::factory()->create();
        $this->seccion = Seccion::factory()->create(['periodo_id' => $periodo->id, 'grado_id' => $grado->id, 'nombre' => 'A']);
        $this->materia = Materia::factory()->create(['nombre' => 'Matemática de prueba']);
        $grado->materias()->attach($this->materia->id);
    }

    public function test_grilla_muestra_el_plan_con_su_docente_y_el_guia(): void
    {
        $docente = Docente::factory()->create(['nombres' => 'Rosa', 'apellidos' => 'Prueba Uno']);
        Asignacion::factory()->create(['seccion_id' => $this->seccion->id, 'materia_id' => $this->materia->id, 'docente_id' => $docente->id]);
        SeccionGuia::factory()->create(['seccion_id' => $this->seccion->id, 'docente_id' => $docente->id]);

        $this->get('/asignaciones?periodo='.$this->seccion->periodo_id)->assertOk()->assertSee('1/1')->assertSee('Completa');
        $this->get("/asignaciones?periodo={$this->seccion->periodo_id}&seccion={$this->seccion->id}")->assertOk()
            ->assertSee('Matemática de prueba')->assertSee('Rosa Prueba Uno')->assertSee('Relevo');
    }

    public function test_asigna_un_docente_a_una_materia_del_plan(): void
    {
        $docente = Docente::factory()->create();

        $this->get("/asignaciones/nueva?seccion={$this->seccion->id}&materia={$this->materia->id}")->assertOk();
        $this->post('/asignaciones', $this->datos($docente))->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, Asignacion::where('seccion_id', $this->seccion->id)->where('docente_id', $docente->id)->count());
    }

    public function test_rechaza_una_materia_fuera_del_plan(): void
    {
        $fuera = Materia::factory()->create();

        $this->post('/asignaciones', $this->datos(Docente::factory()->create(), ['materia_id' => $fuera->id]))
            ->assertSessionHasErrors(['materia_id' => 'Esa materia no está en el plan de estudio del grado. Agrégala en «Grados y plan».']);
        $this->assertSame(0, Asignacion::where('seccion_id', $this->seccion->id)->count());
    }

    public function test_rechaza_cruce_de_fechas_y_fin_antes_del_inicio(): void
    {
        Asignacion::factory()->create(['seccion_id' => $this->seccion->id, 'materia_id' => $this->materia->id, 'fecha_inicio' => '2031-02-01', 'fecha_fin' => '2031-06-30']);
        $otro = Docente::factory()->create();

        $this->post('/asignaciones', $this->datos($otro, ['fecha_inicio' => '2031-06-15']))->assertSessionHasErrors('fecha_inicio');
        $this->post('/asignaciones', $this->datos($otro, ['fecha_inicio' => '2031-01-15', 'fecha_fin' => '2031-02-01']))->assertSessionHasErrors('fecha_inicio');
        $this->post('/asignaciones', $this->datos($otro, ['fecha_inicio' => '2031-08-01', 'fecha_fin' => '2031-07-01']))->assertSessionHasErrors('fecha_fin');

        // Sin cruce: empieza después del fin.
        $this->post('/asignaciones', $this->datos($otro, ['fecha_inicio' => '2031-07-01']))->assertSessionHasNoErrors();
        $this->assertSame(2, Asignacion::where('seccion_id', $this->seccion->id)->count());
    }

    public function test_rechaza_docente_inactivo(): void
    {
        $this->post('/asignaciones', $this->datos(Docente::factory()->retirado()->create()))->assertSessionHasErrors('docente_id');
    }

    public function test_relevo_conserva_el_historial(): void
    {
        $saliente = Docente::factory()->create();
        $entrante = Docente::factory()->create();
        $actual = Asignacion::factory()->create(['seccion_id' => $this->seccion->id, 'materia_id' => $this->materia->id, 'docente_id' => $saliente->id, 'fecha_inicio' => '2031-02-01']);

        $this->get("/asignaciones/{$actual->id}/relevo")->assertOk();
        $this->post("/asignaciones/{$actual->id}/relevo", ['docente_id' => $saliente->id, 'fecha' => '2031-05-01', 'motivo' => 'Licencia'])
            ->assertSessionHasErrors('docente_id');
        $this->post("/asignaciones/{$actual->id}/relevo", ['docente_id' => $entrante->id, 'fecha' => '2031-02-01', 'motivo' => 'Licencia'])
            ->assertSessionHasErrors('fecha');

        $this->post("/asignaciones/{$actual->id}/relevo", ['docente_id' => $entrante->id, 'fecha' => '2031-05-01', 'motivo' => 'Licencia'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $filas = Asignacion::where('seccion_id', $this->seccion->id)->where('materia_id', $this->materia->id)->orderBy('fecha_inicio')->get();
        $this->assertCount(2, $filas);
        $this->assertSame($saliente->id, $filas[0]->docente_id);
        $this->assertSame('2031-04-30', $filas[0]->fecha_fin->toDateString());
        $this->assertSame('Licencia', $filas[0]->motivo_fin);
        $this->assertSame($entrante->id, $filas[1]->docente_id);
        $this->assertSame('2031-05-01', $filas[1]->fecha_inicio->toDateString());
        $this->assertNull($filas[1]->fecha_fin);

        $this->get("/asignaciones/historial/{$this->seccion->id}")->assertOk()->assertSee('Licencia')->assertSee('30/04/2031');
    }

    public function test_guia_se_asigna_y_se_releva_sin_sobrescribir(): void
    {
        $uno = Docente::factory()->create();
        $dos = Docente::factory()->create();

        $this->get("/asignaciones/guia?seccion={$this->seccion->id}")->assertOk()->assertSee('Asignar docente guía');
        $this->post('/asignaciones/guia', ['seccion_id' => $this->seccion->id, 'docente_id' => $uno->id, 'fecha_inicio' => '2031-02-01'])->assertSessionHasNoErrors();
        // Un solo guía a la vez.
        $this->post('/asignaciones/guia', ['seccion_id' => $this->seccion->id, 'docente_id' => $dos->id, 'fecha_inicio' => '2031-03-01'])->assertSessionHasErrors('fecha_inicio');

        $guia = SeccionGuia::where('seccion_id', $this->seccion->id)->firstOrFail();
        $this->post("/asignaciones/guia/{$guia->id}/relevo", ['docente_id' => $dos->id, 'fecha' => '2031-03-01', 'motivo' => 'Cambio de sección'])->assertSessionHasNoErrors();

        $filas = SeccionGuia::where('seccion_id', $this->seccion->id)->orderBy('fecha_inicio')->get();
        $this->assertCount(2, $filas);
        $this->assertSame('2031-02-28', $filas[0]->fecha_fin->toDateString());
        $this->assertSame($dos->id, $filas[1]->docente_id);
    }

    public function test_cerrar_una_asignacion(): void
    {
        $a = Asignacion::factory()->create(['seccion_id' => $this->seccion->id, 'materia_id' => $this->materia->id, 'fecha_inicio' => '2031-02-01']);

        $this->get("/asignaciones/{$a->id}/cerrar")->assertOk();
        $this->post("/asignaciones/{$a->id}/cerrar", ['fecha_fin' => '2031-01-01', 'motivo_fin' => 'Licencia'])->assertSessionHasErrors('fecha_fin');
        $this->post("/asignaciones/{$a->id}/cerrar", ['fecha_fin' => '2031-06-30', 'motivo_fin' => 'Licencia'])->assertSessionHasNoErrors();

        $this->assertSame('2031-06-30', $a->fresh()->fecha_fin->toDateString());
    }

    public function test_cerrar_todas_las_asignaciones_de_un_docente(): void
    {
        $docente = Docente::factory()->create();
        $otraMateria = Materia::factory()->create();
        Grado::findOrFail($this->seccion->grado_id)->materias()->attach($otraMateria->id);
        $a1 = Asignacion::factory()->create(['seccion_id' => $this->seccion->id, 'materia_id' => $this->materia->id, 'docente_id' => $docente->id, 'fecha_inicio' => '2031-02-01']);
        $a2 = Asignacion::factory()->create(['seccion_id' => $this->seccion->id, 'materia_id' => $otraMateria->id, 'docente_id' => $docente->id, 'fecha_inicio' => '2031-02-01']);
        $g = SeccionGuia::factory()->create(['seccion_id' => $this->seccion->id, 'docente_id' => $docente->id, 'fecha_inicio' => '2031-02-01']);

        $this->get('/asignaciones/salida?docente='.$docente->id)->assertOk()->assertSee('Guía de');
        $this->post('/asignaciones/salida', ['docente_id' => $docente->id, 'fecha_fin' => '2031-01-15', 'motivo_fin' => 'Retiro'])
            ->assertSessionHasErrors('fecha_fin');

        $this->post('/asignaciones/salida', ['docente_id' => $docente->id, 'fecha_fin' => '2031-08-31', 'motivo_fin' => 'Retiro voluntario'])
            ->assertRedirect()->assertSessionHas('ok', 'Se cerraron 2 asignaciones y 1 guía.');

        foreach ([$a1, $a2, $g] as $r) {
            $r->refresh();
            $this->assertSame('2031-08-31', $r->fecha_fin->toDateString());
            $this->assertSame('Retiro voluntario', $r->motivo_fin);
        }
    }

    /** @return array<string, mixed> */
    private function datos(Docente $docente, array $cambios = []): array
    {
        return [
            'seccion_id' => $this->seccion->id,
            'materia_id' => $this->materia->id,
            'docente_id' => $docente->id,
            'fecha_inicio' => '2031-02-01',
            ...$cambios,
        ];
    }

    public function test_asigna_un_profesor_a_varias_o_a_una_materia(): void
    {
        $grado = $this->seccion->grado;
        $otra = Materia::factory()->create(['nombre' => 'Lengua de prueba']);
        $tercera = Materia::factory()->create(['nombre' => 'Ciencias de prueba']);
        $grado->materias()->attach([$otra->id, $tercera->id]);
        $ana = Docente::factory()->create();
        $luis = Docente::factory()->create();

        $this->get("/asignaciones?periodo={$this->seccion->periodo_id}&seccion={$this->seccion->id}")->assertOk()
            ->assertSee('<dialog id="asig-elegir"', false)->assertSee('<dialog id="asig-cerrar"', false)->assertSee('name="materias[]" value="'.$otra->id.'"', false)
            ->assertSee('Asignar profesor');

        // Varias marcadas, un profesor.
        $this->post('/asignaciones/lote', ['seccion_id' => $this->seccion->id, 'fecha_inicio' => '2031-02-01',
            'materias' => [$this->materia->id, $otra->id], 'docente_id' => $ana->id])
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('ok', 'Se asignaron 2 materias.');

        // Una sola (botón de la fila): "solo" manda aunque haya marcadas.
        $this->post('/asignaciones/lote', ['seccion_id' => $this->seccion->id, 'fecha_inicio' => '2031-02-01',
            'materias' => [$otra->id], 'solo' => $tercera->id, 'docente_id' => $luis->id])
            ->assertSessionHasNoErrors()->assertSessionHas('ok', 'Se asignó 1 materia.');
        $this->assertSame($luis->id, Asignacion::where('materia_id', $tercera->id)->value('docente_id'));
        $this->assertSame(3, Asignacion::where('seccion_id', $this->seccion->id)->count());

        // Todas o ninguna: una ya asignada frena a las demás.
        $nueva = Materia::factory()->create();
        $grado->materias()->attach($nueva->id);
        $this->post('/asignaciones/lote', ['seccion_id' => $this->seccion->id, 'fecha_inicio' => '2031-03-01',
            'materias' => [$nueva->id, $otra->id], 'docente_id' => $ana->id])->assertSessionHasErrors('docentes');
        $this->assertFalse(Asignacion::where('materia_id', $nueva->id)->exists());

        // Nada marcado / materia fuera del plan.
        $this->post('/asignaciones/lote', ['seccion_id' => $this->seccion->id, 'fecha_inicio' => '2031-02-01', 'docente_id' => $ana->id])
            ->assertSessionHasErrors(['docentes' => 'Marca al menos una materia y elige el profesor.']);
        $fuera = Materia::factory()->create();
        $this->post('/asignaciones/lote', ['seccion_id' => $this->seccion->id, 'fecha_inicio' => '2031-02-01', 'materias' => [$fuera->id], 'docente_id' => $ana->id])
            ->assertSessionHasErrors('docentes');
    }

    public function test_la_fecha_va_dentro_del_anio_y_el_resumen_cuenta_las_que_empiezan_despues(): void
    {
        $ana = Docente::factory()->create();
        $base = ['seccion_id' => $this->seccion->id, 'materias' => [$this->materia->id], 'docente_id' => $ana->id];

        // El año de prueba va del 01/02/2031 al 30/11/2031.
        $this->post('/asignaciones/lote', $base + ['fecha_inicio' => '2031-12-25'])
            ->assertSessionHasErrors(['fecha_inicio' => 'La fecha debe estar dentro del año lectivo '.$this->seccion->periodo->nombre.' (del 01/02/2031 al 30/11/2031).']);
        $this->post('/asignaciones/guia', ['seccion_id' => $this->seccion->id, 'docente_id' => $ana->id, 'fecha_inicio' => '2030-12-31'])
            ->assertSessionHasErrors('fecha_inicio');

        // Empieza más adelante en el año: ya cuenta como materia con docente.
        $this->post('/asignaciones/lote', $base + ['fecha_inicio' => '2031-11-01'])->assertSessionHasNoErrors();
        $this->get('/asignaciones?periodo='.$this->seccion->periodo_id)->assertOk()->assertSee('1/1')->assertSee('Completa');
    }
}