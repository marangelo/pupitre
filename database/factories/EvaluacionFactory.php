<?php

namespace Database\Factories;

use App\Models\ComponenteNota;
use App\Models\Corte;
use App\Models\Evaluacion;
use App\Models\Materia;
use App\Models\Seccion;
use App\Models\Semestre;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). El corte y el componente se crean en el
 * periodo de la sección. Si se pasa corte_id o componente_id, deben ser de ese mismo periodo.
 *
 * @extends Factory<Evaluacion>
 */
class EvaluacionFactory extends Factory
{
    protected $model = Evaluacion::class;

    public function definition(): array
    {
        return [
            'seccion_id' => Seccion::factory(),
            'materia_id' => Materia::factory(),
            'corte_id' => fn (array $a) => Corte::factory()->state([
                'semestre_id' => Semestre::factory()->state(['periodo_id' => self::periodo($a)]),
            ]),
            'componente_id' => fn (array $a) => ComponenteNota::factory()->state(['periodo_id' => self::periodo($a)]),
            // Único por sección, materia y corte.
            'nombre' => fake()->unique()->numerify('Tarea ####'),
            'fecha' => null,
            'puntaje_maximo' => fake()->randomElement([10, 20, 25, 30, 100]),
            'creado_por' => Usuario::factory(),
        ];
    }

    private static function periodo(array $a): int
    {
        return (int) Seccion::whereKey($a['seccion_id'])->value('periodo_id');
    }
}
