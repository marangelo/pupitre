<?php

namespace Database\Factories;

use App\Models\AsistenciaCorte;
use App\Models\Corte;
use App\Models\Matricula;
use App\Models\Semestre;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). El corte se crea en el periodo de la matrícula.
 *
 * @extends Factory<AsistenciaCorte>
 */
class AsistenciaCorteFactory extends Factory
{
    protected $model = AsistenciaCorte::class;

    public function definition(): array
    {
        return [
            'matricula_id' => Matricula::factory(),
            'corte_id' => fn (array $a) => Corte::factory()->state([
                'semestre_id' => Semestre::factory()->state(['periodo_id' => Matricula::whereKey($a['matricula_id'])->value('periodo_id')]),
            ]),
            'porcentaje_asistencia' => fake()->randomFloat(2, 80, 100),
            'porcentaje_puntualidad' => fake()->randomFloat(2, 80, 100),
            'inasistencias' => fake()->numberBetween(0, 5),
            'registrado_por' => Usuario::factory(),
        ];
    }
}
