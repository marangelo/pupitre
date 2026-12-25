<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Crea una cuenta de administrador (la primera, o una de rescate).
 * La clave se pide en la consola y no queda en el código, el seeder ni el historial.
 */
class CrearAdmin extends Command
{
    protected $signature = 'acm:crear-admin {--nombre= : Nombre de la persona} {--correo= : Correo con el que inicia sesión}';

    protected $description = 'Crea un usuario administrador';

    public function handle(): int
    {
        $nombre = trim((string) ($this->option('nombre') ?: $this->ask('Nombre')));
        $correo = mb_strtolower(trim((string) ($this->option('correo') ?: $this->ask('Correo'))));
        $clave = (string) $this->secret('Contraseña (mínimo 8, con letras y números)');
        $confirmacion = (string) $this->secret('Repite la contraseña');

        $v = Validator::make(
            ['nombre' => $nombre, 'correo' => $correo, 'clave' => $clave, 'clave_confirmation' => $confirmacion],
            [
                'nombre' => ['required', 'max:150'],
                'correo' => ['required', 'email', 'max:150', 'unique:usuarios,correo'],
                'clave' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            ],
            ['correo.unique' => 'Ya hay un usuario con ese correo.', 'clave.confirmed' => 'Las contraseñas no coinciden.'],
        );

        if ($v->fails()) {
            foreach ($v->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        DB::transaction(function () use ($nombre, $correo, $clave) {
            $usuario = Usuario::create([
                'nombre' => $nombre,
                'correo' => $correo,
                'contrasena_hash' => $clave,
                // La eligió la misma persona: no hace falta cambiarla al entrar.
                'debe_cambiar_contrasena' => false,
            ]);
            $usuario->sincronizarRoles([Rol::Administrador]);
        });

        $this->info("Administrador creado: {$correo}");

        return self::SUCCESS;
    }
}
