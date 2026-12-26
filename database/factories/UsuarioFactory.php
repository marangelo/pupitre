<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Solo datos inventados (pruebas y desarrollo). Nunca datos reales: hay datos de menores.
 *
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    protected static ?string $clave = null;

    public function definition(): array
    {
        return [
            'nombre' => fake()->name(),
            'correo' => fake()->unique()->safeEmail(),
            'contrasena_hash' => static::$clave ??= Hash::make('clave-de-prueba'),
            'activo' => true,
            'debe_cambiar_contrasena' => false,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(['activo' => false]);
    }

    public function conClaveTemporal(): static
    {
        return $this->state(['debe_cambiar_contrasena' => true]);
    }

    public function conRol(Rol ...$roles): static
    {
        return $this->afterCreating(fn (Usuario $u) => $u->sincronizarRoles($roles));
    }

    public function administrador(): static
    {
        return $this->conRol(Rol::Administrador);
    }
}
