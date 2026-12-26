<?php

namespace Tests\Feature\Matricula;

use App\Enums\EstadoMatricula;
use App\Enums\Rol;
use App\Enums\TipoIngreso;
use App\Models\Alumno;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MatriculasTest extends TestCase
{
    use DatabaseTransactions;

    private PeriodoLectivo $periodo;

    private Seccion $seccion;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin());
        $this->periodo = PeriodoLectivo::factory()->create(['fecha_inicio' => '2031-02-01', 'fecha_fin' => '2031-11-30']);
        $this->seccion = Seccion::factory()->create(['periodo_id' => $this->periodo->id, 'nombre' => 'A', 'cupo_maximo' => 30]);
    }

    public function test_solo_el_administrador_entra(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create());

        $this->get('/matriculas')->assertForbidden();
        $this->get('/matriculas/nueva')->assertForbidden();
        $this->post('/matriculas', [])->assertForbidden();
        $this->get('/matriculas/continuidad')->assertForbidden();
        $this->get('/asignaciones')->assertForbidden();
        $this->post('/asignaciones', [])->assertForbidden();
        $this->post('/asignaciones/salida', [])->assertForbidden();
    }

    public function test_lista_por_anio_seccion_estado_y_busqueda(): void
    {
        $otra = Seccion::factory()->create(['periodo_id' => $this->periodo->id, 'nombre' => 'B']);
        Matricula::factory()->for($this->seccion)->for(Alumno::factory()->state(['apellidos' => 'Zeledón Ruiz', 'nombres' => 'Ana']))->create();
        Matricula::factory()->retirada()->for($otra)->for(Alumno::factory()->state(['apellidos' => 'Arauz Mena', 'nombres' => 'Luis']))->create();

        $this->get('/matriculas?periodo='.$this->periodo->id)->assertOk()
            ->assertSee('Zeledón Ruiz')->assertSee('Arauz Mena')->assertSee('· quedan 29')->assertDontSee('mat-cupos', false);

        $base = '/matriculas/buscar?periodo='.$this->periodo->id;
        $this->get($base.'&f=retirada')->assertOk()->assertSee('Arauz Mena')->assertDontSee('Zeledón Ruiz')
            ->assertSee('data-todas="2"', false)->assertSee('data-retirada="1"', false);
        $this->get($base.'&seccion='.$this->seccion->id)->assertOk()->assertSee('Zeledón Ruiz')->assertDontSee('Arauz Mena');
        $this->get($base.'&q=arauz')->assertOk()->assertSee('Arauz Mena')->assertDontSee('Zeledón Ruiz');
        $this->get($base.'&o=alumno&d=desc')->assertOk()->assertSeeInOrder(['Zeledón Ruiz', 'Arauz Mena']);
    }

    public function test_matricula_a_un_alumno(): void
    {
        $alumno = Alumno::factory()->create();

        $this->post('/matriculas', $this->datos($alumno))->assertRedirect()->assertSessionHasNoErrors();

        $m = Matricula::where('alumno_id', $alumno->id)->firstOrFail();
        $this->assertSame($this->periodo->id, $m->periodo_id);
        $this->assertSame(EstadoMatricula::Activa, $m->estado);
        $this->assertSame('2031-01-20', $m->fecha_matricula->toDateString());
    }

    public function test_rechaza_una_segunda_matricula_en_el_mismo_anio(): void
    {
        $alumno = Alumno::factory()->create();
        Matricula::factory()->for($this->seccion)->for($alumno)->create();
        $otra = Seccion::factory()->create(['periodo_id' => $this->periodo->id, 'nombre' => 'B']);

        $this->post('/matriculas', $this->datos($alumno, ['seccion_id' => $otra->id]))
            ->assertSessionHasErrors(['seccion_id' => "{$alumno->nombres} ya tiene matrícula en {$this->periodo->nombre}. Un alumno tiene una sola matrícula por año: edita la existente o cambia su sección."]);
        $this->assertSame(1, Matricula::where('alumno_id', $alumno->id)->count());
    }

    public function test_rechaza_si_la_seccion_esta_llena(): void
    {
        $this->seccion->update(['cupo_maximo' => 1]);
        Matricula::factory()->for($this->seccion)->create();
        // Una retirada no ocupa cupo, pero ya hay una activa.
        Matricula::factory()->retirada()->for($this->seccion)->create();
        $alumno = Alumno::factory()->create();

        $this->post('/matriculas', $this->datos($alumno))->assertSessionHasErrors('seccion_id');
        $this->assertFalse(Matricula::where('alumno_id', $alumno->id)->exists());
    }

    public function test_el_tipo_no_se_pregunta_se_guarda_solo(): void
    {
        $anterior = PeriodoLectivo::factory()->create(['fecha_inicio' => '2030-02-01', 'fecha_fin' => '2030-11-30']);
        $viejo = PeriodoLectivo::factory()->create(['fecha_inicio' => '2028-02-01', 'fecha_fin' => '2028-11-30']);
        $nuevo = Alumno::factory()->create();
        $sigue = Alumno::factory()->create();
        $regresa = Alumno::factory()->create();
        Matricula::factory()->finalizada()->for(Seccion::factory()->create(['periodo_id' => $anterior->id]))->for($sigue)->create();
        Matricula::factory()->finalizada()->for(Seccion::factory()->create(['periodo_id' => $viejo->id]))->for($regresa)->create();

        // Aunque llegue un "tipo", se ignora.
        foreach ([$nuevo, $sigue, $regresa] as $a) {
            $this->post('/matriculas', $this->datos($a, ['tipo' => 'traslado']))->assertSessionHasNoErrors();
        }
        $tipo = fn (Alumno $a) => Matricula::where('alumno_id', $a->id)->where('periodo_id', $this->periodo->id)->first()->tipo;
        $this->assertSame(TipoIngreso::Nuevo, $tipo($nuevo));
        $this->assertSame(TipoIngreso::Continuidad, $tipo($sigue));
        $this->assertSame(TipoIngreso::Reingreso, $tipo($regresa));
    }

    public function test_formulario_muestra_al_alumno_y_sugiere_el_grado_siguiente(): void
    {
        $anterior = PeriodoLectivo::factory()->create(['fecha_inicio' => '2030-02-01', 'fecha_fin' => '2030-11-30']);
        $primero = Grado::factory()->create(['nombre' => 'Primero Prueba', 'orden' => 9100001]);
        $segundo = Grado::factory()->create(['nombre' => 'Segundo Prueba', 'orden' => 9100002]);
        $alumno = Alumno::factory()->create(['nombres' => 'Sofía', 'apellidos' => 'Matricula Inventada']);
        Matricula::factory()->finalizada()->for(Seccion::factory()->create(['periodo_id' => $anterior->id, 'grado_id' => $primero->id, 'nombre' => 'A']))->for($alumno)->create();
        $destino = Seccion::factory()->create(['periodo_id' => $this->periodo->id, 'grado_id' => $segundo->id, 'nombre' => 'A']);

        $this->get("/matriculas/nueva?alumno={$alumno->id}&periodo={$this->periodo->id}")->assertOk()
            ->assertSee('Sofía Matricula Inventada')->assertSee($alumno->codigo)
            ->assertSee('Primero Prueba A')                       // historial
            ->assertSee('estuvo en Primero Prueba A: se sugiere Segundo Prueba A')
            ->assertSee('value="'.$destino->id.'" checked', false)
            ->assertDontSee('Tipo de ingreso')->assertDontSee('Continuidad');
    }

    public function test_ventana_matricular_busca_y_abre_la_matricula(): void
    {
        $a = Alumno::factory()->create(['apellidos' => 'Buscable Inventado', 'codigo' => 'ZZBUSCA1']);
        $ya = Alumno::factory()->create(['apellidos' => 'Buscable Matriculado', 'codigo' => 'ZZBUSCA2']);
        $m = Matricula::factory()->for($this->seccion)->for($ya)->create();

        $this->get('/matriculas?periodo='.$this->periodo->id)->assertOk()
            ->assertSee('<dialog id="matricular"', false)->assertDontSee('Pasar a continuidad')->assertSee('Matricular en grupo');

        $this->get("/matriculas/nueva?periodo={$this->periodo->id}&parcial=1&q=Buscable")->assertOk()
            ->assertSee('Buscable Inventado')->assertSee(route('matriculas.create', ['alumno' => $a->id, 'periodo' => $this->periodo->id]))
            ->assertSee('Ya matriculado')->assertSee(route('matriculas.show', $m), false)
            ->assertDontSee('<html', false);
    }

    public function test_alta_desde_matricular_vuelve_a_matricularlo(): void
    {
        $this->get('/alumnos/nuevo?matricular='.$this->periodo->id)->assertOk()->assertSee('name="matricular" value="'.$this->periodo->id.'"', false);

        $r = $this->post('/alumnos', ['nombres' => 'Nueva', 'apellidos' => 'Alta Inventada', 'fecha_nacimiento' => '2018-05-05', 'sexo' => 'femenino', 'matricular' => $this->periodo->id]);
        $alumno = Alumno::where('apellidos', 'Alta Inventada')->firstOrFail();
        $r->assertRedirect(route('matriculas.create', ['alumno' => $alumno->id, 'periodo' => $this->periodo->id]));
    }

    public function test_busca_al_alumno_antes_de_matricular(): void
    {
        Alumno::factory()->create(['apellidos' => 'Pérez Prueba', 'codigo' => 'ALU-TEST-1']);

        $this->get('/matriculas/nueva')->assertOk()->assertSee('Busca al alumno');
        $this->get('/matriculas/nueva?q=ALU-TEST')->assertOk()->assertSee('Pérez Prueba');
        $this->get('/matriculas/nueva?q=noexiste123')->assertOk()->assertSee('No hay alumnos que coincidan');
    }

    public function test_retiro_y_reactivacion(): void
    {
        $m = Matricula::factory()->for($this->seccion)->create(['fecha_matricula' => '2031-01-15', 'observaciones' => null]);

        $this->post("/matriculas/{$m->id}/retirar", ['fecha_retiro' => '2031-01-10', 'motivo_retiro' => 'Viaje'])
            ->assertSessionHasErrors('fecha_retiro');
        $this->post("/matriculas/{$m->id}/retirar", ['fecha_retiro' => '2031-05-10'])->assertSessionHasErrors('motivo_retiro');

        $this->post("/matriculas/{$m->id}/retirar", ['fecha_retiro' => '2031-05-10', 'motivo_retiro' => 'Cambio de domicilio'])
            ->assertRedirect("/matriculas/{$m->id}")->assertSessionHas('ok');
        $m->refresh();
        $this->assertSame(EstadoMatricula::Retirada, $m->estado);
        $this->assertSame('2031-05-10', $m->fecha_retiro->toDateString());

        $this->get("/matriculas/{$m->id}")->assertOk()->assertSee('deben anularse en Cobros');

        $this->post("/matriculas/{$m->id}/reactivar")->assertRedirect("/matriculas/{$m->id}");
        $m->refresh();
        $this->assertSame(EstadoMatricula::Activa, $m->estado);
        $this->assertNull($m->fecha_retiro);
        $this->assertNull($m->motivo_retiro);
        $this->assertStringContainsString('Retirada el 10/05/2031 (Cambio de domicilio); reactivada el', $m->observaciones);

        // Una activa no se reactiva.
        $this->post("/matriculas/{$m->id}/reactivar")->assertSessionHas('aviso');
    }

    public function test_reactivar_respeta_el_cupo(): void
    {
        $this->seccion->update(['cupo_maximo' => 1]);
        $retirada = Matricula::factory()->retirada()->for($this->seccion)->create();
        Matricula::factory()->for($this->seccion)->create();

        $this->post("/matriculas/{$retirada->id}/reactivar")->assertSessionHasErrors('reactivar');
        $this->assertSame(EstadoMatricula::Retirada, $retirada->fresh()->estado);
    }

    public function test_cambio_de_seccion_en_el_mismo_anio_respetando_cupo(): void
    {
        $m = Matricula::factory()->for($this->seccion)->create();
        $b = Seccion::factory()->create(['periodo_id' => $this->periodo->id, 'nombre' => 'B', 'cupo_maximo' => 1]);
        $deOtroAnio = Seccion::factory()->create();

        $this->patch("/matriculas/{$m->id}/seccion", ['seccion_id' => $deOtroAnio->id])->assertSessionHasErrors('seccion_id');
        $this->patch("/matriculas/{$m->id}/seccion", ['seccion_id' => $this->seccion->id])->assertSessionHasErrors('seccion_id');

        $this->patch("/matriculas/{$m->id}/seccion", ['seccion_id' => $b->id])->assertSessionHasNoErrors()->assertSessionHas('ok');
        $this->assertSame($b->id, $m->fresh()->seccion_id);

        // B ya está llena: otro alumno no cabe.
        $otro = Matricula::factory()->for($this->seccion)->create();
        $this->patch("/matriculas/{$otro->id}/seccion", ['seccion_id' => $b->id])->assertSessionHasErrors('seccion_id');
        $this->assertSame($this->seccion->id, $otro->fresh()->seccion_id);
    }

    public function test_editar_corrige_datos_sin_tocar_el_retiro(): void
    {
        $m = Matricula::factory()->for($this->seccion)->create(['fecha_matricula' => '2031-01-15']);

        $this->get("/matriculas/{$m->id}/editar")->assertOk();
        $this->get("/matriculas/{$m->id}/editar")->assertDontSee('Tipo de ingreso');
        $this->put("/matriculas/{$m->id}", ['fecha_matricula' => '2031-01-16', 'estado' => 'retirada'])
            ->assertSessionHasErrors('estado');
        $this->put("/matriculas/{$m->id}", ['fecha_matricula' => '2031-01-16', 'estado' => 'finalizada', 'observaciones' => 'Nota'])
            ->assertSessionHasNoErrors();

        $m->refresh();
        $this->assertSame('Nota', $m->observaciones);
        $this->assertSame(EstadoMatricula::Finalizada, $m->estado);
    }

    public function test_pasar_a_continuidad_en_lote(): void
    {
        $anterior = PeriodoLectivo::factory()->create(['fecha_inicio' => '2030-02-01', 'fecha_fin' => '2030-11-30']);
        $gradoA = Grado::factory()->create(['orden' => 9000001]);
        $gradoB = Grado::factory()->create(['orden' => 9000002]);
        $origen = Seccion::factory()->create(['periodo_id' => $anterior->id, 'grado_id' => $gradoA->id, 'nombre' => 'A']);
        $destino = Seccion::factory()->create(['periodo_id' => $this->periodo->id, 'grado_id' => $gradoB->id, 'nombre' => 'A', 'cupo_maximo' => 5]);

        $finalizada = Matricula::factory()->finalizada()->for($origen)->create();
        $activa = Matricula::factory()->for($origen)->create();
        $retirada = Matricula::factory()->retirada()->for($origen)->create();
        $yaInscrita = Matricula::factory()->finalizada()->for($origen)->create();
        foreach ([$finalizada, $activa, $retirada, $yaInscrita] as $m) {
            $m->load('alumno');
        }
        Matricula::factory()->for($this->seccion)->create(['alumno_id' => $yaInscrita->alumno_id]);

        $this->get("/matriculas/continuidad?periodo={$this->periodo->id}&origen={$origen->id}")->assertOk()
            ->assertSee($finalizada->alumno->apellidos)->assertSee($activa->alumno->apellidos)
            ->assertDontSee($retirada->alumno->apellidos)->assertDontSee($yaInscrita->alumno->apellidos);

        $this->post('/matriculas/continuidad', [
            'seccion_origen_id' => $origen->id,
            'seccion_destino_id' => $destino->id,
            'fecha_matricula' => '2031-01-10',
            'alumnos' => [$finalizada->alumno_id, $activa->alumno_id, $retirada->alumno_id, $yaInscrita->alumno_id],
        ])->assertRedirect()->assertSessionHas('ok');

        $nuevas = Matricula::where('seccion_id', $destino->id)->get();
        $this->assertEqualsCanonicalizing([$finalizada->alumno_id, $activa->alumno_id], $nuevas->pluck('alumno_id')->all());
        $this->assertTrue($nuevas->every(fn (Matricula $m) => $m->tipo === TipoIngreso::Continuidad && $m->periodo_id === $this->periodo->id));
        $this->assertSame(1, Matricula::where('alumno_id', $yaInscrita->alumno_id)->where('periodo_id', $this->periodo->id)->count());
    }

    public function test_continuidad_no_inscribe_a_nadie_si_no_caben_todos(): void
    {
        $anterior = PeriodoLectivo::factory()->create(['fecha_inicio' => '2030-02-01', 'fecha_fin' => '2030-11-30']);
        $origen = Seccion::factory()->create(['periodo_id' => $anterior->id]);
        $destino = Seccion::factory()->create(['periodo_id' => $this->periodo->id, 'cupo_maximo' => 1]);
        $ms = Matricula::factory()->count(2)->finalizada()->for($origen)->create();

        $this->post('/matriculas/continuidad', [
            'seccion_origen_id' => $origen->id,
            'seccion_destino_id' => $destino->id,
            'fecha_matricula' => '2031-01-10',
            'alumnos' => $ms->pluck('alumno_id')->all(),
        ])->assertSessionHasErrors(['alumnos' => 'En '.trim($destino->load('grado')->grado->nombre.' '.$destino->nombre).' solo queda 1 cupo.']);

        $this->assertSame(0, Matricula::where('seccion_id', $destino->id)->count());

        // El destino debe ser de un año posterior.
        $this->post('/matriculas/continuidad', [
            'seccion_origen_id' => $destino->id, 'seccion_destino_id' => $origen->id,
            'fecha_matricula' => '2031-01-10', 'alumnos' => [1],
        ])->assertSessionHasErrors('seccion_destino_id');
    }

    /** @return array<string, mixed> */
    private function datos(Alumno $alumno, array $cambios = []): array
    {
        return [
            'alumno_id' => $alumno->id,
            'seccion_id' => $this->seccion->id,
            'fecha_matricula' => '2031-01-20',
            'estado' => 'activa',
            ...$cambios,
        ];
    }
}
