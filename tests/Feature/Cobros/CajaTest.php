<?php

namespace Tests\Feature\Cobros;

use App\Enums\Moneda;
use App\Enums\Rol;
use App\Models\Pago;
use App\Models\TurnoCaja;
use App\Models\Usuario;
use App\Servicios\Cobros\Caja;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Caja: apertura con conteo, pagos en córdobas y dólares, vuelto en córdobas, salidas, cierre y revisión.
 */
class CajaTest extends TestCase
{
    use DatabaseTransactions;
    use EscenarioCobros;

    protected function setUp(): void
    {
        parent::setUp();
        $this->escenario();
        config(['cobros.recibo_prefijo' => 'PRB-']);
    }

    private function cajera(): Usuario
    {
        return Usuario::factory()->conRol(Rol::Caja)->create();
    }

    private function abrir(Usuario $u, array $conteo = ['NIO' => ['500' => 2, '100' => 5], 'USD' => ['20' => 1]], string $tc = '36.5'): TurnoCaja
    {
        $this->actingAs($u)->post('/cobros/caja/abrir', ['tipo_cambio' => $tc, 'conteo' => $conteo])->assertSessionHasNoErrors();

        return app(Caja::class)->abiertaDe($u);
    }

    private function pagar(int $cargoId, string $monto, array $extra = [])
    {
        return $this->post('/cobros/pagos', $extra + ['fecha_pago' => now()->toDateString(), 'metodo' => 'efectivo', 'monto' => $monto, 'aplicar' => [$cargoId => $monto]]);
    }

    public function test_sin_caja_abierta_no_se_cobra(): void
    {
        $c = $this->cargo($this->matricula(), 1000);
        $u = $this->cajera();

        $this->actingAs($u)->get("/cobros/pagos/nuevo?alumno={$c->matricula->alumno_id}")->assertOk()->assertSee('Abre tu caja para cobrar');
        $this->pagar($c->id, '100')->assertSessionHasErrors('caja');
        $this->assertSame(0, Pago::where('registrado_por', $u->id)->count());
    }

    public function test_abrir_cuenta_el_fondo_y_no_permite_dos_cajas(): void
    {
        $u = $this->cajera();
        $this->actingAs($u)->get('/cobros/caja')->assertOk()->assertSee('Abrir caja');

        $t = $this->abrir($u);
        $this->assertSame(['NIO' => 1500.0, 'USD' => 20.0], app(Caja::class)->totalConteo($t, 'apertura'));
        $this->assertSame('36.5000', $t->tipo_cambio);
        $this->get('/cobros/caja')->assertOk()->assertSee('Cerrar caja')->assertSee('C$1,500.00');

        $this->post('/cobros/caja/abrir', ['tipo_cambio' => '36', 'conteo' => []])->assertSessionHasErrors('usuario_id');
        $this->post('/cobros/caja/abrir', ['tipo_cambio' => '0'])->assertSessionHasErrors('tipo_cambio');
        $this->assertSame(1, TurnoCaja::where('usuario_id', $u->id)->count());
    }

    public function test_el_administrador_abre_la_caja_de_la_cajera_y_ella_no_la_de_otra(): void
    {
        $u = $this->cajera();
        $otra = $this->cajera();

        $this->actingAs($this->admin())->post('/cobros/caja/abrir', ['usuario_id' => $u->id, 'tipo_cambio' => '36.6243'])->assertSessionHasNoErrors();
        $t = app(Caja::class)->abiertaDe($u);
        $this->assertNotNull($t);
        $this->assertNotSame($u->id, $t->abierto_por);

        $this->actingAs($u)->post('/cobros/caja/abrir', ['usuario_id' => $otra->id, 'tipo_cambio' => '36'])->assertSessionHasErrors('usuario_id');
        $this->assertNull(app(Caja::class)->abiertaDe($otra));
    }

    public function test_cordobas_y_dolares_con_vuelto_en_cordobas(): void
    {
        $c = $this->cargo($this->matricula(), 5000);
        $u = $this->cajera();
        $t = $this->abrir($u);

        // Córdobas: entregó 1,500 por 1,250 → vuelto 250.
        $this->pagar($c->id, '1250', ['recibido' => '1500'])->assertSessionHasNoErrors();
        $p1 = Pago::where('registrado_por', $u->id)->latest('id')->first();
        $this->assertSame([$t->id, 'NIO', '1500.00', '250.00'], [$p1->turno_id, $p1->moneda->value, $p1->monto_recibido, $p1->vuelto]);

        // Dólares: US$30 × 36.5 = C$1,095 por C$1,000 → vuelto C$95.
        $this->pagar($c->id, '1000', ['moneda' => 'USD', 'recibido' => '30'])->assertSessionHasNoErrors();
        $p2 = Pago::where('registrado_por', $u->id)->latest('id')->first();
        $this->assertSame(['USD', '30.00', '36.5000', '95.00'], [$p2->moneda->value, $p2->monto_recibido, $p2->tipo_cambio, $p2->vuelto]);
        $this->get("/cobros/pagos/{$p2->id}")->assertOk()->assertSee('US$30.00')->assertSee('C$95.00');

        // No alcanza, dólares sin monto entregado, dólares con tarjeta.
        $this->pagar($c->id, '500', ['moneda' => 'USD', 'recibido' => '10'])->assertSessionHasErrors('recibido');
        $this->pagar($c->id, '500', ['moneda' => 'USD'])->assertSessionHasErrors('recibido');
        $this->pagar($c->id, '500', ['recibido' => '400'])->assertSessionHasErrors('recibido');
        $this->pagar($c->id, '500', ['metodo' => 'tarjeta', 'referencia' => '1', 'moneda' => 'USD', 'recibido' => '20'])->assertSessionHasErrors('moneda');

        // Transferencia: no entra al efectivo.
        $this->pagar($c->id, '700', ['metodo' => 'transferencia', 'referencia' => '123'])->assertSessionHasNoErrors();

        $r = app(Caja::class)->resumen($t);
        $this->assertSame(['NIO' => 1500.0 + 1250 - 95, 'USD' => 50.0], $r['esperado']);
        $this->assertSame([3, 2950.0], [$r['recibos'], $r['total']]);
    }

    public function test_salidas_restan_y_se_anulan(): void
    {
        $u = $this->cajera();
        $t = $this->abrir($u);

        $this->actingAs($u)->post("/cobros/caja/{$t->id}/salidas", ['moneda' => 'NIO', 'monto' => '300', 'motivo' => 'Compra de tóner'])->assertSessionHasNoErrors();
        $this->post("/cobros/caja/{$t->id}/salidas", ['moneda' => 'USD', 'monto' => '100', 'motivo' => 'Más de lo que hay'])->assertSessionHasErrors('monto', null, 'salida');
        $this->post("/cobros/caja/{$t->id}/salidas", ['moneda' => 'NIO', 'monto' => '10', 'motivo' => ''])->assertSessionHasErrors('motivo', null, 'salida');
        $this->assertSame(1200.0, app(Caja::class)->resumen($t)['esperado']['NIO']);

        $salida = $t->salidas()->sole();
        $this->actingAs($this->cajera())->post("/cobros/caja/salidas/{$salida->id}/anular")->assertSessionHasErrors('caja');
        $this->actingAs($u)->post("/cobros/caja/salidas/{$salida->id}/anular")->assertSessionHasNoErrors();
        $this->assertTrue($salida->fresh()->anulado);
        $this->assertSame(1500.0, app(Caja::class)->resumen($t)['esperado']['NIO']);
    }

    public function test_cerrar_guarda_lo_esperado_y_el_admin_revisa(): void
    {
        $c = $this->cargo($this->matricula(), 2000);
        $u = $this->cajera();
        $t = $this->abrir($u);
        $this->pagar($c->id, '1000')->assertSessionHasNoErrors();
        $pago = Pago::where('registrado_por', $u->id)->sole();

        $this->get("/cobros/caja/{$t->id}/cierre")->assertOk()->assertSee('C$2,500.00');
        // Contó C$2,450 y US$20: faltan C$50.
        $this->post("/cobros/caja/{$t->id}/cerrar", ['conteo' => ['NIO' => ['1000' => 2, '200' => 2, '50' => 1], 'USD' => ['20' => 1]], 'observaciones' => 'Faltan 50'])
            ->assertRedirect("/cobros/caja/{$t->id}");
        $t->refresh();
        $this->assertSame(['2500.00', '20.00'], [$t->esperado_cordobas, $t->esperado_dolares]);
        $this->assertSame(['NIO' => -50.0, 'USD' => 0.0], app(Caja::class)->diferencia($t));

        // Cerrada: no cobra ni registra salidas; anular un recibo después no cambia el cierre.
        $this->pagar($c->id, '10')->assertSessionHasErrors('caja');
        $this->post("/cobros/caja/{$t->id}/salidas", ['moneda' => 'NIO', 'monto' => '1', 'motivo' => 'x'])->assertSessionHasErrors('caja', null, 'salida');
        $admin = $this->admin();
        $this->actingAs($admin)->post("/cobros/pagos/{$pago->id}/anular", ['motivo' => 'Prueba']);
        $this->assertSame('2500.00', $t->fresh()->esperado_cordobas);

        // La cajera no revisa; el administrador sí, una vez.
        $this->actingAs($u)->post("/cobros/caja/{$t->id}/revisar")->assertForbidden();
        $this->actingAs($admin)->get('/cobros/caja/historial?f=por_revisar')->assertOk()->assertSee('Por revisar');
        $this->post("/cobros/caja/{$t->id}/revisar", ['nota_revision' => 'Repuesto'])->assertSessionHasNoErrors();
        $this->assertSame($admin->id, $t->fresh()->revisado_por);
        $this->post("/cobros/caja/{$t->id}/revisar")->assertSessionHasErrors('nota_revision');
        $this->get("/cobros/caja/{$t->id}")->assertOk()->assertSee('Revisada')->assertSee('Faltan C$50.00');
    }

    public function test_cada_cajera_ve_solo_su_caja(): void
    {
        $u = $this->cajera();
        $t = $this->abrir($u);
        $otra = $this->cajera();

        $this->actingAs($otra)->get("/cobros/caja/{$t->id}")->assertForbidden();
        $this->get("/cobros/caja/{$t->id}/cierre")->assertForbidden();
        $this->post("/cobros/caja/{$t->id}/cerrar", [])->assertForbidden();
        $this->get('/cobros/caja/historial')->assertOk()->assertDontSee("/cobros/caja/{$t->id}\"", false);

        $this->actingAs(Usuario::factory()->conRol(Rol::Docente)->create())->get('/cobros/caja')->assertForbidden();
        $this->actingAs($this->admin())->get("/cobros/caja/{$t->id}")->assertOk();
        $this->get('/cobros/caja')->assertOk()->assertSee('Otras cajas abiertas');
    }

    public function test_moneda_formatea(): void
    {
        $this->assertSame('US$1,234.50', Moneda::Dolares->formato(1234.5));
        $this->assertSame('0.5', Caja::clave('0.50'));
        $this->assertSame('100', Caja::clave(100));
    }
}
