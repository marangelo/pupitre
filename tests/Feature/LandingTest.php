<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_la_landing_se_ve_sin_sesion(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Academia Cristiana Maranatha')
            ->assertSee('Preescolar')
            ->assertSee('Primaria')
            ->assertSee('Secundaria')
            ->assertSee('7mo, 8vo y 9no')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('Acceder');
    }

    public function test_los_datos_sin_confirmar_se_marcan(): void
    {
        config(['landing.contacto.direccion' => null]);

        $this->get('/')->assertOk()->assertSee('Por confirmar');
    }

    public function test_los_enlaces_de_contacto_salen_de_la_configuracion(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('tel:+'.config('landing.contacto.telefono_e164'), false)
            ->assertSee('https://wa.me/'.config('landing.contacto.whatsapp'), false)
            ->assertSee(config('landing.contacto.facebook'), false);
    }

    public function test_con_sesion_tambien_se_ve(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Academia Cristiana Maranatha')
            ->assertSee('href="'.route('inicio').'"', false);
    }
}
