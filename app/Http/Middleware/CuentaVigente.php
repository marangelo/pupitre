<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Corre después de "auth":
 *  - si al usuario lo desactivaron con la sesión abierta, lo saca;
 *  - si tiene una clave temporal, solo puede ir a cambiarla.
 */
class CuentaVigente
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && ! $usuario->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('aviso', 'Tu cuenta está desactivada. Habla con el administrador.');
        }

        if ($usuario?->debe_cambiar_contrasena && ! $request->routeIs('contrasena.*', 'logout')) {
            return redirect()->route('contrasena.edit');
        }

        return $next($request);
    }
}
