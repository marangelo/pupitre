<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsuariosListadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_carga(): void
    {
        $this->get('/')->assertOk()->assertSee('Componentes');
    }

    public function test_lista_busca_y_filtra_usuarios(): void
    {
        User::factory()->create(['name' => 'Ana Pérez', 'email' => 'ana@acm.local']);
        User::factory()->unverified()->create(['name' => 'Luis Gómez', 'email' => 'luis@acm.local']);

        $this->get('/usuarios')->assertOk()->assertSee('Ana Pérez')->assertSee('Luis Gómez');

        $this->get('/usuarios/buscar?q=ana')->assertOk()->assertSee('Ana Pérez')->assertDontSee('Luis Gómez');

        $this->get('/usuarios/buscar?f=pendientes')->assertOk()->assertSee('Luis Gómez')->assertDontSee('Ana Pérez');
    }

    public function test_ordena_solo_por_columnas_permitidas(): void
    {
        User::factory()->create(['name' => 'Zoe']);
        User::factory()->create(['name' => 'Abel']);

        $this->get('/usuarios/buscar?o=nombre&d=asc')->assertOk()->assertSeeInOrder(['Abel', 'Zoe']);
        $this->get('/usuarios/buscar?o=password')->assertOk();
    }

    public function test_elimina_un_usuario(): void
    {
        $u = User::factory()->create();

        $this->from('/usuarios')->delete("/usuarios/{$u->id}")->assertRedirect('/usuarios');
        $this->assertModelMissing($u);
    }
}
