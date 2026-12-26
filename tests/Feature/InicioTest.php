<?php

namespace Tests\Feature;

use App\Enums\Rol;
use App\Models\Encargado;
use App\Models\PagoDetalle;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InicioTest extends TestCase
{
    use DatabaseTransactions;

    public function test_el_administrador_ve_el_resumen_y_los_primeros_pasos(): void
    {
        $this->actingAs($this->admin())->get('/panel')
            ->assertOk()
            ->assertSee('Alumnos matriculados')
            ->assertSee('Primeros pasos')
            ->assertSee('Caja de hoy');
    }

    public function test_caja_ve_lo_cobrado_hoy_sin_contar_anulados(): void
    {
        $vigente = PagoDetalle::factory()->create(['monto_aplicado' => 150]);
        $vigente->pago->update(['fecha_pago' => today()]);
        $anulado = PagoDetalle::factory()->create(['monto_aplicado' => 999]);
        $anulado->pago->forceFill(['fecha_pago' => today(), 'anulado' => true])->save();

        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create())->get('/panel')
            ->assertOk()
            ->assertSee('Caja de hoy')
            ->assertSee(dinero(150))
            ->assertDontSee(dinero(999))
            ->assertDontSee('Primeros pasos');
    }

    public function test_el_docente_sin_ficha_ve_el_aviso(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Docente)->create())->get('/panel')
            ->assertOk()
            ->assertSee('no está vinculada a una ficha de docente');
    }

    public function test_el_encargado_va_directo_a_mis_hijos(): void
    {
        if (! Route::has('portal.index')) {
            $this->markTestSkipped('El portal aún no existe.');
        }
        $encargado = Encargado::factory()->conUsuario()->create();

        $this->actingAs($encargado->usuario)->get('/panel')->assertRedirect(route('portal.index'));
    }
}
