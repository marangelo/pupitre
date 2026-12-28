<?php

namespace Tests\Feature\Academico;

use App\Enums\Rol;
use App\Models\Actividad;
use App\Models\ActividadCosto;
use App\Models\Asignacion;
use App\Models\ComponenteNota;
use App\Models\ConceptoCobro;
use App\Models\Corte;
use App\Models\Docente;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\SeccionGuia;
use App\Models\Semestre;
use App\Models\Tarifa;
use App\Models\Usuario;
use App\Servicios\Academico\AperturaAnio;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Abrir año: copia el año anterior en un paso; solo se eligen los guías. Datos inventados. */
class AbrirAnioTest extends TestCase
{
    use DatabaseTransactions;

    private PeriodoLectivo $origen;

    /** @var array<int, Seccion> por orden 1..3 */
    private array $sec = [];

    private Docente $guia1;

    private Docente $guia2;

    private Docente $inactivo;

    protected function setUp(): void
    {
        parent::setUp();
        // Año de prueba 2090 (inventado), de febrero a noviembre.
        $this->origen = PeriodoLectivo::factory()->create(['nombre' => '2090', 'fecha_inicio' => '2090-02-01', 'fecha_fin' => '2090-11-30']);
        $fechas = [1 => ['2090-02-01', '2090-04-15'], 2 => ['2090-04-16', '2090-06-30'], 3 => ['2090-07-01', '2090-09-15'], 4 => ['2090-09-16', '2090-11-30']];
        foreach ([1 => [1, 2], 2 => [3, 4]] as $n => $cortes) {
            $s = Semestre::factory()->create(['periodo_id' => $this->origen->id, 'numero' => $n, 'fecha_inicio' => $fechas[$cortes[0]][0], 'fecha_fin' => $fechas[$cortes[1]][1]]);
            foreach ($cortes as $c) {
                Corte::factory()->create(['semestre_id' => $s->id, 'numero' => $c, 'fecha_inicio' => $fechas[$c][0], 'fecha_fin' => $fechas[$c][1], 'cerrado' => true]);
            }
        }
        ComponenteNota::factory()->create(['periodo_id' => $this->origen->id, 'nombre' => 'Acumulativo', 'porcentaje' => 70]);
        ComponenteNota::factory()->create(['periodo_id' => $this->origen->id, 'nombre' => 'Examen', 'porcentaje' => 30]);

        foreach ([1, 2, 3] as $i) {
            $g = Grado::factory()->create(['orden' => 9_400_000 + $i]);
            $this->sec[$i] = Seccion::factory()->create(['grado_id' => $g->id, 'periodo_id' => $this->origen->id, 'nombre' => 'A', 'cupo_maximo' => 25]);
            Matricula::factory()->count(2)->create(['seccion_id' => $this->sec[$i]->id]);
        }
        $this->guia1 = Docente::factory()->create(['activo' => true]);
        $this->guia2 = Docente::factory()->create(['activo' => true]);
        $this->inactivo = Docente::factory()->create(['activo' => false]);
        SeccionGuia::factory()->create(['seccion_id' => $this->sec[1]->id, 'docente_id' => $this->guia1->id]);
        SeccionGuia::factory()->create(['seccion_id' => $this->sec[2]->id, 'docente_id' => $this->inactivo->id]);
        Asignacion::factory()->create(['seccion_id' => $this->sec[1]->id, 'docente_id' => $this->guia1->id]);
        Asignacion::factory()->create(['seccion_id' => $this->sec[2]->id, 'docente_id' => $this->guia2->id]);
        Asignacion::factory()->create(['seccion_id' => $this->sec[3]->id, 'docente_id' => $this->inactivo->id]); // no se copia

        $c = ConceptoCobro::factory()->mensualidad()->create();
        Tarifa::factory()->create(['concepto_id' => $c->id, 'periodo_id' => $this->origen->id, 'grado_id' => $this->sec[1]->grado_id, 'monto' => 900]);
        $libros = ConceptoCobro::factory()->create(['nombre' => 'Libros prueba '.uniqid(), 'tipo' => 'otro']);
        $paseo = ConceptoCobro::factory()->actividad()->create();
        $this->libros = Actividad::factory()->create(['periodo_id' => $this->origen->id, 'nombre' => 'Libros', 'fecha' => '2090-02-01']);
        ActividadCosto::create(['actividad_id' => $this->libros->id, 'concepto_id' => $libros->id, 'monto' => 2000]);
        $this->paseo = Actividad::factory()->create(['periodo_id' => $this->origen->id, 'nombre' => 'Paseo', 'fecha' => '2090-03-24']);
        ActividadCosto::create(['actividad_id' => $this->paseo->id, 'concepto_id' => $paseo->id, 'seccion_id' => $this->sec[2]->id, 'monto' => 600]);
    }

    private Actividad $libros;

    private Actividad $paseo;

    public function test_corre_las_fechas_al_mismo_dia_de_la_semana(): void
    {
        $this->assertSame('2091-01-31', AperturaAnio::correr('2090-02-01')->toDateString());
        $this->assertSame(AperturaAnio::correr('2090-02-01')->dayOfWeek, \Illuminate\Support\Carbon::parse('2090-02-01')->dayOfWeek);
    }

    public function test_la_pantalla_propone_todo_y_solo_pide_los_guias(): void
    {
        $r = $this->actingAs(Usuario::factory()->conRol(Rol::Administrador)->create())
            ->get("/anios/abrir?desde={$this->origen->id}")->assertOk()
            ->assertSee('Abrir 2091')
            ->assertSee('¿Quién es el guía de cada sección?')
            ->assertSee('ya no está activo')
            ->assertSee('nadie reprueba')
            ->assertSee('Revisa y abre');

        $p = $r->viewData('p');
        $this->assertSame('2091', $p['nombre']);
        $this->assertSame([2, 1], [$p['clases'], $p['clasesInactivas']]);
        // Clases por materia (cada asignación de la fábrica trae su materia) y precios fijos con su monto.
        $this->assertCount(3, $p['materias']);
        $this->assertSame(1, collect($p['materias'])->sum('inactivas'));
        $this->assertEquals(900, $p['precios']->first()->minimo);
        $this->assertSame([4, 2], [$p['pasan'], $p['egresan']]);
        $this->assertSame([$this->libros->id], $p['actividadesFijas']); // libros vienen marcados; el paseo no
        $guias = collect($p['secciones'])->pluck('guia_id', 'id');
        $this->assertSame($this->guia1->id, $guias[$this->sec[1]->id]);
        $this->assertNull($guias[$this->sec[2]->id]); // el guía inactivo no se propone
    }

    public function test_abre_el_anio_copiando_y_pasando_a_todos_de_grado(): void
    {
        $admin = Usuario::factory()->conRol(Rol::Administrador)->create();
        $cortes = app(AperturaAnio::class)->propuesta($this->origen)['cortes'];
        // Se desmarca la materia de la sección 2: solo se copia la de la sección 1 (la 3 es de un inactivo).
        $materias = Asignacion::whereIn('seccion_id', [$this->sec[1]->id, $this->sec[3]->id])->pluck('materia_id')->all();

        $this->actingAs($admin)->post('/anios/abrir', [
            'origen_id' => $this->origen->id, 'nombre' => '2091', 'cortes' => $cortes,
            'guias' => [$this->sec[1]->id => $this->guia2->id, $this->sec[2]->id => $this->guia1->id, $this->sec[3]->id => ''],
            'materias' => $materias, 'copiar_precios' => '1', 'reinscribir' => '1', 'actividades' => [$this->paseo->id],
        ])->assertSessionHasNoErrors()->assertRedirect()->assertSessionHas('ok');

        $nuevo = PeriodoLectivo::where('nombre', '2091')->sole();
        $this->assertSame(['2091-01-31', $cortes[4]['fecha_fin']], [$nuevo->fecha_inicio->toDateString(), $nuevo->fecha_fin->toDateString()]);
        $this->assertSame(2, $nuevo->semestres()->count());
        $this->assertSame(4, DB::table('cortes as c')->join('semestres as s', 's.id', '=', 'c.semestre_id')->where('s.periodo_id', $nuevo->id)->where('c.cerrado', 0)->count());
        $this->assertSame(['Acumulativo' => '70.00', 'Examen' => '30.00'], DB::table('componentes_nota')->where('periodo_id', $nuevo->id)->orderBy('nombre')->pluck('porcentaje', 'nombre')->all());

        $nuevas = Seccion::where('periodo_id', $nuevo->id)->get()->keyBy('grado_id');
        $this->assertCount(3, $nuevas);
        $n = fn (int $i) => $nuevas[$this->sec[$i]->grado_id];
        $this->assertSame(25, $n(1)->cupo_maximo);

        // Clases: solo las materias marcadas y de docentes activos. Guías: los elegidos (uno vacío).
        $this->assertSame([$this->guia1->id], Asignacion::whereIn('seccion_id', $nuevas->pluck('id'))->pluck('docente_id')->all());
        $this->assertSame($this->guia2->id, SeccionGuia::where('seccion_id', $n(1)->id)->value('docente_id'));
        $this->assertSame($this->guia1->id, SeccionGuia::where('seccion_id', $n(2)->id)->value('docente_id'));
        $this->assertFalse(SeccionGuia::where('seccion_id', $n(3)->id)->exists());

        // Alumnos: todos pasan; el último grado egresa.
        $this->assertSame(0, Matricula::where('seccion_id', $n(1)->id)->count());
        $this->assertSame(2, Matricula::where('seccion_id', $n(2)->id)->where('tipo', 'continuidad')->count());
        $this->assertSame(2, Matricula::where('seccion_id', $n(3)->id)->count());

        // Precios y la actividad elegida, con su precio por sección apuntando a la sección nueva.
        $this->assertSame('900.00', Tarifa::where('periodo_id', $nuevo->id)->value('monto'));
        $act = Actividad::where('periodo_id', $nuevo->id)->sole();
        $this->assertSame(['Paseo', '2091-03-23'], [$act->nombre, $act->fecha->toDateString()]);
        $this->assertSame($n(2)->id, $act->costos()->value('seccion_id'));

        // El año de origen queda igual.
        $this->assertSame($this->guia1->id, SeccionGuia::where('seccion_id', $this->sec[1]->id)->whereNull('fecha_fin')->value('docente_id'));
    }

    public function test_valida_nombre_repetido_fechas_y_guia_inactivo(): void
    {
        $this->actingAs(Usuario::factory()->conRol(Rol::Administrador)->create());
        $cortes = app(AperturaAnio::class)->propuesta($this->origen)['cortes'];
        $base = ['origen_id' => $this->origen->id, 'nombre' => '2091', 'cortes' => $cortes];

        $this->post('/anios/abrir', ['nombre' => '2090'] + $base)->assertSessionHasErrors(['nombre' => 'Ya existe un año con ese nombre.']);
        // Con error, el asistente vuelve al paso que lo tiene (1: nombre y fechas; 2: guías).
        $this->get("/anios/abrir?desde={$this->origen->id}")->assertSee('data-paso-inicial="1"', false);
        $this->post('/anios/abrir', array_replace_recursive($base, ['cortes' => [2 => ['fecha_inicio' => $cortes[1]['fecha_inicio']]]]))->assertSessionHasErrors('cortes.2.fecha_inicio');
        $this->post('/anios/abrir', array_replace_recursive($base, ['cortes' => [1 => ['fecha_inicio' => '2090-01-01']]]))->assertSessionHasErrors('cortes.1.fecha_inicio');
        $this->post('/anios/abrir', $base + ['guias' => [$this->sec[1]->id => $this->inactivo->id]])->assertSessionHasErrors('guias.'.$this->sec[1]->id);
        $this->assertFalse(PeriodoLectivo::where('nombre', '2091')->exists());

        $this->actingAs(Usuario::factory()->conRol(Rol::Caja)->create());
        $this->get('/anios/abrir')->assertForbidden();
        $this->post('/anios/abrir', $base)->assertForbidden();
    }
}
