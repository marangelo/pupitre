<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use DatabaseTransactions;

    public function test_solo_el_administrador_entra(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create());

        $this->get('/usuarios')->assertForbidden();
        $this->post('/usuarios', [])->assertForbidden();
    }

    public function test_lista_busca_y_filtra(): void
    {
        $this->actingAs($this->admin(['nombre' => 'Admin Uno']));
        Usuario::factory()->create(['nombre' => 'Ana Pérez', 'correo' => 'ana@acm.test']);
        Usuario::factory()->inactivo()->create(['nombre' => 'Luis Gómez']);

        $this->get('/usuarios')->assertOk()->assertSee('Ana Pérez')->assertSee('Luis Gómez');
        $this->get('/usuarios/buscar?q=ana@')->assertOk()->assertSee('Ana Pérez')->assertDontSee('Luis Gómez');
        $this->get('/usuarios/buscar?f=inactivos')->assertOk()->assertSee('Luis Gómez')->assertDontSee('Ana Pérez');
        $this->get('/usuarios/buscar?o=nombre&d=desc')->assertOk()->assertSeeInOrder(['Luis Gómez', 'Ana Pérez', 'Admin Uno']);
        $this->get('/usuarios/buscar?o=contrasena_hash')->assertOk();
    }

    public function test_crea_un_usuario_con_clave_temporal(): void
    {
        $this->actingAs($this->admin());

        $this->post('/usuarios', ['nombre' => ' Rosa Caja ', 'correo' => 'Rosa@ACM.test', 'roles' => ['caja']])
            ->assertRedirect('/usuarios')
            ->assertSessionHas('clave_temporal');

        $u = Usuario::where('correo', 'rosa@acm.test')->firstOrFail();
        $this->assertSame('Rosa Caja', $u->nombre);
        $this->assertTrue($u->debe_cambiar_contrasena);
        $this->assertTrue($u->tieneRol(Rol::Caja));
        $this->assertTrue(Hash::check(session('clave_temporal')['clave'], $u->contrasena_hash));
    }

    public function test_no_asigna_docente_ni_encargado_desde_aqui(): void
    {
        $this->actingAs($this->admin());

        $this->post('/usuarios', ['nombre' => 'X', 'correo' => 'x@acm.test', 'roles' => ['docente']])
            ->assertSessionHasErrors('roles.0');
        $this->post('/usuarios', ['nombre' => 'X', 'correo' => 'x@acm.test', 'roles' => []])
            ->assertSessionHasErrors('roles');
    }

    public function test_correo_repetido(): void
    {
        $this->actingAs($this->admin());
        Usuario::factory()->create(['correo' => 'dup@acm.test']);

        $this->post('/usuarios', ['nombre' => 'X', 'correo' => 'dup@acm.test', 'roles' => ['caja']])
            ->assertSessionHasErrors(['correo' => 'Ya hay un usuario con ese correo.']);
    }

    public function test_editar_conserva_roles_de_docente(): void
    {
        $this->actingAs($this->admin());
        $u = Usuario::factory()->conRol(Rol::Docente, Rol::Caja)->create();

        $this->put("/usuarios/{$u->id}", ['nombre' => 'Nuevo Nombre', 'correo' => $u->correo, 'roles' => ['administrador']])
            ->assertRedirect('/usuarios');

        $u->refresh();
        $this->assertSame('Nuevo Nombre', $u->nombre);
        $this->assertTrue($u->tieneRol(Rol::Docente));
        $this->assertTrue($u->tieneRol(Rol::Administrador));
        $this->assertFalse($u->tieneRol(Rol::Caja));
    }

    public function test_no_puede_quitarse_el_rol_de_administrador(): void
    {
        $yo = $this->admin();
        $this->actingAs($yo);

        $this->put("/usuarios/{$yo->id}", ['nombre' => $yo->nombre, 'correo' => $yo->correo, 'roles' => ['caja']])
            ->assertSessionHasErrors('roles');
        $this->assertTrue($yo->fresh()->tieneRol(Rol::Administrador));
    }

    public function test_restablece_la_clave(): void
    {
        $this->actingAs($this->admin());
        $u = Usuario::factory()->create();
        $hashAnterior = $u->contrasena_hash;

        $this->from('/usuarios')->post("/usuarios/{$u->id}/restablecer")
            ->assertRedirect('/usuarios')->assertSessionHas('clave_temporal');

        $u->refresh();
        $this->assertNotSame($hashAnterior, $u->contrasena_hash);
        $this->assertTrue($u->debe_cambiar_contrasena);
        $this->assertTrue(Hash::check(session('clave_temporal')['clave'], $u->contrasena_hash));
    }

    public function test_no_restablece_ni_desactiva_su_propia_cuenta(): void
    {
        $yo = $this->admin();
        $this->actingAs($yo);

        $this->post("/usuarios/{$yo->id}/restablecer")->assertSessionHas('aviso');
        $this->patch("/usuarios/{$yo->id}/estado", ['activo' => 0])->assertSessionHas('aviso');
        $this->assertTrue($yo->fresh()->activo);
    }

    public function test_desactiva_y_activa_sin_borrar(): void
    {
        $this->actingAs($this->admin());
        $u = Usuario::factory()->create();

        $this->patch("/usuarios/{$u->id}/estado", ['activo' => 0]);
        $this->assertFalse($u->fresh()->activo);

        $this->patch("/usuarios/{$u->id}/estado", ['activo' => 1]);
        $this->assertTrue($u->fresh()->activo);
    }
}
