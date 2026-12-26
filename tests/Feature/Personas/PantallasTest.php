<?php

namespace Tests\Feature\Personas;

use App\Models\Alumno;
use App\Models\Docente;
use App\Models\Encargado;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Todas las pantallas del módulo se dibujan y el menú muestra sus ítems. */
class PantallasTest extends TestCase
{
    use DatabaseTransactions;

    public function test_formularios_y_menu(): void
    {
        $this->actingAs($this->admin());
        $alumno = Alumno::factory()->create();
        $encargado = Encargado::factory()->conUsuario()->create();
        $docente = Docente::factory()->retirado()->conUsuario()->create();

        $this->get('/alumnos/nuevo')->assertOk()->assertSee('Registrar alumno');
        $this->get("/alumnos/{$alumno->id}/editar")->assertOk()->assertSee('Guardar cambios');
        $this->get('/encargados/nuevo')->assertOk();
        $this->get("/encargados/{$encargado->id}/editar")->assertOk();
        $this->get("/encargados/{$encargado->id}")->assertOk()->assertSee('Restablecer clave');
        $this->get('/docentes/nuevo')->assertOk();
        $this->get("/docentes/{$docente->id}/editar")->assertOk()->assertSee('Salida registrada el');
        $this->get("/docentes/{$docente->id}")->assertOk()->assertSee('Reincorporar');

        $this->get('/panel')->assertOk()
            ->assertSee(route('alumnos.index'))
            ->assertSee(route('encargados.index'))
            ->assertSee(route('docentes.index'));
    }
}
