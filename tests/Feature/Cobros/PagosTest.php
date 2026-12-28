<?php

namespace Tests\Feature\Cobros;

use App\Enums\Rol;
use App\Models\Encargado;
use App\Models\Pago;
use App\Models\Usuario;
use App\Servicios\Cobros\Caja;
use App\Servicios\Cobros\Saldos;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PagosTest extends TestCase
{
    use DatabaseTransactions;
    use EscenarioCobros;

    protected function setUp(): void
    {
        parent::setUp();
        $this->escenario();
        config(['cobros.recibo_prefijo' => 'PRB-']);
    }

    /** Cajera con su caja abierta (sin caja abierta no se cobra). */
    private function caja(): Usuario
    {
        $u = Usuario::factory()->conRol(Rol::Caja)->create();
        app(Caja::class)->abrir($u, $u, '36.6243', []);

        return $u;
    }

    private function datosPago(array $aplicar, string $monto, array $extra = []): array
    {
        return $extra + ['fecha_pago' => now()->toDateString(), 'metodo' => 'efectivo', 'monto' => $monto, 'aplicar' => $aplicar];
    }

    public function test_un_recibo_reparte_entre_hermanos(): void
    {
        $e = Encargado::factory()->create();
        $c1 = $this->cargo($this->matricula(encargado: $e), 1000);
        $c2 = $this->cargo($this->matricula(encargado: $e), 600);
        $cajero = $this->caja();

        $this->actingAs($cajero)->get("/cobros/pagos/nuevo?encargado={$e->id}")->assertOk()
            ->assertSee($c1->descripcion ?? '')->assertSee('Repartir');

        $r = $this->post('/cobros/pagos', $this->datosPago([$c1->id => '1,000.00', $c2->id => '250'], '1250', ['encargado_id' => $e->id]));

        $pago = Pago::where('encargado_id', $e->id)->sole();
        $r->assertRedirect("/cobros/pagos/{$pago->id}");
        $this->assertSame('PRB-000001', $pago->numero_recibo);
        $this->assertSame($cajero->id, $pago->registrado_por);
        $this->assertSame(now()->toDateString(), $pago->fecha_pago->toDateString());
        $this->assertCount(2, $pago->detalles);

        $saldos = app(Saldos::class);
        $this->assertSame('0.00', $saldos->saldoDeCargo($c1->id));
        $this->assertSame('350.00', $saldos->saldoDeCargo($c2->id));

        $this->get("/cobros/pagos/{$pago->id}")->assertOk()->assertSee('PRB-000001')->assertSee('C$1,250.00');

        // Correlativo.
        $this->post('/cobros/pagos', $this->datosPago([$c2->id => '50'], '50'));
        $this->assertTrue(Pago::where('numero_recibo', 'PRB-000002')->exists());
    }

    public function test_no_aplica_mas_que_el_saldo(): void
    {
        $c = $this->cargo($this->matricula(), 300);
        $this->pago([$c->id => 100]);

        $this->actingAs($this->caja())
            ->post('/cobros/pagos', $this->datosPago([$c->id => '250'], '250'))
            ->assertSessionHasErrors("aplicar.{$c->id}");

        $this->assertSame(1, Pago::count());
    }

    public function test_lo_aplicado_debe_sumar_el_monto_del_recibo(): void
    {
        $c = $this->cargo($this->matricula(), 300);

        $this->actingAs($this->caja())
            ->post('/cobros/pagos', $this->datosPago([$c->id => '100'], '150'))
            ->assertSessionHasErrors('monto');
        $this->post('/cobros/pagos', $this->datosPago([$c->id => '0'], '0'))->assertSessionHasErrors('monto');
        $this->post('/cobros/pagos', $this->datosPago([$c->id => '100'], '100', ['metodo' => 'transferencia']))->assertSessionHasErrors('referencia');

        $this->assertSame(0, Pago::count());
    }

    public function test_no_aplica_a_cargos_anulados(): void
    {
        $c = $this->cargo($this->matricula(), 300, ['anulado' => true]);

        $this->actingAs($this->caja())
            ->post('/cobros/pagos', $this->datosPago([$c->id => '100'], '100'))
            ->assertSessionHasErrors("aplicar.{$c->id}");
    }

    public function test_anular_recibo_restaura_el_saldo(): void
    {
        $c = $this->cargo($this->matricula(), 500);
        $pago = $this->pago([$c->id => 500]);
        $admin = $this->admin();
        $this->assertSame('0.00', app(Saldos::class)->saldoDeCargo($c->id));

        $this->actingAs($admin)->post("/cobros/pagos/{$pago->id}/anular", ['motivo' => ''])->assertSessionHasErrors('motivo');
        $this->post("/cobros/pagos/{$pago->id}/anular", ['motivo' => 'Error de digitación'])->assertRedirect("/cobros/pagos/{$pago->id}");

        $pago->refresh();
        $this->assertTrue($pago->anulado);
        $this->assertSame($admin->id, $pago->anulado_por);
        $this->assertStringContainsString('Error de digitación', $pago->observaciones);
        $this->assertSame('500.00', app(Saldos::class)->saldoDeCargo($c->id));
        $this->assertDatabaseHas('pagos', ['id' => $pago->id]); // no se borra

        $this->post("/cobros/pagos/{$pago->id}/anular", ['motivo' => 'Otra vez'])->assertSessionHasErrors('motivo');
    }

    public function test_caja_no_anula_recibos_ni_edita_tarifas_ni_cargos(): void
    {
        $c = $this->cargo($this->matricula(), 500);
        $pago = $this->pago([$c->id => 100]);
        $this->actingAs($this->caja());

        $this->post("/cobros/pagos/{$pago->id}/anular", ['motivo' => 'x'])->assertForbidden();
        $this->get('/cobros/catalogo')->assertForbidden();
        $this->post('/cobros/catalogo', ['periodo_id' => $this->periodo->id])->assertForbidden();
        $this->put("/cobros/catalogo/concepto/{$this->cMensualidad->id}", [])->assertForbidden();
        $this->get('/cobros/tarifas')->assertForbidden();
        $this->post('/cobros/tarifas/copiar', [])->assertForbidden();
        $this->get('/cobros/actividades')->assertForbidden();
        $this->post("/cobros/cuentas/cargo/{$c->id}/descuento", ['descuento' => 10])->assertForbidden();
        $this->post("/cobros/cuentas/cargo/{$c->id}/anular", ['motivo' => 'x'])->assertForbidden();
        $this->assertFalse($pago->fresh()->anulado);

        // Sí puede ver cuentas y pagos.
        $this->get('/cobros/cuentas')->assertOk();
        $this->get('/cobros/pagos')->assertOk()->assertSee($pago->numero_recibo);
        $this->get("/cobros/pagos/{$pago->id}")->assertOk()->assertDontSee('Anular recibo');
    }

    public function test_otros_roles_no_entran(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Docente)->create());
        $this->get('/cobros/cuentas')->assertForbidden();
        $this->get('/cobros/pagos')->assertForbidden();
    }

    public function test_listado_de_recibos_filtra(): void
    {
        $c = $this->cargo($this->matricula(), 900);
        $vigente = $this->pago([$c->id => 100]);
        $anulado = $this->pago([$c->id => 200], anulado: true);
        $this->actingAs($this->admin());

        $this->get('/cobros/pagos/buscar?f=anulados')->assertOk()->assertSee($anulado->numero_recibo)->assertDontSee($vigente->numero_recibo);
        $this->get('/cobros/pagos/buscar?f=vigentes')->assertOk()->assertSee($vigente->numero_recibo)->assertSee('C$100.00');
        $this->get('/cobros/pagos/buscar?metodo=tarjeta')->assertOk()->assertDontSee($vigente->numero_recibo);
        $this->get('/cobros/pagos/buscar?q='.$vigente->numero_recibo)->assertOk()->assertSee($vigente->numero_recibo);
    }

    public function test_la_ventana_registrar_pago_busca_al_alumno_y_abre_su_cobro(): void
    {
        $m = $this->matricula(['apellidos' => 'Zzventana Pago']);
        $this->actingAs($this->admin());

        $this->get('/cobros/pagos')->assertOk()->assertSee('id="pago-buscar"', false);
        $this->get('/cobros/pagos/nuevo?parcial=1&q=Zzventana')->assertOk()
            ->assertSee('Zzventana Pago')
            ->assertSee('/cobros/pagos/nuevo?alumno='.$m->alumno_id, false)
            ->assertDontSee('<html', false);
    }

    public function test_caja_agrega_un_cobro_definido_y_lo_cobra(): void
    {
        $m = $this->matricula();
        $libros = \App\Models\Actividad::factory()->create(['periodo_id' => $this->periodo->id, 'nombre' => 'Libros']);
        $concepto = \App\Models\ConceptoCobro::factory()->create(['nombre' => 'Libros', 'tipo' => 'otro']);
        \App\Models\ActividadCosto::create(['actividad_id' => $libros->id, 'concepto_id' => $concepto->id, 'monto' => 800]);
        $this->actingAs($this->caja());

        // Ve lo que falta: los cobros fijos del año y Libros.
        $this->get("/cobros/pagos/nuevo?alumno={$m->alumno_id}")->assertOk()
            ->assertSee('¿Falta cobrar algo?')->assertSee('Cobros del año '.$this->periodo->nombre)->assertSee('Libros')->assertSee('C$800.00');

        $this->post('/cobros/pagos/agregar-cobro', ['matricula_id' => $m->id, 'que' => 'actividad', 'actividad_id' => $libros->id, 'alumno' => $m->alumno_id])
            ->assertRedirect("/cobros/pagos/nuevo?alumno={$m->alumno_id}")->assertSessionHas('ok');
        $cargo = \App\Models\Cargo::where('matricula_id', $m->id)->where('actividad_id', $libros->id)->sole();
        $this->assertSame(['Libros', '800.00'], [$cargo->descripcion, $cargo->monto]);

        // Ya no se ofrece otra vez, y aparece para cobrarlo.
        $this->get("/cobros/pagos/nuevo?alumno={$m->alumno_id}")->assertOk()->assertSee("aplicar[{$cargo->id}]", false);
        $this->post('/cobros/pagos/agregar-cobro', ['matricula_id' => $m->id, 'que' => 'fijos', 'alumno' => $m->alumno_id])->assertSessionHas('ok');
        $this->assertTrue(\App\Models\Cargo::where('matricula_id', $m->id)->where('concepto_id', $this->cMensualidad->id)->exists());
        $this->get("/cobros/pagos/nuevo?alumno={$m->alumno_id}")->assertDontSee('¿Falta cobrar algo?');

        $this->post('/cobros/pagos/agregar-cobro', ['matricula_id' => $m->id, 'que' => 'actividad'])->assertSessionHasErrors('actividad_id');
    }
}
