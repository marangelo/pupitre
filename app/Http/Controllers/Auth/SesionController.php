<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SesionController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'correo' => ['required', 'string', 'email'],
            'contrasena' => ['required', 'string'],
        ]);

        // activo = 1: un usuario desactivado no entra. El mensaje es el mismo
        // para no revelar qué correos existen.
        if (! Auth::attempt(['correo' => $datos['correo'], 'password' => $datos['contrasena'], 'activo' => 1])) {
            throw ValidationException::withMessages(['correo' => 'El correo o la contraseña no son correctos.']);
        }

        $request->session()->regenerate();

        $usuario = $request->user();
        $usuario->forceFill(['ultimo_acceso' => now()])->save();

        return $usuario->debe_cambiar_contrasena
            ? redirect()->route('contrasena.edit')
            : redirect()->intended(route('inicio'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
