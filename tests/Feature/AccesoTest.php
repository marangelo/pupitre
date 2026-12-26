<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccesoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sin_sesion_redirige_al_login(): void
    {
        $this->get('/panel')->assertRedirect('/login');
        $this->get('/usuarios')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Iniciar sesión');
    }

    public function test_inicia_sesion_con_correo_y_registra_el_acceso(): void
    {
        $u = Usuario::factory()->conRol(Rol::Caja)->create(['correo' => 'caja@acm.test']);

        $this->post('/login', ['correo' => 'caja@acm.test', 'contrasena' => 'clave-de-prueba'])
            ->assertRedirect('/panel');

        $this->assertAuthenticatedAs($u);
        $this->assertNotNull($u->fresh()->ultimo_acceso);
        $this->get('/panel')->assertOk()->assertSee($u->nombre);
    }

    public function test_si_la_pagina_guardada_es_la_landing_va_al_panel(): void
    {
        Usuario::factory()->conRol(Rol::Caja)->create(['correo' => 'caja@acm.test']);

        $this->withSession(['url.intended' => url('/')])
            ->post('/login', ['correo' => 'caja@acm.test', 'contrasena' => 'clave-de-prueba'])
            ->assertRedirect('/panel');
    }

    public function test_vuelve_a_la_pagina_protegida_que_se_intento_abrir(): void
    {
        $this->admin(['correo' => 'jefa@acm.test']);

        $this->get('/usuarios')->assertRedirect('/login');
        $this->post('/login', ['correo' => 'jefa@acm.test', 'contrasena' => 'clave-de-prueba'])
            ->assertRedirect(url('/usuarios'));
    }

    public function test_clave_incorrecta_no_entra(): void
    {
        Usuario::factory()->create(['correo' => 'a@acm.test']);

        $this->from('/login')->post('/login', ['correo' => 'a@acm.test', 'contrasena' => 'otra'])
            ->assertRedirect('/login')->assertSessionHasErrors('correo');
        $this->assertGuest();
    }

    public function test_usuario_inactivo_no_entra_con_el_mismo_mensaje(): void
    {
        Usuario::factory()->inactivo()->create(['correo' => 'b@acm.test']);

        $this->post('/login', ['correo' => 'b@acm.test', 'contrasena' => 'clave-de-prueba'])
            ->assertSessionHasErrors(['correo' => 'El correo o la contraseña no son correctos.']);
        $this->assertGuest();
    }

    public function test_si_lo_desactivan_con_la_sesion_abierta_lo_saca(): void
    {
        $u = Usuario::factory()->create();
        $this->actingAs($u);
        $u->forceFill(['activo' => false])->save();

        $this->get('/panel')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_con_clave_temporal_solo_puede_cambiarla(): void
    {
        $u = Usuario::factory()->conClaveTemporal()->create(['correo' => 'c@acm.test']);

        $this->post('/login', ['correo' => 'c@acm.test', 'contrasena' => 'clave-de-prueba'])
            ->assertRedirect('/contrasena');
        $this->get('/panel')->assertRedirect('/contrasena');
        // La primera vez no se pide la contraseña temporal.
        $this->get('/contrasena')->assertOk()->assertSee('Crea tu contraseña')->assertDontSee('name="actual"', false)->assertSee('data-clave-ver', false);
        $this->put('/contrasena', ['nueva' => 'clave-de-prueba', 'nueva_confirmation' => 'clave-de-prueba'])
            ->assertSessionHasErrors(['nueva' => 'La nueva contraseña debe ser distinta de la temporal.']);

        $this->put('/contrasena', ['nueva' => 'NuevaClave1', 'nueva_confirmation' => 'NuevaClave1'])
            ->assertRedirect('/panel');

        $u->refresh();
        $this->assertFalse($u->debe_cambiar_contrasena);
        $this->assertTrue(Hash::check('NuevaClave1', $u->contrasena_hash));
        $this->get('/panel')->assertOk();
    }

    public function test_la_nueva_clave_se_valida(): void
    {
        $this->actingAs(Usuario::factory()->create());

        // Cambio normal (no la primera vez): sí pide la actual.
        $this->get('/contrasena')->assertOk()->assertSee('name="actual"', false);
        $this->put('/contrasena', ['nueva' => 'NuevaClave1', 'nueva_confirmation' => 'NuevaClave1'])->assertSessionHasErrors('actual');
        $this->put('/contrasena', ['actual' => 'mal', 'nueva' => 'corta', 'nueva_confirmation' => 'otra'])
            ->assertSessionHasErrors(['actual', 'nueva']);
        $this->put('/contrasena', ['actual' => 'clave-de-prueba', 'nueva' => 'clave-de-prueba', 'nueva_confirmation' => 'clave-de-prueba'])
            ->assertSessionHasErrors('nueva');
    }

    public function test_cerrar_sesion(): void
    {
        $this->actingAs(Usuario::factory()->create());

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_el_menu_muestra_usuarios_solo_al_administrador(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create());
        $this->get('/panel')->assertOk()->assertDontSee('href="'.route('usuarios.index').'"', false);

        $this->actingAs($this->admin());
        $this->get('/panel')->assertOk()->assertSee('href="'.route('usuarios.index').'"', false);
    }
}
