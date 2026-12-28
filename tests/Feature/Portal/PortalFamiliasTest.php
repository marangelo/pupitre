<?php

namespace Tests\Feature\Portal;

use App\Enums\Rol;
use App\Models\Alumno;
use App\Models\AsistenciaCorte;
use App\Models\Calificacion;
use App\Models\Cargo;
use App\Models\Encargado;
use App\Models\Matricula;
use App\Models\Pago;
use App\Models\PagoDetalle;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Notas\ArmaAnioEscolar;
use Tests\TestCase;

/**
 * Portal de familias. Lo crítico es la regla 8: el encargado ve solo a sus hijos con
 * acceso_en_linea, filtrado en el servidor; lo ajeno responde 404. Solo datos inventados.
 */
class PortalFamiliasTest extends TestCase
{
    use ArmaAnioEscolar;
    use DatabaseTransactions;

    private Encargado $encargado;

    private Usuario $cuenta;

    private Alumno $conAcceso;

    private Alumno $sinAcceso;

    private Alumno $ajeno;

    private Matricula $mConAcceso;

    private Matricula $mSinAcceso;

    private Matricula $mAjena;

    protected function setUp(): void
    {
        parent::setUp();
        $this->armarAnio();

        $this->encargado = Encargado::factory()->conUsuario()->create();
        $this->cuenta = Usuario::where('encargado_id', $this->encargado->id)->firstOrFail();

        $this->conAcceso = Alumno::factory()->conEncargado($this->encargado, accesoEnLinea: true)->create(['nombres' => 'Valeria Prueba']);
        $this->sinAcceso = Alumno::factory()->conEncargado($this->encargado, 'padre', false, accesoEnLinea: false)->create(['nombres' => 'Tomás Oculto']);
        $this->ajeno = Alumno::factory()->conEncargado(null, accesoEnLinea: true)->create(['nombres' => 'Ernesto Ajeno']);

        $this->mConAcceso = $this->matricula(null, ['alumno_id' => $this->conAcceso->id]);
        $this->mSinAcceso = $this->matricula(null, ['alumno_id' => $this->sinAcceso->id]);
        $this->mAjena = $this->matricula(null, ['alumno_id' => $this->ajeno->id]);
    }

    public function test_el_encargado_ve_solo_a_sus_hijos_con_acceso(): void
    {
        $this->actingAs($this->cuenta)->get('/portal')->assertOk()
            ->assertSee('Valeria Prueba')
            ->assertDontSee('Tomás Oculto')
            ->assertDontSee('Ernesto Ajeno');
    }

    public function test_con_varios_hijos_hay_pestanas_y_se_elige_por_la_direccion(): void
    {
        $otro = Alumno::factory()->conEncargado($this->encargado, accesoEnLinea: true)->create(['nombres' => 'Mateo Prueba']);
        $this->matricula(null, ['alumno_id' => $otro->id]);

        $r = $this->actingAs($this->cuenta)->get('/portal?hijo='.$otro->id)->assertOk()
            ->assertSee('data-portal-hijos', false)
            ->assertSee('Mateo Prueba');
        $this->assertSame($otro->id, $r->viewData('elegido')->id);

        // Un id ajeno en la dirección no cambia nada: se queda con un hijo propio.
        $r = $this->actingAs($this->cuenta)->get('/portal?hijo='.$this->ajeno->id)->assertOk()->assertDontSee('Ernesto Ajeno');
        $this->assertContains($r->viewData('elegido')->id, [$this->conAcceso->id, $otro->id]);
    }

    public function test_boletin_de_hijo_sin_acceso_o_de_otra_familia_da_404(): void
    {
        $this->actingAs($this->cuenta);
        $this->get("/portal/boletin/{$this->mConAcceso->id}")->assertOk()->assertSee('Valeria Prueba');
        $this->get("/portal/boletin/{$this->mSinAcceso->id}")->assertNotFound();
        $this->get("/portal/boletin/{$this->mAjena->id}")->assertNotFound();
        $this->get('/portal/boletin/999999999')->assertNotFound();
    }

    public function test_el_boletin_solo_muestra_cortes_cerrados(): void
    {
        $materia = $this->materia('Matemática', 1);
        $c1 = $this->evaluacion($materia, 1);
        $c2 = $this->evaluacion($materia, 2);
        Calificacion::factory()->create(['evaluacion_id' => $c1->id, 'matricula_id' => $this->mConAcceso->id, 'puntos' => 56]);
        Calificacion::factory()->create(['evaluacion_id' => $c2->id, 'matricula_id' => $this->mConAcceso->id, 'puntos' => 28]);
        $this->cortes[1]->forceFill(['cerrado' => true])->save();

        $r = $this->actingAs($this->cuenta)->get("/portal/boletin/{$this->mConAcceso->id}")->assertOk()
            ->assertSee('Por confirmar:')
            ->assertSee('Matemática');

        $boletin = $r->viewData('boletin');
        $this->assertTrue($boletin->soloCerrados);
        $this->assertSame([1 => true], $boletin->cortes);
        $this->assertSame(56, $boletin->filas[0]->corteRedondeado(1)); // solo el acumulativo: 56 de 70
        $this->assertNull($boletin->filas[0]->corte(2));

        // La tarjeta de Mis hijos usa el último corte cerrado (56 puntos → por reforzar).
        $resumen = $this->actingAs($this->cuenta)->get('/portal')->assertOk()->viewData('resumenes')[$this->conAcceso->id];
        $this->assertSame(1, $resumen['corte']);
        $this->assertSame(56, $resumen['promedio']);
        $this->assertSame(['Matemática'], $resumen['enRiesgo']);
    }

    public function test_asistencia_del_ultimo_corte_cerrado(): void
    {
        AsistenciaCorte::factory()->create(['matricula_id' => $this->mConAcceso->id, 'corte_id' => $this->cortes[1]->id, 'porcentaje_asistencia' => 95.5, 'inasistencias' => 2]);
        AsistenciaCorte::factory()->create(['matricula_id' => $this->mConAcceso->id, 'corte_id' => $this->cortes[2]->id, 'porcentaje_asistencia' => 50, 'inasistencias' => 9]);
        $this->cortes[1]->forceFill(['cerrado' => true])->save();

        $resumen = $this->actingAs($this->cuenta)->get('/portal')->assertOk()->assertSee('2 inasistencias')->viewData('resumenes')[$this->conAcceso->id];
        $this->assertSame(['porcentaje' => 95.5, 'inasistencias' => 2], $resumen['asistencia']);
    }

    public function test_estado_de_cuenta_muestra_solo_lo_propio_y_destaca_vencidos(): void
    {
        $vencido = Cargo::factory()->create(['matricula_id' => $this->mConAcceso->id, 'descripcion' => 'Mensualidad de prueba', 'monto' => 500, 'fecha_emision' => now()->subMonths(2)->toDateString(), 'fecha_vencimiento' => now()->subMonth()->toDateString()]);
        Cargo::factory()->create(['matricula_id' => $this->mSinAcceso->id, 'descripcion' => 'Cargo del hijo oculto', 'monto' => 300]);
        Cargo::factory()->create(['matricula_id' => $this->mAjena->id, 'descripcion' => 'Cargo de otra familia', 'monto' => 700]);

        $cajero = Usuario::factory()->conRol(Rol::Caja)->create(['nombre' => 'Cajera Interna']);
        $pago = Pago::factory()->create(['numero_recibo' => 'R-PORTAL-1', 'registrado_por' => $cajero->id]);
        PagoDetalle::factory()->create(['pago_id' => $pago->id, 'cargo_id' => $vencido->id, 'monto_aplicado' => 200]);
        $anulado = Pago::factory()->anulado()->create(['numero_recibo' => 'R-PORTAL-ANULADO']);
        PagoDetalle::factory()->create(['pago_id' => $anulado->id, 'cargo_id' => $vencido->id, 'monto_aplicado' => 100]);

        $this->actingAs($this->cuenta);
        $r = $this->get('/portal/cuenta')->assertOk()
            ->assertSee('Mensualidad de prueba')
            ->assertSee('Vencido')
            ->assertSee('portal-cargo-vencido', false)
            ->assertSee('R-PORTAL-1')
            ->assertSee('caja del colegio')
            ->assertDontSee('R-PORTAL-ANULADO')
            ->assertDontSee('Cajera Interna')
            ->assertDontSee('Cargo del hijo oculto')
            ->assertDontSee('Cargo de otra familia');
        $this->assertEqualsWithDelta(300.0, $r->viewData('totales')['saldo'], 0.001);

        $this->get("/portal/cuenta/{$this->mConAcceso->id}")->assertOk()->assertSee('Mensualidad de prueba');
        $this->get("/portal/cuenta/{$this->mSinAcceso->id}")->assertNotFound();
        $this->get("/portal/cuenta/{$this->mAjena->id}")->assertNotFound();

        // La tarjeta del hijo muestra su saldo.
        $resumen = $this->get('/portal')->viewData('resumenes')[$this->conAcceso->id];
        $this->assertEqualsWithDelta(300.0, $resumen['saldo'], 0.001);
        $this->assertEqualsWithDelta(300.0, $resumen['vencido'], 0.001);
    }

    public function test_sin_ver_cobros_se_ocultan_y_dan_404(): void
    {
        config(['portal.ver_cobros' => false]);
        Cargo::factory()->create(['matricula_id' => $this->mConAcceso->id, 'monto' => 500]);

        $this->actingAs($this->cuenta);
        $this->get('/portal')->assertOk()
            ->assertDontSee('Saldo pendiente')
            ->assertDontSee('/portal/cuenta', false);
        $this->get('/portal/cuenta')->assertNotFound();
        $this->get("/portal/cuenta/{$this->mConAcceso->id}")->assertNotFound();
    }

    public function test_un_usuario_sin_rol_encargado_recibe_403(): void
    {
        $this->actingAs($this->admin())->get('/portal')->assertForbidden();
        $this->actingAs(Usuario::factory()->conRol(Rol::Docente)->create())->get("/portal/boletin/{$this->mConAcceso->id}")->assertForbidden();
        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create())->get('/portal/cuenta')->assertForbidden();
    }

    public function test_encargado_sin_expediente_ve_el_estado_vacio(): void
    {
        $sinExpediente = Usuario::factory()->conRol(Rol::Encargado)->create();

        $this->actingAs($sinExpediente)->get('/portal')->assertOk()
            ->assertSee('Aún no hay alumnos en tu cuenta')
            ->assertSee('habilita el acceso en línea');
        $this->get("/portal/boletin/{$this->mConAcceso->id}")->assertNotFound();
        $this->get("/portal/cuenta/{$this->mConAcceso->id}")->assertNotFound();
        $this->get('/portal/cuenta')->assertOk()->assertSee('Aún no hay alumnos en tu cuenta');
    }

    public function test_encargado_cuyos_hijos_no_tienen_acceso_ve_el_estado_vacio(): void
    {
        $familia = Encargado::factory()->conUsuario()->create();
        Alumno::factory()->conEncargado($familia, accesoEnLinea: false)->create();

        $this->actingAs(Usuario::where('encargado_id', $familia->id)->firstOrFail())->get('/portal')->assertOk()
            ->assertSee('Aún no hay alumnos en tu cuenta');
    }

    public function test_selector_de_anio_con_matriculas_anteriores(): void
    {
        $anterior = PeriodoLectivo::factory()->create(['nombre' => 'Anterior '.fake()->unique()->numerify('####'), 'fecha_inicio' => now()->subYear()->startOfYear()->toDateString(), 'fecha_fin' => now()->subYear()->endOfYear()->toDateString()]);
        $seccion = Seccion::factory()->create(['grado_id' => $this->grado->id, 'periodo_id' => $anterior->id]);
        $vieja = $this->matricula($seccion, ['alumno_id' => $this->conAcceso->id]);

        $this->actingAs($this->cuenta)->get("/portal/boletin/{$this->mConAcceso->id}")->assertOk()
            ->assertSee($anterior->nombre)
            ->assertSee("/portal/boletin/{$vieja->id}", false);
        $this->get("/portal/boletin/{$vieja->id}")->assertOk();
    }

    public function test_su_paso_por_la_academia_lista_todos_los_anios(): void
    {
        $anterior = PeriodoLectivo::factory()->create(['nombre' => 'Anterior '.fake()->unique()->numerify('####'), 'fecha_inicio' => now()->subYear()->startOfYear()->toDateString(), 'fecha_fin' => now()->subYear()->endOfYear()->toDateString()]);
        $vieja = $this->matricula(Seccion::factory()->create(['grado_id' => $this->grado->id, 'periodo_id' => $anterior->id]), ['alumno_id' => $this->conAcceso->id]);

        // Año actual completo: 56, 63, 70 y 49 → final 59.5 → 60 (se redondea solo al final, aprueba);
        // otra materia con 40 en cada corte → reprobada. Promedio del año: (59.5 + 40) / 2 = 49.75 → 50.
        $mate = $this->materia('Matemática', 1);
        $arte = $this->materia('Arte', 2);
        foreach ([1 => 56, 2 => 63, 3 => 70, 4 => 49] as $corte => $pts) {
            Calificacion::factory()->create(['evaluacion_id' => $this->evaluacion($mate, $corte)->id, 'matricula_id' => $this->mConAcceso->id, 'puntos' => $pts]);
            Calificacion::factory()->create(['evaluacion_id' => $this->evaluacion($arte, $corte)->id, 'matricula_id' => $this->mConAcceso->id, 'puntos' => 40]);
            Calificacion::factory()->create(['evaluacion_id' => $this->evaluacion($mate, $corte, datos: ['nombre' => 'Ajena '.$corte])->id, 'matricula_id' => $this->mAjena->id, 'puntos' => 10]);
            $this->cortes[$corte]->forceFill(['cerrado' => true])->save();
        }
        AsistenciaCorte::factory()->create(['matricula_id' => $this->mConAcceso->id, 'corte_id' => $this->cortes[1]->id, 'porcentaje_asistencia' => 90, 'inasistencias' => 4]);
        AsistenciaCorte::factory()->create(['matricula_id' => $this->mConAcceso->id, 'corte_id' => $this->cortes[2]->id, 'porcentaje_asistencia' => 100, 'inasistencias' => 0]);

        $r = $this->actingAs($this->cuenta)->get('/portal')->assertOk()
            ->assertSee('Su paso por la Academia')
            ->assertSee($anterior->nombre)
            ->assertSee("/portal/boletin/{$vieja->id}", false)
            ->assertSee("/portal/cuenta/{$vieja->id}", false)
            ->assertDontSee("/portal/boletin/{$this->mSinAcceso->id}", false);

        $historial = $r->viewData('historial');
        $this->assertArrayNotHasKey($this->sinAcceso->id, $historial);
        $this->assertArrayNotHasKey($this->ajeno->id, $historial);
        [$actual, $pasado] = $historial[$this->conAcceso->id];
        $this->assertSame($this->mConAcceso->id, $actual['matricula']->id);
        $this->assertSame($vieja->id, $pasado['matricula']->id);
        $this->assertSame([true, 50, 2, 1, 95.0, 4], [$actual['final'], $actual['promedio'], $actual['materias'], $actual['reprobadas'], $actual['asistencia'], $actual['inasistencias']]);
        $this->assertNull($pasado['promedio']);
    }
}
