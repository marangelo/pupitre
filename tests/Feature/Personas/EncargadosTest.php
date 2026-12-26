<?php

namespace Tests\Feature\Personas;

use App\Enums\Rol;
use App\Models\Alumno;
use App\Models\Encargado;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EncargadosTest extends TestCase
{
    use DatabaseTransactions;

    public function test_solo_el_administrador_entra(): void
    {
        $e = Encargado::factory()->create();
        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create());

        $this->get('/encargados')->assertForbidden();
        $this->get("/encargados/{$e->id}")->assertForbidden();
        $this->post("/encargados/{$e->id}/cuenta")->assertForbidden();
        $this->post('/vinculos', [])->assertForbidden();
    }

    public function test_crud_y_listado(): void
    {
        $this->actingAs($this->admin());

        $this->post('/encargados', ['nombres' => 'Madre', 'apellidos' => 'Inventada Uno', 'telefono' => '8000-0000', 'correo' => 'MADRE@acm.test'])
            ->assertSessionHasNoErrors();
        $e = Encargado::where('apellidos', 'Inventada Uno')->firstOrFail();
        $this->assertSame('madre@acm.test', $e->correo);

        $this->post('/encargados', [])->assertSessionHasErrors(['nombres', 'apellidos', 'telefono']);

        $this->put("/encargados/{$e->id}", ['nombres' => 'Madre', 'apellidos' => 'Inventada Uno', 'telefono' => '8111-1111'])
            ->assertRedirect("/encargados/{$e->id}");
        $this->assertSame('8111-1111', $e->fresh()->telefono);

        $this->get('/encargados')->assertOk()->assertSee('Inventada Uno');
        $this->get('/encargados/buscar?q=8111')->assertOk()->assertSee('Inventada Uno');
        $this->get('/encargados/buscar?f=con_cuenta')->assertOk()->assertDontSee('Inventada Uno');
        $this->get("/encargados/{$e->id}")->assertOk()->assertSee('agrega su correo');

        $this->delete("/encargados/{$e->id}")->assertRedirect('/encargados');
        $this->assertDatabaseMissing('encargados', ['id' => $e->id]);
    }

    public function test_no_borra_si_tiene_alumnos(): void
    {
        $this->actingAs($this->admin());
        $e = Encargado::factory()->create();
        Alumno::factory()->conEncargado($e)->create();

        $this->delete("/encargados/{$e->id}")->assertSessionHas('aviso');
        $this->assertDatabaseHas('encargados', ['id' => $e->id]);
    }

    public function test_alta_desde_el_alumno_lo_vincula(): void
    {
        $this->actingAs($this->admin());
        $alumno = Alumno::factory()->create();

        $this->get("/encargados/nuevo?alumno={$alumno->id}")->assertOk()->assertSee('Parentesco');

        $this->post('/encargados', [
            'nombres' => 'Padre', 'apellidos' => 'Inventado Dos', 'telefono' => '8222-2222',
            'alumno_id' => $alumno->id, 'parentesco' => 'Padre', 'es_principal' => '1', 'acceso_en_linea' => '0',
        ])->assertRedirect("/alumnos/{$alumno->id}");

        $e = Encargado::where('apellidos', 'Inventado Dos')->firstOrFail();
        $this->assertDatabaseHas('alumno_encargados', [
            'alumno_id' => $alumno->id, 'encargado_id' => $e->id, 'parentesco' => 'padre', 'es_principal' => 1, 'acceso_en_linea' => 0,
        ]);

        $this->post('/encargados', ['nombres' => 'X', 'apellidos' => 'Y', 'telefono' => '1', 'alumno_id' => $alumno->id])
            ->assertSessionHasErrors('parentesco');
    }

    public function test_vincular_editar_y_desvincular(): void
    {
        $this->actingAs($this->admin());
        $alumno = Alumno::factory()->create(['apellidos' => 'Hijo Inventado']);
        $e = Encargado::factory()->create(['apellidos' => 'Tutor Inventado']);

        $this->get("/alumnos/{$alumno->id}/vincular?q=Tutor Inv")->assertOk()->assertSee('Tutor Inventado');
        $this->get("/encargados/{$e->id}/vincular?q=Hijo Inv")->assertOk()->assertSee('Hijo Inventado');

        $this->post('/vinculos', ['alumno_id' => $alumno->id, 'encargado_id' => $e->id, 'parentesco' => 'tutor', 'es_principal' => 0, 'acceso_en_linea' => 1, 'volver' => 'encargado'])
            ->assertRedirect("/encargados/{$e->id}");
        $this->assertDatabaseHas('alumno_encargados', ['alumno_id' => $alumno->id, 'encargado_id' => $e->id, 'acceso_en_linea' => 1]);

        // Repetido: error claro, sin romper la llave primaria.
        $this->post('/vinculos', ['alumno_id' => $alumno->id, 'encargado_id' => $e->id, 'parentesco' => 'tutor'])
            ->assertSessionHasErrors(['encargado_id' => 'Ese encargado ya está vinculado a este alumno.']);

        // Ya vinculado: no aparece al buscar.
        $this->get("/alumnos/{$alumno->id}/vincular?q=Tutor Inv")->assertOk()->assertDontSee('Tutor Inventado');

        $this->get("/vinculos/{$alumno->id}/{$e->id}/editar")->assertOk();
        $this->put("/vinculos/{$alumno->id}/{$e->id}", ['parentesco' => 'Abuelo', 'es_principal' => 1, 'acceso_en_linea' => 0])
            ->assertRedirect("/alumnos/{$alumno->id}");
        $this->assertDatabaseHas('alumno_encargados', ['alumno_id' => $alumno->id, 'encargado_id' => $e->id, 'parentesco' => 'abuelo', 'es_principal' => 1, 'acceso_en_linea' => 0]);

        $this->delete("/vinculos/{$alumno->id}/{$e->id}")->assertRedirect("/alumnos/{$alumno->id}");
        $this->assertDatabaseMissing('alumno_encargados', ['alumno_id' => $alumno->id, 'encargado_id' => $e->id]);
        $this->assertDatabaseHas('encargados', ['id' => $e->id]);
    }

    public function test_crea_la_cuenta_en_linea(): void
    {
        $this->actingAs($this->admin());
        $e = Encargado::factory()->create(['nombres' => 'Rosa', 'apellidos' => 'Inventada', 'correo' => 'rosa.encargada@acm.test']);

        $this->post("/encargados/{$e->id}/cuenta")
            ->assertRedirect("/encargados/{$e->id}")
            ->assertSessionHas('clave_temporal');

        $u = Usuario::where('correo', 'rosa.encargada@acm.test')->firstOrFail();
        $this->assertSame($e->id, $u->encargado_id);
        $this->assertNull($u->docente_id);
        $this->assertTrue($u->debe_cambiar_contrasena);
        $this->assertTrue($u->activo);
        $this->assertSame([Rol::Encargado], $u->listaRoles());
        $this->assertTrue(Hash::check(session('clave_temporal')['clave'], $u->contrasena_hash));

        // Segunda vez: no crea otra.
        $this->post("/encargados/{$e->id}/cuenta")->assertSessionHas('aviso');
        $this->assertSame(1, Usuario::where('encargado_id', $e->id)->count());

        $this->get("/encargados/{$e->id}")->assertOk()->assertSee('Restablecer clave');
    }

    public function test_cuenta_exige_correo_y_no_roba_cuentas_ajenas(): void
    {
        $this->actingAs($this->admin());
        $sinCorreo = Encargado::factory()->create(['correo' => null]);
        $this->post("/encargados/{$sinCorreo->id}/cuenta")->assertSessionHas('aviso');
        $this->assertSame(0, Usuario::where('encargado_id', $sinCorreo->id)->count());

        $otro = Encargado::factory()->conUsuario()->create();
        $correoAjeno = Usuario::where('encargado_id', $otro->id)->value('correo');
        $e = Encargado::factory()->create(['correo' => $correoAjeno]);
        $this->post("/encargados/{$e->id}/cuenta")->assertSessionHas('aviso');
        $this->assertSame(0, Usuario::where('encargado_id', $e->id)->count());
    }

    public function test_vincula_una_cuenta_existente_sin_encargado(): void
    {
        $this->actingAs($this->admin());
        $u = Usuario::factory()->conRol(Rol::Caja)->create(['correo' => 'caja.madre@acm.test']);
        $e = Encargado::factory()->create(['correo' => 'caja.madre@acm.test']);

        $this->post("/encargados/{$e->id}/cuenta")->assertSessionHas('ok')->assertSessionMissing('clave_temporal');

        $u->refresh();
        $this->assertSame($e->id, $u->encargado_id);
        $this->assertTrue($u->tieneRol(Rol::Caja));
        $this->assertTrue($u->tieneRol(Rol::Encargado));
    }

    public function test_vincular_en_ventana_modal(): void
    {
        $this->actingAs($this->admin());
        $alumno = Alumno::factory()->create(['nombres' => 'Hija', 'apellidos' => 'Modal Inventada']);
        $e = Encargado::factory()->create(['nombres' => 'Tutora', 'apellidos' => 'Modal Inventada']);

        // Las dos fichas traen la ventana y el botón que la abre.
        $this->get("/encargados/{$e->id}")->assertOk()->assertSee('data-modal-abrir="vincular"', false)->assertSee('<dialog id="vincular"', false)->assertSee('Vincular alumno');
        $this->get("/alumnos/{$alumno->id}")->assertOk()->assertSee('data-modal-abrir="vincular"', false)->assertSee('Vincular encargado');

        // El buscador de la ventana recibe solo la lista (sin el layout), con botones para elegir.
        $this->get("/encargados/{$e->id}/vincular?q=Modal Inv&parcial=1")->assertOk()
            ->assertSee('data-vincular-elegir', false)->assertSee('Modal Inventada')->assertDontSee('<html', false);
        $this->get("/encargados/{$e->id}/vincular?q=x&parcial=1")->assertOk()->assertSee('Escribe el nombre');

        // Error (sin parentesco): vuelve a la ficha con la ventana abierta y la persona elegida.
        $this->followingRedirects()->from("/encargados/{$e->id}")
            ->post('/vinculos', ['_modal' => 'vincular', '_nombre' => 'Hija Modal Inventada', '_detalle' => 'AL', 'alumno_id' => $alumno->id, 'encargado_id' => $e->id, 'volver' => 'encargado'])
            ->assertOk()->assertSee('data-abrir-al-cargar', false)->assertSee('Hija Modal Inventada');

        $this->post('/vinculos', ['_modal' => 'vincular', 'alumno_id' => $alumno->id, 'encargado_id' => $e->id, 'parentesco' => 'madre', 'acceso_en_linea' => 1, 'volver' => 'encargado'])
            ->assertRedirect("/encargados/{$e->id}")->assertSessionHas('ok');
        $this->assertDatabaseHas('alumno_encargados', ['alumno_id' => $alumno->id, 'encargado_id' => $e->id, 'parentesco' => 'madre']);
    }

    public function test_editar_vinculo_en_ventana_modal(): void
    {
        $this->actingAs($this->admin());
        $alumno = Alumno::factory()->create(['nombres' => 'Hija', 'apellidos' => 'Edita Inventada']);
        $e = Encargado::factory()->create(['nombres' => 'Tutora', 'apellidos' => 'Edita Inventada']);
        $alumno->encargados()->attach($e->id, ['parentesco' => 'tía', 'es_principal' => false, 'acceso_en_linea' => true]);
        $accion = route('vinculos.update', [$alumno, $e]);

        // El botón Editar trae la ruta y los valores; la ventana está en las dos fichas.
        foreach (["/encargados/{$e->id}", "/alumnos/{$alumno->id}"] as $url) {
            $this->get($url)->assertOk()->assertSee('<dialog id="editar-vinculo"', false)
                ->assertSee('data-editar-vinculo', false)->assertSee('data-parentesco="tía"', false)->assertSee($accion, false);
        }

        // Error: vuelve con la ventana abierta y la ruta del vínculo.
        $this->followingRedirects()->from("/encargados/{$e->id}")
            ->put($accion, ['_modal' => 'editar-vinculo', '_accion' => $accion, '_titulo' => 'Tutora · Hija', 'parentesco' => '', 'volver' => 'encargado'])
            ->assertOk()->assertSee('data-abrir-al-cargar', false)->assertSee('action="'.$accion.'"', false);

        $this->put($accion, ['_modal' => 'editar-vinculo', 'parentesco' => 'madre', 'es_principal' => 1, 'acceso_en_linea' => 0, 'volver' => 'encargado'])
            ->assertRedirect("/encargados/{$e->id}")->assertSessionHas('ok');
        $this->assertDatabaseHas('alumno_encargados', ['alumno_id' => $alumno->id, 'encargado_id' => $e->id, 'parentesco' => 'madre', 'es_principal' => 1, 'acceso_en_linea' => 0]);
    }
}