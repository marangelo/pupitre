<?php

namespace Tests\Feature\Cobros;

use App\Models\Encargado;
use App\Servicios\Cobros\Saldos;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SaldosTest extends TestCase
{
    use DatabaseTransactions;
    use EscenarioCobros;

    protected function setUp(): void
    {
        parent::setUp();
        $this->escenario();
    }

    public function test_saldo_descuenta_pagos_vigentes_y_no_los_anulados(): void
    {
        $m = $this->matricula();
        $c = $this->cargo($m, 1000, ['descuento' => 100]);
        $this->pago([$c->id => 300]);
        $this->pago([$c->id => 200]);
        $this->pago([$c->id => 400], anulado: true);

        $saldos = app(Saldos::class);
        $this->assertSame('400.00', $saldos->saldoDeCargo($c->id)); // 1000 − 100 − 300 − 200

        $fila = $saldos->cargosDeMatricula($m->id)->firstWhere('id', $c->id);
        $this->assertEquals(500, (float) $fila->pagado);
        $this->assertSame('pendiente', $fila->estado);
        $this->assertSame([$c->id => 40000], $saldos->saldosEnCentavos([$c->id]));
    }

    public function test_vencido_solo_con_saldo_y_fecha_pasada(): void
    {
        $m = $this->matricula();
        $hoy = Carbon::parse('2031-05-10');
        $vencido = $this->cargo($m, 100, ['fecha_vencimiento' => '2031-04-30']);
        $pagado = $this->cargo($m, 100, ['fecha_vencimiento' => '2031-04-30']);
        $futuro = $this->cargo($m, 100, ['fecha_vencimiento' => '2031-05-31']);
        $anulado = $this->cargo($m, 100, ['fecha_vencimiento' => '2031-04-30', 'anulado' => true]);
        $this->pago([$pagado->id => 100]);

        $filas = app(Saldos::class)->cargosDeMatricula($m->id, true, $hoy)->keyBy('id');

        $this->assertSame('vencido', $filas[$vencido->id]->estado);
        $this->assertSame(1, (int) $filas[$vencido->id]->vencido);
        $this->assertSame('pagado', $filas[$pagado->id]->estado);
        $this->assertSame('pendiente', $filas[$futuro->id]->estado);
        $this->assertSame('anulado', $filas[$anulado->id]->estado);

        $t = app(Saldos::class)->totalesPorMatricula([$m->id], $hoy)[$m->id];
        $this->assertEquals(200, (float) $t->saldo); // sin el anulado
        $this->assertEquals(100, (float) $t->vencido);
        $this->assertSame(3, (int) $t->cargos);
    }

    public function test_cargos_con_saldo_de_hermanos_y_morosidad(): void
    {
        $hoy = Carbon::parse('2031-06-01');
        $e = Encargado::factory()->create();
        $m1 = $this->matricula(encargado: $e);
        $m2 = $this->matricula(encargado: $e);
        $this->cargo($m1, 100, ['fecha_vencimiento' => '2031-03-31']);
        $c2 = $this->cargo($m2, 250, ['fecha_vencimiento' => '2031-03-31']);
        $this->pago([$c2->id => 250]);

        $saldos = app(Saldos::class);
        $ids = $saldos->matriculasDeEncargado($e->id, $this->periodo->id);
        $this->assertEqualsCanonicalizing([$m1->id, $m2->id], $ids);
        $this->assertCount(1, $saldos->cargosConSaldo($ids, $hoy));

        $moro = $saldos->morosidad($this->periodo->id, null, $hoy)->get();
        $this->assertCount(1, $moro);
        $this->assertSame($m1->id, (int) $moro[0]->matricula_id);
        $this->assertEquals(100, (float) $moro[0]->vencido);

        $porSeccion = $saldos->morosidadPorSeccion($this->periodo->id, $hoy);
        $this->assertSame(1, (int) $porSeccion[0]->alumnos_morosos);
        $this->assertEquals(100, (float) $saldos->totalGeneral($ids, $hoy)['saldo']);
    }
}
