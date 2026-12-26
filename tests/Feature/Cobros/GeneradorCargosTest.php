<?php

namespace Tests\Feature\Cobros;

use App\Enums\Sexo;
use App\Models\Actividad;
use App\Models\ActividadCosto;
use App\Models\Cargo;
use App\Models\ConceptoCobro;
use App\Models\Grado;
use App\Models\Seccion;
use App\Models\Tarifa;
use App\Servicios\Cobros\GeneradorCargos;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GeneradorCargosTest extends TestCase
{
    use DatabaseTransactions;
    use EscenarioCobros;

    private Carbon $hoy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->escenario();
        $this->hoy = Carbon::parse('2031-01-20');
        config(['cobros.meses' => null]); // estas pruebas cuentan solo los meses del año lectivo (feb–nov)
    }

    public function test_genera_matricula_papeleria_y_una_mensualidad_por_mes(): void
    {
        $m = $this->matricula();

        $r = app(GeneradorCargos::class)->paraMatricula($m, $this->hoy);

        $this->assertSame(12, $r->creados); // 1 + 1 + 10 meses (feb–nov)
        $mensualidades = Cargo::where('matricula_id', $m->id)->where('concepto_id', $this->cMensualidad->id)->orderBy('mes')->get();
        $this->assertCount(10, $mensualidades);
        $this->assertSame('2031-02-01', $mensualidades->first()->mes->toDateString());
        $this->assertSame('2031-11-01', $mensualidades->last()->mes->toDateString());
        $this->assertSame('2031-02-10', $mensualidades->first()->fecha_vencimiento->toDateString()); // vence el 10 (cobros.dia_vencimiento_mensualidad)
        $this->assertSame('2031-01-20', $mensualidades->first()->fecha_emision->toDateString());

        $matricula = Cargo::where('matricula_id', $m->id)->where('concepto_id', $this->cMatricula->id)->sole();
        $this->assertSame('500.00', $matricula->monto);
        $this->assertSame('2031-02-01', $matricula->fecha_vencimiento->toDateString());
    }

    public function test_es_idempotente_y_no_recrea_lo_anulado(): void
    {
        $m = $this->matricula();
        $g = app(GeneradorCargos::class);
        $g->paraMatricula($m, $this->hoy);

        // Una mensualidad anulada (p. ej. por retiro) no reaparece.
        Cargo::where('matricula_id', $m->id)->where('mes', '2031-11-01')->update(['anulado' => true]);

        $r = $g->paraMatricula($m, $this->hoy);
        $this->assertSame(0, $r->creados);
        $this->assertSame(12, $r->existentes);
        $this->assertSame(12, Cargo::where('matricula_id', $m->id)->count());
    }

    public function test_matricula_y_papeleria_una_sola_vez_por_matricula(): void
    {
        $m = $this->matricula();
        // Otro concepto de tipo matrícula con tarifa: no se cobra una segunda matrícula.
        $otra = ConceptoCobro::factory()->matricula()->create();
        Tarifa::factory()->create(['concepto_id' => $otra->id, 'periodo_id' => $this->periodo->id, 'grado_id' => $this->grado->id, 'monto' => 50]);

        app(GeneradorCargos::class)->paraMatricula($m, $this->hoy);

        $tipos = Cargo::query()->join('conceptos_cobro as co', 'co.id', '=', 'cargos.concepto_id')
            ->where('cargos.matricula_id', $m->id)->whereIn('co.tipo', ['matricula', 'papeleria'])->pluck('co.tipo');
        $this->assertSame(['matricula' => 1, 'papeleria' => 1], $tipos->countBy()->sortKeys()->all());
    }

    public function test_cambiar_la_tarifa_no_altera_los_cargos_existentes(): void
    {
        $m = $this->matricula();
        app(GeneradorCargos::class)->paraMatricula($m, $this->hoy);

        $this->actingAs($this->admin())->post('/cobros/tarifas', [
            'periodo_id' => $this->periodo->id,
            'montos' => [$this->grado->id => [$this->cMatricula->id => '900', $this->cPapeleria->id => '300', $this->cMensualidad->id => '1,500.00']],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('1500.00', Tarifa::where('concepto_id', $this->cMensualidad->id)->value('monto'));
        $this->assertSame(['1000.00'], Cargo::where('matricula_id', $m->id)->where('concepto_id', $this->cMensualidad->id)->pluck('monto')->unique()->values()->all());
        $this->assertSame('500.00', Cargo::where('matricula_id', $m->id)->where('concepto_id', $this->cMatricula->id)->value('monto'));
    }

    public function test_avisa_si_falta_una_tarifa_y_no_genera_a_retiradas(): void
    {
        Tarifa::where('concepto_id', $this->cPapeleria->id)->delete();
        $r = app(GeneradorCargos::class)->paraMatricula($this->matricula(), $this->hoy);
        $this->assertSame(11, $r->creados);
        $this->assertStringContainsString('Falta la tarifa de Papelería', implode(' ', $r->avisos));

        $m = $this->matricula();
        $m->update(['estado' => 'retirada', 'fecha_retiro' => '2031-03-01', 'motivo_retiro' => 'X']);
        $this->assertSame(0, app(GeneradorCargos::class)->paraMatricula($m, $this->hoy)->creados);
    }

    public function test_por_seccion_genera_a_todas_las_matriculas(): void
    {
        $this->matricula();
        $this->matricula();

        $r = app(GeneradorCargos::class)->paraSeccion($this->seccion, $this->hoy);
        $this->assertSame(24, $r->creados);
    }

    public function test_precio_de_actividad_mas_especifico_por_seccion_grado_y_sexo(): void
    {
        $otraSeccion = Seccion::factory()->create(['grado_id' => $this->grado->id, 'periodo_id' => $this->periodo->id]);
        $otroGrado = Grado::factory()->create();
        $seccionOtroGrado = Seccion::factory()->create(['grado_id' => $otroGrado->id, 'periodo_id' => $this->periodo->id]);
        $act = Actividad::factory()->create(['periodo_id' => $this->periodo->id, 'fecha' => '2031-09-14']);
        $concepto = ConceptoCobro::factory()->actividad()->create();
        $precio = fn (array $a, float $monto) => ActividadCosto::factory()->create(['actividad_id' => $act->id, 'concepto_id' => $concepto->id, 'monto' => $monto] + $a);

        $precio([], 100);                                                       // general
        $precio(['sexo' => Sexo::Femenino], 110);                               // general, niñas
        $precio(['grado_id' => $this->grado->id], 200);                         // grado
        $precio(['grado_id' => $this->grado->id, 'sexo' => Sexo::Masculino], 210); // grado, niños
        $precio(['seccion_id' => $this->seccion->id], 300);                     // sección
        $precio(['seccion_id' => $this->seccion->id, 'sexo' => Sexo::Femenino], 310); // sección, niñas

        $nina = $this->matricula(['sexo' => Sexo::Femenino]);
        $nino = $this->matricula(['sexo' => Sexo::Masculino]);
        $ninaOtraSec = $this->matricula(['sexo' => Sexo::Femenino], $otraSeccion);
        $ninoOtraSec = $this->matricula(['sexo' => Sexo::Masculino], $otraSeccion);
        $ninaOtroGrado = $this->matricula(['sexo' => Sexo::Femenino], $seccionOtroGrado);
        $ninoOtroGrado = $this->matricula(['sexo' => Sexo::Masculino], $seccionOtroGrado);
        $ids = [$nina->id, $nino->id, $ninaOtraSec->id, $ninoOtraSec->id, $ninaOtroGrado->id, $ninoOtroGrado->id];

        $g = app(GeneradorCargos::class);
        $r = $g->paraActividad($act, $ids, $this->hoy);
        $this->assertSame(6, $r->creados);

        $montos = Cargo::where('actividad_id', $act->id)->pluck('monto', 'matricula_id');
        $this->assertSame('310.00', $montos[$nina->id]);        // sección + sexo
        $this->assertSame('300.00', $montos[$nino->id]);        // sección (sin sexo) antes que grado + sexo
        $this->assertSame('200.00', $montos[$ninaOtraSec->id]); // grado
        $this->assertSame('210.00', $montos[$ninoOtraSec->id]); // grado + sexo
        $this->assertSame('110.00', $montos[$ninaOtroGrado->id]); // general + sexo
        $this->assertSame('100.00', $montos[$ninoOtroGrado->id]); // general
        $this->assertSame('2031-09-14', Cargo::where('actividad_id', $act->id)->value('fecha_vencimiento')->toDateString());

        // Idempotente: no cobra dos veces la misma actividad.
        $this->assertSame(0, $g->paraActividad($act, $ids, $this->hoy)->creados);
    }

    public function test_actividad_omite_matriculas_de_otro_anio(): void
    {
        $act = Actividad::factory()->create(['periodo_id' => $this->periodo->id]);
        ActividadCosto::factory()->create(['actividad_id' => $act->id, 'monto' => 80]);
        $otroAnio = Seccion::factory()->create(['grado_id' => $this->grado->id]);
        $ajena = $this->matricula([], $otroAnio);

        $r = app(GeneradorCargos::class)->paraActividad($act, [$this->matricula()->id, $ajena->id], $this->hoy);
        $this->assertSame(1, $r->creados);
        $this->assertNotEmpty($r->avisos);
    }

    public function test_con_los_doce_meses_se_cobra_de_enero_a_diciembre_aunque_las_clases_acaben_antes(): void
    {
        config(['cobros.meses' => range(1, 12)]);

        $meses = GeneradorCargos::mesesDelPeriodo(Carbon::parse('2026-01-28'), Carbon::parse('2026-11-25'));

        $this->assertCount(12, $meses);
        $this->assertSame('2026-01-01', $meses[0]->toDateString());
        $this->assertSame('2026-12-01', $meses[11]->toDateString());
    }
}
