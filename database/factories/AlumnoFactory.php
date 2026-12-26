<?php

namespace Database\Factories;

use App\Enums\Sexo;
use App\Models\Alumno;
use App\Models\Encargado;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo). Nunca datos reales: son menores.
 *
 * @extends Factory<Alumno>
 */
class AlumnoFactory extends Factory
{
    protected $model = Alumno::class;

    public function definition(): array
    {
        $sexo = fake()->randomElement(Sexo::cases());

        return [
            'codigo' => fake()->unique()->numerify('ALU-######'),
            'documento' => fake()->unique()->numerify('###-######-####').fake()->randomLetter(),
            'nombres' => fake()->firstName($sexo === Sexo::Masculino ? 'male' : 'female'),
            'apellidos' => fake()->lastName().' '.fake()->lastName(),
            'fecha_nacimiento' => fake()->dateTimeBetween('-17 years', '-5 years')->format('Y-m-d'),
            'sexo' => $sexo,
            'direccion' => fake()->streetAddress(),
            'foto_ruta' => null,
            'activo' => true,
        ];
    }

    public function femenino(): static
    {
        return $this->state(['sexo' => Sexo::Femenino, 'nombres' => fake()->firstName('female')]);
    }

    public function masculino(): static
    {
        return $this->state(['sexo' => Sexo::Masculino, 'nombres' => fake()->firstName('male')]);
    }

    public function sinDocumento(): static
    {
        return $this->state(['documento' => null]);
    }

    public function inactivo(): static
    {
        return $this->state(['activo' => false]);
    }

    /** Lo vincula a un encargado (nuevo si no se indica) en alumno_encargados. */
    public function conEncargado(?Encargado $encargado = null, string $parentesco = 'madre', bool $esPrincipal = true, bool $accesoEnLinea = true): static
    {
        return $this->hasAttached(
            $encargado ?? Encargado::factory(),
            ['parentesco' => $parentesco, 'es_principal' => $esPrincipal, 'acceso_en_linea' => $accesoEnLinea],
            'encargados',
        );
    }
}
