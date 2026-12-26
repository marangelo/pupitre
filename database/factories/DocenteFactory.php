<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Enums\Sexo;
use App\Models\Docente;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo datos inventados (pruebas y desarrollo).
 *
 * @extends Factory<Docente>
 */
class DocenteFactory extends Factory
{
    protected $model = Docente::class;

    public function definition(): array
    {
        $sexo = fake()->randomElement(Sexo::cases());

        return [
            'documento' => fake()->unique()->numerify('###-######-####').fake()->randomLetter(),
            'nombres' => fake()->firstName($sexo === Sexo::Masculino ? 'male' : 'female'),
            'apellidos' => fake()->lastName().' '.fake()->lastName(),
            'fecha_nacimiento' => fake()->dateTimeBetween('-60 years', '-22 years')->format('Y-m-d'),
            'sexo' => $sexo,
            'direccion' => fake()->streetAddress(),
            'telefono' => fake()->numerify('8###-####'),
            'correo' => fake()->unique()->safeEmail(),
            'foto_ruta' => null,
            'especialidad' => fake()->randomElement(['Licenciatura en Ciencias de la Educación', 'Educación Primaria', 'Matemática', 'Lengua y Literatura', 'Inglés']),
            'fecha_ingreso' => fake()->dateTimeBetween('-10 years', '-1 month')->format('Y-m-d'),
            'fecha_salida' => null,
            'contacto_emergencia' => fake()->name(),
            'telefono_emergencia' => fake()->numerify('8###-####'),
            'activo' => true,
        ];
    }

    /** Dejó el colegio: fecha_salida y activo = false. */
    public function retirado(): static
    {
        return $this->state(['fecha_salida' => now()->toDateString(), 'activo' => false]);
    }

    /** Le crea una cuenta con rol docente (usuarios.docente_id). */
    public function conUsuario(): static
    {
        return $this->afterCreating(function (Docente $docente) {
            Usuario::factory()->conRol(Rol::Docente)->create(['nombre' => "{$docente->nombres} {$docente->apellidos}", 'correo' => $docente->correo ?? fake()->unique()->safeEmail()])
                ->forceFill(['docente_id' => $docente->id])->save();
        });
    }
}
