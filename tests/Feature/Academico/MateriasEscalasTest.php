<?php

namespace Tests\Feature\Academico;

use App\Enums\Rol;
use App\Models\Escala;
use App\Models\Grado;
use App\Models\Materia;
use App\Models\Usuario;
use App\Servicios\Academico\RangosEscala;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MateriasEscalasTest extends TestCase
{
    use DatabaseTransactions;

    private function nivelesColegio(string $tercero = 'AE'): array
    {
        return [
            ['codigo' => 'AA', 'nombre' => 'Aprendizaje Avanzado', 'minimo' => 90, 'maximo' => 100],
            ['codigo' => 'AS', 'nombre' => 'Aprendizaje Satisfactorio', 'minimo' => 76, 'maximo' => 89],
            ['codigo' => $tercero, 'nombre' => 'Aprendizaje Elemental', 'minimo' => 60, 'maximo' => 75],
            ['codigo' => 'AI', 'nombre' => 'Aprendizaje Inicial', 'minimo' => 0, 'maximo' => 59],
        ];
    }

    public function test_sin_rol_administrador_recibe_403(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create());

        $this->get('/materias')->assertForbidden();
        $this->post('/escalas', [])->assertForbidden();
        $this->post('/escalas/colegio')->assertForbidden();
    }

    public function test_crea_las_escalas_del_colegio(): void
    {
        $this->actingAs($this->admin());
        Escala::whereIn('nombre', array_keys(config('academico.escalas_colegio')))->get()->each(function (Escala $e) {
            $e->niveles()->delete();
            $e->delete();
        });

        $this->get('/materias')->assertOk()->assertSee('Crear escalas del colegio');
        $this->post('/escalas/colegio')->assertRedirect('/materias')->assertSessionHas('ok');

        $clases = Escala::where('nombre', 'Escala de Calificaciones')->firstOrFail()->load('niveles');
        $dpc = Escala::where('nombre', 'Desempeño Personal y Ciudadano')->firstOrFail()->load('niveles');
        $this->assertSame('AE', $clases->nivelPara(75)?->codigo);
        $this->assertSame('AF', $dpc->nivelPara(60)?->codigo);
        $this->assertSame('AI', $dpc->nivelPara(59)?->codigo);
        $this->assertSame('AA', $clases->nivelPara(90)?->codigo);
        $this->assertSame('AS', $clases->nivelPara(89)?->codigo);

        // Una segunda vez no duplica.
        $this->post('/escalas/colegio')->assertSessionHas('aviso');
        $this->assertSame(1, Escala::where('nombre', 'Escala de Calificaciones')->count());
    }

    public function test_crea_y_edita_una_escala(): void
    {
        $this->actingAs($this->admin());
        $this->get('/escalas/nueva')->assertOk();

        $this->post('/escalas', ['nombre' => 'Escala Prueba', 'niveles' => [...$this->nivelesColegio(), ['codigo' => '', 'nombre' => '', 'minimo' => '', 'maximo' => '']]])
            ->assertRedirect('/materias')->assertSessionHasNoErrors();
        $escala = Escala::where('nombre', 'Escala Prueba')->firstOrFail();
        $this->assertSame(4, $escala->niveles()->count());

        $this->get("/escalas/{$escala->id}/editar")->assertOk()->assertSee('Aprendizaje Avanzado');
        $this->put("/escalas/{$escala->id}", ['nombre' => 'Escala Prueba', 'niveles' => [
            ['codigo' => 'ap', 'nombre' => 'Aprobado', 'minimo' => 60, 'maximo' => 100],
            ['codigo' => 'RE', 'nombre' => 'Reprobado', 'minimo' => 0, 'maximo' => 59],
        ]])->assertSessionHasNoErrors();
        $this->assertSame(['AP', 'RE'], $escala->niveles()->orderByDesc('minimo')->pluck('codigo')->all());
    }

    public function test_rango_con_hueco_o_cruce(): void
    {
        $this->actingAs($this->admin());
        $niveles = $this->nivelesColegio();

        $hueco = $niveles;
        $hueco[1]['maximo'] = 85; // 86-89 sin nivel
        $this->post('/escalas', ['nombre' => 'Escala Hueco', 'niveles' => $hueco])
            ->assertSessionHasErrors(['niveles' => 'Hay un hueco: ninguna nota de 86 a 89 tiene nivel.']);

        $cruce = $niveles;
        $cruce[2]['maximo'] = 80; // 76-80 en dos niveles
        $this->post('/escalas', ['nombre' => 'Escala Cruce', 'niveles' => $cruce])
            ->assertSessionHasErrors(['niveles' => 'Los niveles AE y AS se cruzan (de 76 a 80).']);

        $corta = array_slice($niveles, 1); // no llega a 100
        $this->post('/escalas', ['nombre' => 'Escala Corta', 'niveles' => $corta])
            ->assertSessionHasErrors(['niveles' => 'Falta un nivel para las notas de 90 a 100.']);

        $invertida = $niveles;
        $invertida[0]['minimo'] = 101;
        $this->post('/escalas', ['nombre' => 'Escala Mala', 'niveles' => $invertida])->assertSessionHasErrors('niveles.0.minimo');

        $this->assertSame(0, Escala::whereIn('nombre', ['Escala Hueco', 'Escala Cruce', 'Escala Corta', 'Escala Mala'])->count());
    }

    public function test_rangos_escala_servicio(): void
    {
        $r = new RangosEscala;
        $this->assertSame([], $r->problemas($this->nivelesColegio()));
        $this->assertSame(['Falta un nivel para las notas de 0 a 9.'], $r->problemas([['codigo' => 'A', 'minimo' => 10, 'maximo' => 100]]));
        $this->assertSame(['La escala necesita al menos un nivel.'], $r->problemas([]));
    }

    public function test_crud_de_materias(): void
    {
        $this->actingAs($this->admin());
        $escala = Escala::factory()->create();
        $this->get('/materias/nueva')->assertOk();

        $this->post('/materias', ['codigo' => ' mat-prueba ', 'nombre' => 'Matemática Prueba', 'escala_id' => $escala->id, 'orden_boletin' => 10])
            ->assertRedirect('/materias')->assertSessionHasNoErrors();
        $materia = Materia::where('codigo', 'MAT-PRUEBA')->firstOrFail();

        $this->get('/materias')->assertOk()->assertSee('Matemática Prueba');
        $this->get('/materias/buscar?q=MAT-PRUEBA&f=sin_plan')->assertOk()->assertSee('Matemática Prueba');
        $this->get("/materias/{$materia->id}/editar")->assertOk();

        $this->post('/materias', ['codigo' => 'MAT-PRUEBA', 'nombre' => 'Otra', 'escala_id' => '', 'orden_boletin' => 0])
            ->assertSessionHasErrors(['codigo' => 'Ya existe una materia con ese código.', 'escala_id', 'orden_boletin']);

        $this->put("/materias/{$materia->id}", ['codigo' => 'MAT-PRUEBA', 'nombre' => 'Matemática', 'escala_id' => $escala->id, 'orden_boletin' => 3])
            ->assertRedirect('/materias');
        $this->assertSame('Matemática', $materia->fresh()->nombre);

        // En un plan no se borra; la escala en uso tampoco.
        $grado = Grado::factory()->create();
        $grado->materias()->attach($materia->id);
        $this->delete("/materias/{$materia->id}")->assertSessionHas('aviso');
        $this->delete("/escalas/{$escala->id}")->assertSessionHas('aviso');
        $this->assertModelExists($escala);

        $grado->materias()->detach();
        $this->delete("/materias/{$materia->id}")->assertRedirect('/materias');
        $this->assertModelMissing($materia);
        $this->delete("/escalas/{$escala->id}")->assertRedirect('/materias');
        $this->assertModelMissing($escala);
    }
}
