<?php

namespace Tests\Feature\Academico;

use App\Enums\Rol;
use App\Models\ComponenteNota;
use App\Models\Corte;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\Semestre;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PeriodosTest extends TestCase
{
    use DatabaseTransactions;

    /** Fechas válidas para un año 2091 (feb-nov). */
    private function calendario(array $cambios = []): array
    {
        return array_replace_recursive([
            'semestres' => [
                1 => ['fecha_inicio' => '2091-02-01', 'fecha_fin' => '2091-06-30'],
                2 => ['fecha_inicio' => '2091-07-15', 'fecha_fin' => '2091-11-30'],
            ],
            'cortes' => [
                1 => ['fecha_inicio' => '2091-02-01', 'fecha_fin' => '2091-04-15'],
                2 => ['fecha_inicio' => '2091-04-16', 'fecha_fin' => '2091-06-30'],
                3 => ['fecha_inicio' => '2091-07-15', 'fecha_fin' => '2091-09-15'],
                4 => ['fecha_inicio' => '2091-09-16', 'fecha_fin' => '2091-11-30'],
            ],
        ], $cambios);
    }

    public function test_sin_rol_administrador_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create());
        $periodo = PeriodoLectivo::factory()->create();

        $this->get('/anios')->assertForbidden();
        $this->get("/anios/{$periodo->id}")->assertForbidden();
        $this->post('/anios', [])->assertForbidden();
        $this->post("/anios/{$periodo->id}/estructura", [])->assertForbidden();
        $this->put("/anios/{$periodo->id}/componentes", [])->assertForbidden();
    }

    public function test_lista_y_busca(): void
    {
        $this->actingAs($this->admin());
        PeriodoLectivo::factory()->anio(2091)->create();
        PeriodoLectivo::factory()->anio(2092)->create();

        $this->get('/anios')->assertOk()->assertSee('2091')->assertSee('2092');
        $this->get('/anios/buscar?q=2092')->assertOk()->assertSee('2092')->assertDontSee('>2091<', false);
        $this->get('/anios/buscar?f=proximos&o=nombre&d=desc')->assertOk()->assertSeeInOrder(['2092', '2091']);
    }

    public function test_crea_edita_y_elimina_un_anio(): void
    {
        $this->actingAs($this->admin());
        $this->get('/anios/nuevo')->assertOk();

        $this->post('/anios', ['nombre' => ' 2091 ', 'fecha_inicio' => '2091-02-01', 'fecha_fin' => '2091-11-30', 'nota_minima' => 60])
            ->assertSessionHasNoErrors();
        $periodo = PeriodoLectivo::where('nombre', '2091')->firstOrFail();
        $this->assertSame('60.00', $periodo->nota_minima);

        $this->get("/anios/{$periodo->id}")->assertOk()->assertSee('Crear estructura del año')->assertSee('Por confirmar');
        $this->get("/anios/{$periodo->id}/editar")->assertOk();

        $this->put("/anios/{$periodo->id}", ['nombre' => '2091', 'fecha_inicio' => '2091-02-03', 'fecha_fin' => '2091-11-28', 'nota_minima' => 65])
            ->assertRedirect("/anios/{$periodo->id}");
        $this->assertSame('65.00', $periodo->fresh()->nota_minima);

        $this->delete("/anios/{$periodo->id}")->assertRedirect('/anios');
        $this->assertModelMissing($periodo);
    }

    public function test_valida_el_anio(): void
    {
        $this->actingAs($this->admin());
        PeriodoLectivo::factory()->anio(2091)->create();

        $this->post('/anios', ['nombre' => '2091', 'fecha_inicio' => '2092-11-30', 'fecha_fin' => '2092-02-01', 'nota_minima' => 120])
            ->assertSessionHasErrors(['nombre' => 'Ya existe un año lectivo con ese nombre.', 'fecha_fin', 'nota_minima']);
    }

    public function test_no_elimina_un_anio_con_secciones(): void
    {
        $this->actingAs($this->admin());
        $seccion = Seccion::factory()->create();

        $this->delete("/anios/{$seccion->periodo_id}")->assertSessionHas('aviso');
        $this->assertModelExists($seccion->periodo);
    }

    public function test_asistente_crea_semestres_cortes_y_componentes(): void
    {
        $this->actingAs($this->admin());
        $periodo = PeriodoLectivo::factory()->anio(2091)->create();

        $this->post("/anios/{$periodo->id}/estructura", $this->calendario([
            'componentes' => [['nombre' => 'Acumulativo', 'porcentaje' => 70], ['nombre' => 'Examen', 'porcentaje' => 30], ['nombre' => '', 'porcentaje' => '']],
        ]))->assertRedirect("/anios/{$periodo->id}")->assertSessionHasNoErrors();

        $semestres = Semestre::where('periodo_id', $periodo->id)->orderBy('numero')->get();
        $this->assertSame([1, 2], $semestres->pluck('numero')->all());
        $cortes = Corte::whereIn('semestre_id', $semestres->pluck('id'))->orderBy('numero')->get();
        $this->assertSame([1, 2, 3, 4], $cortes->pluck('numero')->all());
        $this->assertSame([$semestres[0]->id, $semestres[0]->id, $semestres[1]->id, $semestres[1]->id], $cortes->pluck('semestre_id')->all());
        $this->assertFalse($cortes->contains('cerrado', true));
        $this->assertSame(['Acumulativo' => '70.00', 'Examen' => '30.00'], ComponenteNota::where('periodo_id', $periodo->id)->orderBy('nombre')->pluck('porcentaje', 'nombre')->all());

        // La ficha ya muestra el calendario con el estado de los cortes.
        $this->get("/anios/{$periodo->id}")->assertOk()->assertSee('Semestres y cortes')->assertSee('Abierto');

        // Una segunda vez no duplica.
        $this->post("/anios/{$periodo->id}/estructura", $this->calendario())->assertSessionHasErrors('semestres');
        $this->assertSame(2, Semestre::where('periodo_id', $periodo->id)->count());
    }

    public function test_corte_fuera_de_su_semestre(): void
    {
        $this->actingAs($this->admin());
        $periodo = PeriodoLectivo::factory()->anio(2091)->create();

        $this->post("/anios/{$periodo->id}/estructura", $this->calendario([
            'cortes' => [2 => ['fecha_fin' => '2091-07-20']],
            'componentes' => [['nombre' => 'Acumulativo', 'porcentaje' => 70], ['nombre' => 'Examen', 'porcentaje' => 30]],
        ]))->assertSessionHasErrors(['cortes.2.fecha_inicio' => 'El corte 2 debe caer dentro del semestre I (01/02/2091 a 30/06/2091).']);

        $this->assertSame(0, Semestre::where('periodo_id', $periodo->id)->count());
    }

    public function test_fechas_invertidas_y_semestre_fuera_del_anio(): void
    {
        $this->actingAs($this->admin());
        $periodo = PeriodoLectivo::factory()->anio(2091)->create();
        $comp = ['componentes' => [['nombre' => 'Acumulativo', 'porcentaje' => 70], ['nombre' => 'Examen', 'porcentaje' => 30]]];

        $this->post("/anios/{$periodo->id}/estructura", $this->calendario(['cortes' => [3 => ['fecha_inicio' => '2091-09-20', 'fecha_fin' => '2091-09-01']]] + $comp))
            ->assertSessionHasErrors(['cortes.3.fecha_fin' => 'El fin del corte 3 no puede ser anterior a su inicio.']);

        $this->post("/anios/{$periodo->id}/estructura", $this->calendario(['semestres' => [2 => ['fecha_fin' => '2091-12-20']]] + $comp))
            ->assertSessionHasErrors('semestres.2.fecha_inicio');
    }

    public function test_componentes_que_no_suman_100(): void
    {
        $this->actingAs($this->admin());
        $periodo = PeriodoLectivo::factory()->anio(2091)->create();

        $this->post("/anios/{$periodo->id}/estructura", $this->calendario([
            'componentes' => [['nombre' => 'Acumulativo', 'porcentaje' => 70], ['nombre' => 'Examen', 'porcentaje' => 20]],
        ]))->assertSessionHasErrors(['componentes' => 'Los porcentajes deben sumar 100; ahora suman 90.']);

        $this->put("/anios/{$periodo->id}/componentes", ['componentes' => [['nombre' => 'Acumulativo', 'porcentaje' => 0], ['nombre' => 'Examen', 'porcentaje' => 100]]])
            ->assertSessionHasErrors('componentes.0.porcentaje');
        $this->put("/anios/{$periodo->id}/componentes", ['componentes' => [['nombre' => 'Examen', 'porcentaje' => 50], ['nombre' => 'examen', 'porcentaje' => 50]]])
            ->assertSessionHasErrors('componentes.1.nombre');
        $this->assertSame(0, ComponenteNota::where('periodo_id', $periodo->id)->count());
    }

    public function test_cambia_componentes_y_calendario(): void
    {
        $this->actingAs($this->admin());
        $periodo = PeriodoLectivo::factory()->anio(2091)->create();
        $acu = ComponenteNota::factory()->acumulativo()->create(['periodo_id' => $periodo->id]);
        $exa = ComponenteNota::factory()->examen()->create(['periodo_id' => $periodo->id]);

        // Se intercambian los porcentajes, se renombra uno y se agrega otro.
        $this->put("/anios/{$periodo->id}/componentes", ['componentes' => [
            ['id' => $acu->id, 'nombre' => 'Examen', 'porcentaje' => 30],
            ['id' => $exa->id, 'nombre' => 'Acumulativo', 'porcentaje' => 60],
            ['nombre' => 'Proyecto', 'porcentaje' => 10],
        ]])->assertSessionHasNoErrors();
        $this->assertSame(['Acumulativo' => '60.00', 'Examen' => '30.00', 'Proyecto' => '10.00'], ComponenteNota::where('periodo_id', $periodo->id)->orderBy('nombre')->pluck('porcentaje', 'nombre')->all());

        // Quitar uno.
        $this->put("/anios/{$periodo->id}/componentes", ['componentes' => [['id' => $acu->id, 'nombre' => 'Examen', 'porcentaje' => 30], ['id' => $exa->id, 'nombre' => 'Acumulativo', 'porcentaje' => 70]]])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, ComponenteNota::where('periodo_id', $periodo->id)->count());

        // Calendario.
        $this->post("/anios/{$periodo->id}/estructura", $this->calendario())->assertSessionHasNoErrors();
        $this->put("/anios/{$periodo->id}/calendario", $this->calendario(['cortes' => [1 => ['fecha_fin' => '2091-04-10'], 2 => ['fecha_inicio' => '2091-04-11']]]))
            ->assertSessionHasNoErrors();
        $c1 = Corte::whereHas('semestre', fn ($s) => $s->where('periodo_id', $periodo->id))->where('numero', 1)->firstOrFail();
        $this->assertSame('2091-04-10', $c1->fecha_fin->toDateString());

        // El año ya no puede terminar antes que el semestre II.
        $this->put("/anios/{$periodo->id}", ['nombre' => '2091', 'fecha_inicio' => '2091-02-01', 'fecha_fin' => '2091-10-01', 'nota_minima' => 60])
            ->assertSessionHasErrors('fecha_fin');
    }
}
