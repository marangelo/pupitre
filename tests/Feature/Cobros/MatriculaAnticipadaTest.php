<?php

namespace Tests\Feature\Cobros;

use App\Enums\Rol;
use App\Models\ConceptoCobro;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\Tarifa;
use App\Models\Usuario;
use App\Servicios\Academico\AperturaAnio;
use App\Servicios\Cobros\CobrosPorAgregar;
use App\Servicios\Cobros\GeneradorCargos;
use App\Servicios\Cobros\MatriculaAnticipada;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Matrícula anticipada: se cobra en el año en curso con el precio del año siguiente y, al matricular
 * al alumno en ese año, no se le vuelve a cobrar.
 */
class MatriculaAnticipadaTest extends TestCase
{
    use DatabaseTransactions;

    private PeriodoLectivo $anio;

    private Seccion $sec1;

    private Seccion $secUltimo;

    private Matricula $m1;

    private Matricula $m2;

    private Matricula $mUltimo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->anio = PeriodoLectivo::factory()->create(['nombre' => '2090', 'fecha_inicio' => '2090-02-01', 'fecha_fin' => '2090-11-30']);
        $g1 = Grado::factory()->create(['orden' => 9_500_001]);
        $gUltimo = Grado::factory()->create(['orden' => 9_500_002]); // el último grado: egresa
        $this->sec1 = Seccion::factory()->create(['grado_id' => $g1->id, 'periodo_id' => $this->anio->id, 'nombre' => 'A']);
        $this->secUltimo = Seccion::factory()->create(['grado_id' => $gUltimo->id, 'periodo_id' => $this->anio->id, 'nombre' => 'A']);
        $this->m1 = Matricula::factory()->create(['seccion_id' => $this->sec1->id]);
        $this->m2 = Matricula::factory()->create(['seccion_id' => $this->sec1->id]);
        $this->mUltimo = Matricula::factory()->create(['seccion_id' => $this->secUltimo->id]);
    }

    private function ofrecido(Matricula $m, int $actividadId): float
    {
        $r = app(CobrosPorAgregar::class)->para([$m->id]);

        return (float) (collect($r[0]['actividades'] ?? [])->firstWhere('id', $actividadId)['total'] ?? 0);
    }

    public function test_caja_la_ofrece_a_todos_menos_al_ultimo_grado(): void
    {
        $act = app(MatriculaAnticipada::class)->guardar($this->anio, '1600.00');

        $this->assertSame('Matrícula 2091 (anticipada)', $act->nombre);
        $this->assertSame(1600.0, $this->ofrecido($this->m1, $act->id));
        $this->assertSame(0.0, $this->ofrecido($this->mUltimo, $act->id));
    }

    public function test_al_matricular_en_el_anio_siguiente_no_se_vuelve_a_cobrar(): void
    {
        $servicio = app(MatriculaAnticipada::class);
        $act = $servicio->guardar($this->anio, '1600.00');
        app(GeneradorCargos::class)->paraActividad($act, [$this->m1->id]);
        $this->assertSame(['cargos' => 1, 'pagadas' => 0], $servicio->resumen($this->anio));

        // Año siguiente con su matrícula de C$1,700.
        $sig = PeriodoLectivo::factory()->create(['nombre' => '2091', 'fecha_inicio' => '2091-02-01', 'fecha_fin' => '2091-11-30']);
        $secSig = Seccion::factory()->create(['grado_id' => $this->secUltimo->grado_id, 'periodo_id' => $sig->id, 'nombre' => 'A']);
        $matricula = ConceptoCobro::factory()->matricula()->create();
        Tarifa::factory()->create(['concepto_id' => $matricula->id, 'periodo_id' => $sig->id, 'grado_id' => $secSig->grado_id, 'monto' => 1700]);
        $n1 = Matricula::factory()->create(['seccion_id' => $secSig->id, 'alumno_id' => $this->m1->alumno_id]);
        $n2 = Matricula::factory()->create(['seccion_id' => $secSig->id, 'alumno_id' => $this->m2->alumno_id]);

        $this->assertSame([$n1->id], $servicio->cubiertas([$n1->id, $n2->id]));

        $lineas = fn (Matricula $m) => collect(app(CobrosPorAgregar::class)->para([$m->id])[0]['fijos']['lineas'] ?? [])->pluck('nombre')->all();
        $this->assertNotContains($matricula->nombre, $lineas($n1));
        $this->assertContains($matricula->nombre, $lineas($n2));

        app(GeneradorCargos::class)->paraMatricula($n1);
        app(GeneradorCargos::class)->paraMatricula($n2);
        $deMatricula = fn (Matricula $m) => DB::table('cargos')->where('matricula_id', $m->id)->where('concepto_id', $matricula->id)->count();
        $this->assertSame([0, 1], [$deMatricula($n1), $deMatricula($n2)]);
    }

    public function test_anulada_ya_no_cubre_la_matricula(): void
    {
        $servicio = app(MatriculaAnticipada::class);
        $act = $servicio->guardar($this->anio, '1600.00');
        app(GeneradorCargos::class)->paraActividad($act, [$this->m1->id]);
        DB::table('cargos')->where('actividad_id', $act->id)->update(['anulado' => 1]);

        $sig = PeriodoLectivo::factory()->create(['nombre' => '2091', 'fecha_inicio' => '2091-02-01', 'fecha_fin' => '2091-11-30']);
        $secSig = Seccion::factory()->create(['grado_id' => $this->secUltimo->grado_id, 'periodo_id' => $sig->id]);
        $n1 = Matricula::factory()->create(['seccion_id' => $secSig->id, 'alumno_id' => $this->m1->alumno_id]);

        $this->assertSame([], $servicio->cubiertas([$n1->id]));
    }

    public function test_no_se_copia_al_abrir_el_anio_y_el_asistente_cuenta_cuantos_la_tienen(): void
    {
        $act = app(MatriculaAnticipada::class)->guardar($this->anio, '1600.00');
        app(GeneradorCargos::class)->paraActividad($act, [$this->m1->id]);

        $p = app(AperturaAnio::class)->propuesta($this->anio);

        $this->assertFalse($p['actividades']->contains('id', $act->id));
        $this->assertNotContains($act->id, $p['actividadesFijas']);
        $this->assertSame(['cargos' => 1, 'pagadas' => 0], $p['anticipadas']);
    }

    public function test_pantalla_pone_el_precio_y_valida(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Administrador)->create());

        $this->get("/cobros/catalogo?periodo={$this->anio->id}")->assertOk()->assertSee('Matrícula 2091')->assertSee('Sin precio: caja aún no la ofrece');

        $this->post('/cobros/catalogo/anticipada', ['periodo_id' => $this->anio->id, 'monto_anticipada' => '0'])
            ->assertSessionHasErrorsIn('anticipada', ['monto_anticipada' => 'El precio debe ser mayor que cero.']);
        $this->post('/cobros/catalogo/anticipada', ['periodo_id' => $this->anio->id, 'monto_anticipada' => '1600'])
            ->assertRedirect()->assertSessionHas('ok');
        $this->get("/cobros/catalogo?periodo={$this->anio->id}")->assertSee('C$1,600.00 para todos', false);

        // Con el año siguiente ya abierto, la matrícula se cobra en ese año.
        PeriodoLectivo::factory()->create(['nombre' => '2091', 'fecha_inicio' => '2091-02-01', 'fecha_fin' => '2091-11-30']);
        $this->post('/cobros/catalogo/anticipada', ['periodo_id' => $this->anio->id, 'monto_anticipada' => '1800'])
            ->assertSessionHasErrorsIn('anticipada', ['monto_anticipada']);
    }

    public function test_caja_no_puede_poner_el_precio(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create());

        $this->post('/cobros/catalogo/anticipada', ['periodo_id' => $this->anio->id, 'monto_anticipada' => '1600'])->assertForbidden();
    }
}
