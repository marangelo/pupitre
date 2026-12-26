<?php

namespace Database\Factories;

use App\Models\Calificacion;
use App\Models\Evaluacion;
use App\Models\Matricula;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). La matrícula se crea en la sección de la
 * evaluación y los puntos no superan el puntaje máximo.
 *
 * @extends Factory<Calificacion>
 */
class CalificacionFactory extends Factory
{
    protected $model = Calificacion::class;

    public function definition(): array
    {
        return [
            'evaluacion_id' => Evaluacion::factory(),
            'matricula_id' => fn (array $a) => Matricula::factory()->state(['seccion_id' => self::evaluacion($a)->seccion_id]),
            'puntos' => fn (array $a) => fake()->randomFloat(2, 0, (float) self::evaluacion($a)->puntaje_maximo),
            'observacion' => null,
            'registrado_por' => Usuario::factory(),
            'registrado_en' => now(),
            'modificado_por' => null,
            'modificado_en' => null,
        ];
    }

    /** Corregida después por otro usuario. */
    public function modificada(): static
    {
        return $this->state(['modificado_por' => Usuario::factory(), 'modificado_en' => now()]);
    }

    private static function evaluacion(array $a): Evaluacion
    {
        return Evaluacion::findOrFail($a['evaluacion_id']);
    }
}
