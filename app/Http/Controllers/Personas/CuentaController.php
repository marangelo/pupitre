<?php

namespace App\Http\Controllers\Personas;

use App\Enums\Rol;
use App\Http\Controllers\Controller;
use App\Models\Docente;
use App\Models\Encargado;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

/**
 * Cuenta de acceso de un encargado o de un docente, creada desde su expediente.
 *
 * - Usa el correo del expediente (obligatorio) para iniciar sesión.
 * - Cuenta nueva: clave temporal que se muestra una sola vez (session('clave_temporal'))
 *   y debe cambiarse al entrar.
 * - Si ya existe un usuario con ese correo sin docente/encargado (p. ej. un administrador
 *   que también es docente), se vincula a él y se le agrega el rol: una persona puede
 *   tener varios roles.
 * Restablecer la clave y desactivar se hacen con las acciones de Usuarios.
 */
class CuentaController extends Controller
{
    public function encargado(Encargado $encargado)
    {
        return $this->crear($encargado, 'encargado_id', Rol::Encargado, 'encargados.show');
    }

    public function docente(Docente $docente)
    {
        if (! $docente->activo) {
            return back()->with('aviso', 'El docente tiene registrada la salida: no se le puede crear una cuenta.');
        }

        return $this->crear($docente, 'docente_id', Rol::Docente, 'docentes.show');
    }

    private function crear(Encargado|Docente $persona, string $llave, Rol $rol, string $ruta)
    {
        if (Usuario::query()->where($llave, $persona->id)->exists()) {
            return back()->with('aviso', 'Ya tiene una cuenta de acceso.');
        }

        $correo = mb_strtolower(trim((string) $persona->correo));
        if ($correo === '') {
            return back()->with('aviso', 'Primero agrega su correo en "Editar": con él iniciará sesión.');
        }

        $existente = Usuario::query()->where('correo', $correo)->first();
        if ($existente && $existente->getAttribute($llave) !== null) {
            return back()->with('aviso', "El correo {$correo} ya es de otra cuenta vinculada a otra persona. Usa un correo distinto.");
        }

        $nombre = "{$persona->nombres} {$persona->apellidos}";

        if ($existente) {
            DB::transaction(function () use ($existente, $llave, $persona, $rol) {
                $existente->forceFill([$llave => $persona->id])->save();
                $existente->sincronizarRoles([...$existente->roles()->get()->map->rol->all(), $rol]);
            });

            return redirect()->route($ruta, $persona)->with('ok', "Se vinculó la cuenta existente ({$correo}). Entra con su contraseña de siempre.");
        }

        $clave = Usuario::claveTemporal();
        DB::transaction(function () use ($nombre, $correo, $clave, $llave, $persona, $rol) {
            $usuario = Usuario::create([
                'nombre' => mb_substr($nombre, 0, 150),
                'correo' => $correo,
                'contrasena_hash' => $clave,
                'debe_cambiar_contrasena' => true,
            ]);
            $usuario->forceFill([$llave => $persona->id])->save();
            $usuario->sincronizarRoles([$rol]);
        });

        return redirect()->route($ruta, $persona)->with('clave_temporal', [
            'titulo' => 'Acceso en línea creado',
            'nombre' => $nombre,
            'correo' => $correo,
            'clave' => $clave,
        ]);
    }
}
