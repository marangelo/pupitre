<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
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
        $datos = $request->validate([
            'actual' => ['required', 'current_password'],
            'nueva' => ['required', 'confirmed', 'different:actual', Password::min(8)->letters()->numbers()],
        ], [
            'actual.current_password' => 'La contraseña actual no es correcta.',
            'nueva.different' => 'La nueva contraseña debe ser distinta de la actual.',
        ], [
            'actual' => 'contraseña actual',
            'nueva' => 'nueva contraseña',
        ]);

        $request->user()->forceFill([
            'contrasena_hash' => $datos['nueva'],
            'debe_cambiar_contrasena' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('inicio')->with('ok', 'Contraseña actualizada.');
    }
}
