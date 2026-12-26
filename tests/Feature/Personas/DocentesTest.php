<?php

namespace Tests\Feature\Personas;

use App\Enums\Rol;
use App\Models\Asignacion;
use App\Models\Docente;
use App\Models\SeccionGuia;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DocentesTest extends TestCase
{
    use DatabaseTransactions;

    private function datos(array $extra = []): array
    {
        return array_merge([
            'documento' => 'doc-prueba-1',
            'nombres' => 'Profe',
            'apellidos' => 'Inventado Uno',
            'correo' => 'Profe.Uno@acm.test',
            'fecha_ingreso' => '2020-02-01',
            'sexo' => '',
        ], $extra);
    }

    public function test_solo_el_administrador_entra(): void
    {
        $d = Docente::factory()->create();
        $this->actingAs(Usuario::factory()->conRol(Rol::Docente)->create());

        $this->get('/docentes')->assertForbidden();
        $this->get("/docentes/{$d->id}")->assertForbidden();
        $this->post("/docentes/{$d->id}/salida", ['fecha_salida' => now()->toDateString()])->assertForbidden();
    }

    public function test_crud_y_listado(): void
    {
        $this->actingAs($this->admin());

        $this->post('/docentes', $this->datos())->assertSessionHasNoErrors();
        $d = Docente::where('documento', 'DOC-PRUEBA-1')->firstOrFail();
        $this->assertSame('profe.uno@acm.test', $d->correo);
        $this->assertNull($d->sexo);
        $this->assertTrue($d->activo);

        $this->post('/docentes', $this->datos())->assertSessionHasErrors(['documento', 'correo']);

        $this->put("/docentes/{$d->id}", $this->datos(['especialidad' => 'Matemática']))->assertRedirect("/docentes/{$d->id}");
        $this->assertSame('Matemática', $d->fresh()->especialidad);

        $this->get('/docentes')->assertOk()->assertSee('Inventado Uno');
        $this->get('/docentes/buscar?q=matem')->assertOk()->assertSee('Inventado Uno');
        $this->get('/docentes/buscar?f=retirados')->assertOk()->assertDontSee('Inventado Uno');
        $this->get('/docentes/buscar?o=asignaciones&d=desc')->assertOk();
    }

    public function test_ficha_muestra_asignaciones_y_guias_vigentes(): void
    {
        $this->actingAs($this->admin());
        $d = Docente::factory()->create();
        $a = Asignacion::factory()->create(['docente_id' => $d->id, 'fecha_inicio' => now()->subWeek()->toDateString()]);
        SeccionGuia::factory()->create(['docente_id' => $d->id, 'fecha_inicio' => now()->subWeek()->toDateString()]);
        Asignacion::factory()->create(['docente_id' => $d->id, 'fecha_inicio' => now()->subYear()->toDateString(), 'fecha_fin' => now()->subMonth()->toDateString()]);

        $this->get("/docentes/{$d->id}")->assertOk()
            ->assertSee($a->materia()->value('nombre'))
            ->assertSee('Guía de')
            ->assertSee('1 clase vigente');
    }

    public function test_registrar_salida_desactiva_al_docente_y_su_usuario(): void
    {
        $this->actingAs($this->admin());
        $d = Docente::factory()->conUsuario()->create(['fecha_ingreso' => '2020-02-01']);
        Asignacion::factory()->create(['docente_id' => $d->id, 'fecha_inicio' => now()->subWeek()->toDateString()]);

        $this->post("/docentes/{$d->id}/salida", ['fecha_salida' => '2019-12-31'])
            ->assertSessionHasErrors('fecha_salida');
        $this->assertTrue($d->fresh()->activo);

        $this->post("/docentes/{$d->id}/salida", ['fecha_salida' => now()->toDateString()])
            ->assertRedirect("/docentes/{$d->id}")
            ->assertSessionHas('aviso', fn (string $m) => str_contains($m, '1 asignación'));

        $d->refresh();
        $this->assertFalse($d->activo);
        $this->assertSame(now()->toDateString(), $d->fecha_salida->toDateString());
        $this->assertFalse(Usuario::where('docente_id', $d->id)->value('activo'));
        // Las asignaciones no se tocan aquí (las cierra Matrícula).
        $this->assertSame(1, Asignacion::where('docente_id', $d->id)->whereNull('fecha_fin')->count());

        // Si regresa, se reincorpora (la cuenta se activa aparte).
        $this->post("/docentes/{$d->id}/reincorporar")->assertSessionHas('ok');
        $this->assertTrue($d->fresh()->activo);
        $this->assertNull($d->fresh()->fecha_salida);
    }

    public function test_fecha_de_ingreso_no_pasa_la_salida(): void
    {
        $this->actingAs($this->admin());
        $d = Docente::factory()->retirado()->create(['documento' => 'DOC-PRUEBA-1', 'correo' => null, 'fecha_ingreso' => '2020-01-01', 'fecha_salida' => '2022-01-01']);

        $this->put("/docentes/{$d->id}", $this->datos(['correo' => '', 'fecha_ingreso' => '2023-01-01']))
            ->assertSessionHasErrors('fecha_ingreso');
    }

    public function test_crea_la_cuenta_del_docente(): void
    {
        $this->actingAs($this->admin());
        $d = Docente::factory()->create(['correo' => 'profe.cuenta@acm.test']);

        $this->post("/docentes/{$d->id}/cuenta")->assertRedirect("/docentes/{$d->id}")->assertSessionHas('clave_temporal');

        $u = Usuario::where('correo', 'profe.cuenta@acm.test')->firstOrFail();
        $this->assertSame($d->id, $u->docente_id);
        $this->assertNull($u->encargado_id);
        $this->assertTrue($u->debe_cambiar_contrasena);
        $this->assertSame([Rol::Docente], $u->listaRoles());
    }

    public function test_docente_retirado_no_recibe_cuenta(): void
    {
        $this->actingAs($this->admin());
        $d = Docente::factory()->retirado()->create();

        $this->post("/docentes/{$d->id}/cuenta")->assertSessionHas('aviso');
        $this->assertSame(0, Usuario::where('docente_id', $d->id)->count());
    }

    public function test_un_administrador_que_tambien_es_docente(): void
    {
        $admin = $this->admin(['correo' => 'admin.profe@acm.test']);
        $this->actingAs($admin);
        $d = Docente::factory()->create(['correo' => 'admin.profe@acm.test']);

        $this->post("/docentes/{$d->id}/cuenta")->assertSessionHas('ok');

        $admin->refresh();
        $this->assertSame($d->id, $admin->docente_id);
        $this->assertTrue($admin->tieneRol(Rol::Administrador));
        $this->assertTrue($admin->tieneRol(Rol::Docente));
    }

    public function test_foto_del_docente_privada_con_cambiar_y_quitar(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->actingAs($this->admin());

        $this->get('/docentes/nuevo')->assertOk()->assertSee('Agregar foto')->assertSee('enctype="multipart/form-data"', false);

        $this->post('/docentes', $this->datos(['foto' => \Illuminate\Http\UploadedFile::fake()->image('cara.jpg', 300, 300)]))->assertSessionHasNoErrors();
        $d = Docente::where('documento', 'DOC-PRUEBA-1')->firstOrFail();
        $this->assertNotNull($d->foto_ruta);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($d->foto_ruta);
        $this->get("/docentes/{$d->id}/foto")->assertOk();
        $this->get("/docentes/{$d->id}")->assertSee("/docentes/{$d->id}/foto", false);

        // Cambiarla borra la anterior; quitarla la borra y vuelve a las iniciales.
        $primera = $d->foto_ruta;
        $this->put("/docentes/{$d->id}", $this->datos(['foto' => \Illuminate\Http\UploadedFile::fake()->image('otra.png')]))->assertSessionHasNoErrors();
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($primera);
        $segunda = $d->fresh()->foto_ruta;
        $this->put("/docentes/{$d->id}", $this->datos(['quitar_foto' => 1]))->assertSessionHasNoErrors();
        $this->assertNull($d->fresh()->foto_ruta);
        \Illuminate\Support\Facades\Storage::disk('local')->assertMissing($segunda);
        $this->get("/docentes/{$d->id}/foto")->assertNotFound();

        // Un archivo que no es imagen se rechaza.
        $this->put("/docentes/{$d->id}", $this->datos(['foto' => \Illuminate\Http\UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('foto');
    }
}