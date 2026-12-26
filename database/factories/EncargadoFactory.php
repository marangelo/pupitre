<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\Encargado;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo).
 *
 * @extends Factory<Encargado>
 */
class EncargadoFactory extends Factory
{
    protected $model = Encargado::class;

    public function definition(): array
    {
        return [
            'documento' => fake()->unique()->numerify('###-######-####').fake()->randomLetter(),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName().' '.fake()->lastName(),
            'telefono' => fake()->numerify('8###-####'),
            'correo' => fake()->unique()->safeEmail(),
        ];
    }

    public function sinDocumento(): static
    {
        return $this->state(['documento' => null]);
    }

    /** Le crea una cuenta con rol encargado (usuarios.encargado_id). */
    public function conUsuario(): static
    {
        return $this->afterCreating(function (Encargado $encargado) {
            Usuario::factory()->conRol(Rol::Encargado)->create(['nombre' => "{$encargado->nombres} {$encargado->apellidos}"])
                ->forceFill(['encargado_id' => $encargado->id])->save();
        });
    }
}
