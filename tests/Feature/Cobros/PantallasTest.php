<?php

namespace Tests\Feature\Cobros;

use App\Enums\Rol;
use App\Models\Actividad;
use App\Models\ActividadCosto;
use App\Models\Cargo;
use App\Models\ConceptoCobro;
use App\Models\Encargado;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\Tarifa;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PantallasTest extends TestCase
{
    use DatabaseTransactions;
    use EscenarioCobros;

    protected function setUp(): void
    {
        parent::setUp();
        $this->escenario();
        $this->travelTo('2031-03-15 10:00:00');
    }

    public function test_cobros_del_anio_en_una_sola_pantalla(): void
    {
        $this->actingAs($this->admin());

        $this->get('/cobros/tarifas')->assertRedirect('/cobros/catalogo');
        $this->get('/cobros/actividades')->assertRedirect('/cobros/catalogo');
        $this->get("/cobros/catalogo?periodo={$this->periodo->id}")->assertOk()
            ->assertSee('Cobros del año')
            ->assertSee('Para todos los alumnos')
            ->assertSee($this->cMensualidad->nombre)
            ->assertSee('no cambia los cargos ya generados');

        $base = ['periodo_id' => $this->periodo->id, '_cobro' => 'nuevo'];

        // Fijo nuevo con el mismo precio para todos: una tarifa por grado.
        $this->post('/cobros/catalogo', $base + ['tipo' => 'papeleria', 'nombre' => 'Papelería extra', 'modo' => 'todos', 'monto' => '1,250.50'])
            ->assertRedirect("/cobros/catalogo?periodo={$this->periodo->id}")->assertSessionHas('ok');
        $extra = ConceptoCobro::where('nombre', 'Papelería extra')->sole();
        $this->assertSame(['1250.50'], Tarifa::where('concepto_id', $extra->id)->pluck('monto')->unique()->values()->all());

        // Validación: tipo, nombre repetido, precio.
        $this->post('/cobros/catalogo', $base + ['tipo' => 'nada', 'nombre' => '', 'modo' => 'todos'])
            ->assertSessionHasErrors(['tipo' => 'Elige qué se cobra.', 'nombre' => 'Escribe el nombre del cobro.']);
        $this->post('/cobros/catalogo', $base + ['tipo' => 'mensualidad', 'nombre' => $this->cMensualidad->nombre, 'modo' => 'todos', 'monto' => '5'])
            ->assertSessionHasErrors(['nombre' => 'Ya hay un cobro con ese nombre.']);
        $this->post('/cobros/catalogo', $base + ['tipo' => 'papeleria', 'nombre' => 'Otra', 'modo' => 'todos', 'monto' => '-5'])->assertSessionHasErrors('monto');
        $this->post('/cobros/catalogo', $base + ['tipo' => 'papeleria', 'nombre' => 'Otra', 'modo' => 'grado', 'montos' => [$this->grado->id => '']])
            ->assertSessionHasErrors(['montos' => 'Escribe el precio de al menos un grado.']);

        // Editar un fijo: precio por grado; vacío quita la tarifa de ese grado. El tipo no cambia.
        $this->put("/cobros/catalogo/concepto/{$this->cMensualidad->id}", ['periodo_id' => $this->periodo->id, 'tipo' => 'otro', 'nombre' => 'Mensualidad', 'modo' => 'grado', 'montos' => [$this->grado->id => '1100']])
            ->assertSessionHasNoErrors();
        $this->assertSame('1100.00', Tarifa::where('concepto_id', $this->cMensualidad->id)->where('periodo_id', $this->periodo->id)->where('grado_id', $this->grado->id)->value('monto'));
        $this->assertSame('mensualidad', $this->cMensualidad->fresh()->tipo->value);

        // Otro cobro (libros): actividad + concepto del mismo nombre + precio general.
        $this->post('/cobros/catalogo', $base + ['tipo' => 'otro', 'nombre' => 'Libros', 'modo' => 'todos', 'monto' => '800', 'obligatoria' => '1'])->assertSessionHasNoErrors();
        $libros = Actividad::where('nombre', 'Libros')->where('periodo_id', $this->periodo->id)->sole();
        $this->assertFalse($libros->obligatoria); // "obligatoria" es solo de actividades
        $costo = $libros->costos()->sole();
        $this->assertSame(['otro', null, null, '800.00'], [$costo->concepto->tipo->value, $costo->grado_id, $costo->seccion_id, $costo->monto]);
        $this->post('/cobros/catalogo', $base + ['tipo' => 'actividad', 'nombre' => 'Libros', 'modo' => 'todos', 'monto' => '1'])->assertSessionHasErrors('nombre');
        $this->post('/cobros/catalogo', $base + ['tipo' => 'actividad', 'nombre' => $this->cMatricula->nombre, 'modo' => 'todos', 'monto' => '1'])->assertSessionHasErrors('nombre');

        // Editar: pasa a precio por grado y reemplaza el precio general.
        $this->put("/cobros/catalogo/actividad/{$libros->id}", ['periodo_id' => $this->periodo->id, 'nombre' => 'Libros', 'modo' => 'grado', 'montos' => [$this->grado->id => '950']])->assertSessionHasNoErrors();
        $this->assertSame([[$this->grado->id, '950.00']], $libros->costos()->get()->map(fn ($c) => [$c->grado_id, $c->monto])->all());

        // Con precio por sección (más opciones) la ventana no toca los precios.
        ActividadCosto::create(['actividad_id' => $libros->id, 'concepto_id' => $costo->concepto_id, 'seccion_id' => $this->seccion->id, 'monto' => 10]);
        $this->put("/cobros/catalogo/actividad/{$libros->id}", ['periodo_id' => $this->periodo->id, 'nombre' => 'Libros de texto', 'modo' => 'todos', 'monto' => ''])->assertSessionHasNoErrors();
        $this->assertSame(2, $libros->costos()->count());
        $this->assertSame('Libros de texto', $libros->fresh()->nombre);

        $this->get("/cobros/catalogo?periodo={$this->periodo->id}")->assertOk()->assertSee('Libros de texto')->assertSee('Papelería extra');

        // Concepto en uso: no se borra, se desactiva (y se ve en Desactivados).
        $this->delete("/cobros/conceptos/{$this->cMatricula->id}")->assertSessionHas('aviso');
        $this->patch("/cobros/conceptos/{$this->cMatricula->id}/estado", ['activo' => 0]);
        $this->assertFalse($this->cMatricula->fresh()->activo);
        $this->get("/cobros/catalogo?periodo={$this->periodo->id}")->assertSee('Desactivados (1)');
    }
    public function test_copiar_tarifas_al_anio_siguiente(): void
    {
        $this->actingAs($this->admin());
        $siguiente = PeriodoLectivo::factory()->create(['fecha_inicio' => '2032-02-01', 'fecha_fin' => '2032-11-30']);
        Tarifa::factory()->create(['concepto_id' => $this->cMatricula->id, 'periodo_id' => $siguiente->id, 'grado_id' => $this->grado->id, 'monto' => 777]);

        $this->post('/cobros/tarifas/copiar', ['origen_id' => $this->periodo->id, 'destino_id' => $siguiente->id])
            ->assertRedirect("/cobros/catalogo?periodo={$siguiente->id}")->assertSessionHas('ok');

        $this->assertSame(3, Tarifa::where('periodo_id', $siguiente->id)->count());
        $this->assertSame('777.00', Tarifa::where('periodo_id', $siguiente->id)->where('concepto_id', $this->cMatricula->id)->value('monto')); // no se sobrescribe
        $this->post('/cobros/tarifas/copiar', ['origen_id' => $this->periodo->id, 'destino_id' => $this->periodo->id])->assertSessionHasErrors('destino_id');
    }

    public function test_actividades_y_precios(): void
    {
        $this->actingAs($this->admin());
        $concepto = ConceptoCobro::factory()->actividad()->create(['nombre' => 'Uniforme de marcha']);

        $act = Actividad::factory()->create(['periodo_id' => $this->periodo->id, 'nombre' => 'Marchas patrias', 'fecha' => '2031-09-14', 'obligatoria' => true]);
        $this->get("/cobros/catalogo?periodo={$this->periodo->id}")->assertOk()->assertSee('Marchas patrias')->assertSee('Sin precio');

        $url = "/cobros/actividades/{$act->id}/costos";
        $this->post($url, ['concepto_id' => $concepto->id, 'alcance' => 'general', 'monto' => '150'])->assertSessionHasNoErrors();
        $this->post($url, ['concepto_id' => $concepto->id, 'alcance' => 'general', 'monto' => '99'])->assertSessionHasErrors('alcance'); // mismo alcance
        $this->post($url, ['concepto_id' => $concepto->id, 'alcance' => 'general', 'sexo' => 'femenino', 'monto' => '160'])->assertSessionHasNoErrors();
        $this->post($url, ['concepto_id' => $concepto->id, 'alcance' => 'grado', 'monto' => '10'])->assertSessionHasErrors('grado_id');
        $this->post($url, ['concepto_id' => $concepto->id, 'alcance' => 'general', 'monto' => '-1'])->assertSessionHasErrors('monto');
        $ajena = Seccion::factory()->create(['grado_id' => $this->grado->id]);
        $this->post($url, ['concepto_id' => $concepto->id, 'alcance' => 'seccion', 'seccion_id' => $ajena->id, 'monto' => '10'])->assertSessionHasErrors('seccion_id');
        // Grado y sección a la vez: el alcance decide; nunca se guardan ambos.
        $this->post($url, ['concepto_id' => $concepto->id, 'alcance' => 'seccion', 'seccion_id' => $this->seccion->id, 'grado_id' => $this->grado->id, 'monto' => '200'])->assertSessionHasNoErrors();
        $porSeccion = ActividadCosto::where('actividad_id', $act->id)->whereNotNull('seccion_id')->sole();
        $this->assertNull($porSeccion->grado_id);

        $this->get("/cobros/actividades/{$act->id}")->assertOk()->assertSee('Uniforme de marcha')->assertSee('C$200.00');
        $this->get("/cobros/actividades/{$act->id}/costos/{$porSeccion->id}/editar")->assertOk();

        $m = $this->matricula();
        $this->get("/cobros/actividades/{$act->id}/generar")->assertOk()->assertSee($m->alumno->apellidos);
        $this->post("/cobros/actividades/{$act->id}/generar", [])->assertSessionHasErrors('matriculas');
        $this->post("/cobros/actividades/{$act->id}/generar", ['matriculas' => [$m->id]])->assertRedirect("/cobros/actividades/{$act->id}");
        $this->assertSame('200.00', Cargo::where('actividad_id', $act->id)->sole()->monto);

        // Con cargos no se borra.
        $this->delete("/cobros/actividades/{$act->id}")->assertSessionHas('aviso');
        $this->assertDatabaseHas('actividades', ['id' => $act->id]);
    }

    public function test_estado_de_cuenta_de_alumno_y_familia(): void
    {
        $caja = Usuario::factory()->conRol(Rol::Caja)->create();
        $e = Encargado::factory()->create(['nombres' => 'Rosa', 'apellidos' => 'Prueba Cobros']);
        $m1 = $this->matricula(['apellidos' => 'Hermano Uno'], encargado: $e);
        $m2 = $this->matricula(['apellidos' => 'Hermano Dos'], encargado: $e);
        $this->actingAs($caja);

        $this->post("/cobros/cuentas/matricula/{$m1->id}/generar")->assertSessionHas('ok');
        $this->assertSame(13, Cargo::where('matricula_id', $m1->id)->count()); // matrícula + papelería + 11 mensualidades (feb–dic)

        $this->get("/cobros/cuentas?periodo={$this->periodo->id}")->assertOk()->assertSee('Hermano Uno')->assertSee('Morosidad por sección');
        $this->get("/cobros/cuentas/buscar?periodo={$this->periodo->id}&f=vencidos")->assertOk()->assertSee('Hermano Uno')->assertDontSee('Hermano Dos');
        $this->get("/cobros/cuentas/buscar?periodo={$this->periodo->id}&q=Prueba Cobros")->assertOk()->assertSee('Hermano Dos')->assertSee('Rosa Prueba Cobros');

        $this->get("/cobros/cuentas/alumno/{$m1->alumno_id}")->assertOk()->assertSee('Vencido')->assertSee('Registrar pago')->assertDontSee('Ajustar');
        $this->get("/cobros/cuentas/familia/{$e->id}?periodo={$this->periodo->id}")->assertOk()->assertSee('Hermano Uno')->assertSee('Hermano Dos');

        $this->post('/cobros/cuentas/generar-seccion', ['seccion_id' => $this->seccion->id])->assertForbidden();
    }

    public function test_descuento_y_anulacion_de_cargos(): void
    {
        $this->actingAs($this->admin());
        $c = $this->cargo($this->matricula(), 1000);

        $this->post("/cobros/cuentas/cargo/{$c->id}/descuento", ['descuento' => '1200'])->assertSessionHasErrors('descuento');
        $this->post("/cobros/cuentas/cargo/{$c->id}/descuento", ['descuento' => '-1'])->assertSessionHasErrors('descuento');
        $this->post("/cobros/cuentas/cargo/{$c->id}/descuento", ['descuento' => '250'])->assertSessionHas('ok');
        $this->assertSame('250.00', $c->fresh()->descuento);

        // Con 700 pagados, el descuento no puede pasar de 300.
        $p = $this->pago([$c->id => 700]);
        $this->post("/cobros/cuentas/cargo/{$c->id}/descuento", ['descuento' => '400'])->assertSessionHasErrors('descuento');

        // Con pagos vigentes no se anula; al anular el recibo, sí.
        $this->post("/cobros/cuentas/cargo/{$c->id}/anular", ['motivo' => 'Cobro duplicado'])->assertSessionHasErrors('motivo');
        $p->update(['anulado' => true]);
        $this->post("/cobros/cuentas/cargo/{$c->id}/anular", ['motivo' => ''])->assertSessionHasErrors('motivo');
        $this->post("/cobros/cuentas/cargo/{$c->id}/anular", ['motivo' => 'Cobro duplicado'])->assertSessionHas('ok');
        $c->refresh();
        $this->assertTrue($c->anulado);
        $this->assertStringContainsString('Anulado: Cobro duplicado', $c->descripcion);

        $this->get("/cobros/cuentas/alumno/{$c->matricula->alumno_id}")->assertOk()->assertSee('Anulado');
    }

    public function test_registrar_pago_busca_personas(): void
    {
        $this->actingAs($this->admin());
        $m = $this->matricula(['apellidos' => 'Buscable Zeta']);

        $this->get('/cobros/pagos/nuevo')->assertOk()->assertSee('¿Quién paga?');
        $this->get('/cobros/pagos/nuevo?q=Buscable')->assertOk()->assertSee('Buscable Zeta');
        $this->get("/cobros/pagos/nuevo?alumno={$m->alumno_id}")->assertOk()->assertSee('No hay cargos pendientes');
    }
}
