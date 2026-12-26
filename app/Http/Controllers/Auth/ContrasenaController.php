<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Cambio de la propia contraseña (obligatorio si la clave es temporal). */
class ContrasenaController extends Controller
{
    public function edit(Request $request)
    {
        return view('auth.contrasena', ['obligatorio' => $request->user()->debe_cambiar_contrasena]);
    }

    public function update(Request $request)
    {
        $usuario = $request->user();
        // Primera vez (clave temporal): no se pide la anterior; acaba de entrar con ella en esta sesión.
        $obligatorio = (bool) $usuario->debe_cambiar_contrasena;

        $datos = $request->validate([
            'actual' => $obligatorio ? ['exclude'] : ['required', 'current_password'],
            'nueva' => [
                'required', 'confirmed', Password::min(8)->letters()->numbers(),
                // Distinta de la que tiene ahora (la actual o la temporal), sin pedirla.
                fn (string $a, mixed $v, \Closure $falla) => is_string($v) && Hash::check($v, $usuario->contrasena_hash)
                    ? $falla($obligatorio ? 'La nueva contraseña debe ser distinta de la temporal.' : 'La nueva contraseña debe ser distinta de la actual.')
                    : null,
            ],
        ], [
            'actual.current_password' => 'La contraseña actual no es correcta.',
        ], [
            'actual' => 'contraseña actual',
            'nueva' => 'nueva contraseña',
        ]);

        $usuario->forceFill([
            'contrasena_hash' => $datos['nueva'],
            'debe_cambiar_contrasena' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('inicio')->with('ok', 'Contraseña actualizada.');
    }
}
