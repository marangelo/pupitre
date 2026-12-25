<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uso: ->middleware('rol:administrador') o 'rol:administrador,caja' (cualquiera de ellos). */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless($request->user()?->tieneRol(...$roles), 403, 'No tienes permiso para entrar aquí.');

        return $next($request);
    }
}
