<?php

namespace Tests\Feature\Notas;

use App\Models\Alumno;
use App\Models\Asignacion;
use App\Models\ComponenteNota;
use App\Models\Corte;
use App\Models\Docente;
use App\Models\Escala;
use App\Models\EscalaNivel;
use App\Models\Evaluacion;
use App\Models\Grado;
use App\Models\Materia;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\SeccionGuia;
use App\Models\Semestre;
use App\Models\Usuario;

/**
 * Arma un año escolar de prueba (solo datos inventados): periodo vigente hoy, 2 semestres,
 * 4 cortes, componentes 70/30, las dos escalas del colegio, un grado y una sección.
 */
trait ArmaAnioEscolar
{
    protected PeriodoLectivo $periodo;

    /** @var array<int, Corte> número => corte */
    protected array $cortes = [];

    protected ComponenteNota $acumulativo;

    protected ComponenteNota $examen;

    protected Escala $escalaClases;

    protected Escala $escalaDesempeno;

    protected Grado $grado;

    protected Seccion $seccion;

    protected function armarAnio(): void
    {
        // Año que contiene hoy, para que las asignaciones "vigentes" lo sean.
        $anio = (int) now()->year;
        $this->periodo = PeriodoLectivo::factory()->create([
            'nombre' => 'Prueba '.fake()->unique()->numerify('######'),
            'fecha_inicio' => "{$anio}-01-01",
            'fecha_fin' => "{$anio}-12-31",
            'nota_minima' => 60,
        ]);

        $s1 = Semestre::factory()->create(['periodo_id' => $this->periodo->id, 'numero' => 1, 'fecha_inicio' => "{$anio}-01-01", 'fecha_fin' => "{$anio}-06-30"]);
        $s2 = Semestre::factory()->create(['periodo_id' => $this->periodo->id, 'numero' => 2, 'fecha_inicio' => "{$anio}-07-01", 'fecha_fin' => "{$anio}-12-31"]);
        $this->cortes = [
            1 => Corte::factory()->create(['semestre_id' => $s1->id, 'numero' => 1, 'fecha_inicio' => "{$anio}-01-01", 'fecha_fin' => "{$anio}-03-31"]),
            2 => Corte::factory()->create(['semestre_id' => $s1->id, 'numero' => 2, 'fecha_inicio' => "{$anio}-04-01", 'fecha_fin' => "{$anio}-06-30"]),
            3 => Corte::factory()->create(['semestre_id' => $s2->id, 'numero' => 3, 'fecha_inicio' => "{$anio}-07-01", 'fecha_fin' => "{$anio}-09-30"]),
            4 => Corte::factory()->create(['semestre_id' => $s2->id, 'numero' => 4, 'fecha_inicio' => "{$anio}-10-01", 'fecha_fin' => "{$anio}-12-31"]),
        ];

        $this->acumulativo = ComponenteNota::factory()->acumulativo()->create(['periodo_id' => $this->periodo->id]);
        $this->examen = ComponenteNota::factory()->examen()->create(['periodo_id' => $this->periodo->id]);

        $this->escalaClases = $this->escala(['AA', 'Aprendizaje Avanzado', 90, 100], ['AS', 'Aprendizaje Satisfactorio', 76, 89], ['AE', 'Aprendizaje Elemental', 60, 75], ['AI', 'Aprendizaje Inicial', 0, 59]);
        $this->escalaDesempeno = $this->escala(['AA', 'Aprendizaje Avanzado', 90, 100], ['AS', 'Aprendizaje Satisfactorio', 76, 89], ['AF', 'Aprendizaje Fundamental', 60, 75], ['AI', 'Aprendizaje Inicial', 0, 59]);

        $this->grado = Grado::factory()->create();
        $this->seccion = Seccion::factory()->create(['grado_id' => $this->grado->id, 'periodo_id' => $this->periodo->id, 'nombre' => 'A']);
    }

    /** @param  array{0:string,1:string,2:int,3:int}  ...$niveles */
    private function escala(array ...$niveles): Escala
    {
        $escala = Escala::factory()->create();
        foreach ($niveles as [$codigo, $nombre, $min, $max]) {
            EscalaNivel::factory()->rango($codigo, $nombre, $min, $max)->create(['escala_id' => $escala->id]);
        }

        return $escala;
    }

    /** Materia del plan del grado. */
    protected function materia(string $nombre, int $orden, ?Escala $escala = null): Materia
    {
        $materia = Materia::factory()->create(['nombre' => $nombre, 'orden_boletin' => $orden, 'escala_id' => ($escala ?? $this->escalaClases)->id]);
        $this->grado->materias()->attach($materia->id);

        return $materia;
    }

    protected function matricula(?Seccion $seccion = null, array $datos = []): Matricula
    {
        return Matricula::factory()->create($datos + ['seccion_id' => ($seccion ?? $this->seccion)->id, 'alumno_id' => Alumno::factory()]);
    }

    protected function evaluacion(Materia $materia, int $corte, ?ComponenteNota $componente = null, array $datos = []): Evaluacion
    {
        $componente ??= $this->acumulativo;

        return Evaluacion::factory()->create($datos + [
            'seccion_id' => $this->seccion->id,
            'materia_id' => $materia->id,
            'corte_id' => $this->cortes[$corte]->id,
            'componente_id' => $componente->id,
            'puntaje_maximo' => (float) $componente->porcentaje, // vale lo que vale el componente (70 / 30)
            'creado_por' => Usuario::factory(),
        ]);
    }

    /** Docente con cuenta (rol docente) y, si se indica, asignación vigente de la materia en la sección. */
    protected function docente(?Materia $materia = null, ?Seccion $seccion = null): Usuario
    {
        $docente = Docente::factory()->conUsuario()->create();
        if ($materia) {
            Asignacion::factory()->create([
                'seccion_id' => ($seccion ?? $this->seccion)->id,
                'materia_id' => $materia->id,
                'docente_id' => $docente->id,
                'fecha_inicio' => now()->subMonth()->toDateString(),
            ]);
        }

        return Usuario::where('docente_id', $docente->id)->firstOrFail();
    }

    protected function hacerGuia(Usuario $usuario, ?Seccion $seccion = null): void
    {
        SeccionGuia::factory()->create([
            'seccion_id' => ($seccion ?? $this->seccion)->id,
            'docente_id' => $usuario->docente_id,
            'fecha_inicio' => now()->subMonth()->toDateString(),
        ]);
    }
}
