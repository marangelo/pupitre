<?php

namespace Tests\Feature\Personas;

use App\Enums\Rol;
use App\Models\Alumno;
use App\Models\Encargado;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AlumnosTest extends TestCase
{
    use DatabaseTransactions;

    private function datos(array $extra = []): array
    {
        return array_merge([
            'documento' => ' 001-010115-0001x ',
            'nombres' => '  Niña   Prueba ',
            'apellidos' => 'Apellido Inventado',
            'fecha_nacimiento' => '2015-01-01',
            'sexo' => 'femenino',
            'direccion' => '',
        ], $extra);
    }

    public function test_solo_el_administrador_entra(): void
    {
        $alumno = Alumno::factory()->create();

        foreach ([Rol::Caja, Rol::Docente, Rol::Encargado] as $rol) {
            $this->actingAs(Usuario::factory()->conRol($rol)->create());
            $this->get('/alumnos')->assertForbidden();
            $this->get("/alumnos/{$alumno->id}")->assertForbidden();
            $this->post('/alumnos', $this->datos())->assertForbidden();
        }
    }

    public function test_sin_sesion_va_al_login(): void
    {
        $this->get('/alumnos')->assertRedirect('/login');
    }

    public function test_registra_un_alumno_normalizando_datos(): void
    {
        $this->actingAs($this->admin());

        $r = $this->post('/alumnos', $this->datos(['codigo' => 'INTENTO-MANUAL']));

        $a = Alumno::where('apellidos', 'Apellido Inventado')->latest('id')->firstOrFail();
        $this->assertMatchesRegularExpression('/^AL\d{7}$/', $a->codigo); // el código lo genera el sistema
        $this->assertDatabaseMissing('alumnos', ['codigo' => 'INTENTO-MANUAL']);
        $r->assertRedirect("/alumnos/{$a->id}")->assertSessionHas('ok');
        $this->assertSame('001-010115-0001X', $a->documento);
        $this->assertSame('Niña Prueba', $a->nombres);
        $this->assertNull($a->direccion);
        $this->assertTrue($a->activo);
    }

    public function test_valida_campos_y_unicos(): void
    {
        $this->actingAs($this->admin());
        Alumno::factory()->create(['documento' => 'DOC-1']);

        $this->post('/alumnos', $this->datos(['documento' => 'doc-1']))->assertSessionHasErrors(['documento']);
        $this->post('/alumnos', ['sexo' => 'otro', 'fecha_nacimiento' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors(['nombres', 'apellidos', 'sexo', 'fecha_nacimiento'])->assertSessionDoesntHaveErrors('codigo');
    }

    public function test_posible_duplicado_pide_confirmacion(): void
    {
        $this->actingAs($this->admin());
        Alumno::factory()->create(['nombres' => 'Niña Prueba', 'apellidos' => 'Apellido Inventado', 'fecha_nacimiento' => '2015-01-01']);

        $this->post('/alumnos', $this->datos())->assertSessionHasErrors('confirmar_duplicado');
        $this->assertSame(1, Alumno::where('apellidos', 'Apellido Inventado')->count());

        $this->post('/alumnos', $this->datos(['confirmar_duplicado' => '1']))->assertSessionHasNoErrors();
        $this->assertSame(2, Alumno::where('apellidos', 'Apellido Inventado')->count());
    }

    public function test_busca_coincidencias_antes_de_registrar(): void
    {
        $this->actingAs($this->admin());
        Alumno::factory()->create(['apellidos' => 'Zelaya Inventado', 'codigo' => 'C-77', 'documento' => 'X-123']);
        Alumno::factory()->create(['apellidos' => 'Otro Apellido']);

        $this->get('/alumnos/coincidencias?q=zelaya')->assertOk()->assertSee('Zelaya Inventado')->assertDontSee('Otro Apellido');
        $this->get('/alumnos/coincidencias?q=X-123')->assertOk()->assertSee('Zelaya Inventado');
        $this->get('/alumnos/coincidencias?q=C-77')->assertOk()->assertSee('Zelaya Inventado');
        $this->get('/alumnos/coincidencias?q=nadie-asi')->assertOk()->assertSee('Nadie coincide');
        // Aviso de "Nuevo alumno": solo si alguien coincide por apellido o documento.
        $this->get('/alumnos/coincidencias?aviso=1&apellidos=zelaya')->assertOk()->assertSee('¿Ya está registrado?')->assertSee('Zelaya Inventado')->assertDontSee('Otro Apellido');
        $this->get('/alumnos/coincidencias?aviso=1&documento=X-123')->assertOk()->assertSee('Zelaya Inventado');
        $this->get('/alumnos/coincidencias?aviso=1&apellidos=nadie-asi')->assertOk()->assertDontSee('¿Ya está registrado?');
        $this->get('/alumnos/coincidencias?aviso=1&apellidos=ze')->assertOk()->assertDontSee('Zelaya');
        $this->get('/alumnos/nuevo')->assertOk()->assertSee('data-coincidencias-lista', false)->assertSee('Agregar foto');
    }

    public function test_listado_busca_filtra_y_muestra_grado_actual(): void
    {
        $this->actingAs($this->admin());
        $periodo = PeriodoLectivo::factory()->create(['nombre' => 'P'.random_int(1000, 9999), 'fecha_inicio' => now()->subMonth()->toDateString(), 'fecha_fin' => now()->addMonths(6)->toDateString()]);
        $grado = Grado::factory()->create(['nombre' => 'Grado Prueba '.random_int(1, 9999)]);
        $seccion = Seccion::factory()->create(['grado_id' => $grado->id, 'periodo_id' => $periodo->id, 'nombre' => 'Q']);

        $activo = Alumno::factory()->create(['apellidos' => 'Activo Uno']);
        Matricula::factory()->create(['alumno_id' => $activo->id, 'seccion_id' => $seccion->id]);
        Alumno::factory()->inactivo()->create(['apellidos' => 'Inactivo Dos']);

        $this->get('/alumnos')->assertOk()->assertSee('Activo Uno')->assertDontSee('Inactivo Dos')->assertSee($grado->nombre.' Q');
        $this->get('/alumnos/buscar?f=inactivos')->assertOk()->assertSee('Inactivo Dos')->assertDontSee('Activo Uno');
        $this->get('/alumnos/buscar?f=todos&q=inactivo')->assertOk()->assertSee('Inactivo Dos')->assertDontSee('Activo Uno');
        $this->get('/alumnos/buscar?o=grado&d=desc')->assertOk();
        $this->get('/alumnos/buscar?o=alumnos.id')->assertOk();
    }

    public function test_expediente_muestra_encargados_y_matriculas(): void
    {
        $this->actingAs($this->admin());
        $encargado = Encargado::factory()->create(['nombres' => 'Tutora', 'apellidos' => 'De Prueba']);
        $alumno = Alumno::factory()->conEncargado($encargado, 'abuela')->create();
        $m = Matricula::factory()->create(['alumno_id' => $alumno->id]);

        $this->get("/alumnos/{$alumno->id}")->assertOk()
            ->assertSee('Tutora De Prueba')
            ->assertSee('Abuela')
            ->assertSee($m->periodo()->value('nombre'));
    }

    public function test_edita_y_desactiva_sin_borrar(): void
    {
        $this->actingAs($this->admin());
        $alumno = Alumno::factory()->create();

        $this->put("/alumnos/{$alumno->id}", $this->datos(['codigo' => $alumno->codigo, 'documento' => $alumno->documento, 'nombres' => 'Cambiado']))
            ->assertRedirect("/alumnos/{$alumno->id}");
        $this->assertSame('Cambiado', $alumno->fresh()->nombres);

        $this->patch("/alumnos/{$alumno->id}/estado", ['activo' => 0])->assertSessionHas('ok');
        $this->assertFalse($alumno->fresh()->activo);
        $this->assertDatabaseHas('alumnos', ['id' => $alumno->id]);
    }

    public function test_codigo_correlativo_con_prefijo_y_ceros(): void
    {
        $this->actingAs($this->admin());
        config(['personas.codigo_alumno' => ['prefijo' => 'QX', 'digitos' => 7]]); // prefijo propio: no choca con datos de otras pruebas
        Alumno::factory()->create(['codigo' => 'QX0000041']);
        Alumno::factory()->create(['codigo' => 'QX12']); // otro formato: no cuenta

        $this->get('/alumnos/nuevo')->assertOk()->assertSee('QX0000042');
        $this->post('/alumnos', $this->datos(['documento' => null]))->assertSessionHasNoErrors();
        $this->post('/alumnos', $this->datos(['documento' => null, 'nombres' => 'Otra Persona']))->assertSessionHasNoErrors();

        $this->assertTrue(Alumno::where('codigo', 'QX0000042')->exists());
        $this->assertTrue(Alumno::where('codigo', 'QX0000043')->exists());
        $this->assertSame('QX0000044', app(\App\Servicios\Personas\CodigoAlumno::class)->siguiente());
    }

    public function test_editar_no_cambia_el_codigo(): void
    {
        $this->actingAs($this->admin());
        $a = Alumno::factory()->create(['codigo' => 'AL0000500']);

        $this->put("/alumnos/{$a->id}", $this->datos(['codigo' => 'OTRO', 'documento' => null]))->assertSessionHasNoErrors();
        $this->assertSame('AL0000500', $a->fresh()->codigo);
        $this->get("/alumnos/{$a->id}/editar")->assertOk()->assertSee('AL0000500')->assertDontSee('name="codigo"', false);
    }
}