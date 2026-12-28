<?php

use App\Http\Middleware\CuentaVigente;
use App\Http\Middleware\VerificarRol;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'cuenta' => CuentaVigente::class,
            'rol' => VerificarRol::class,
        ]);
        // Detrás de un proxy (Nginx Proxy Manager) con HTTPS: sin esto los estilos y el formulario del login
        // salen con http:// y el límite de intentos cuenta a todos los visitantes como uno solo.
        $middleware->trustProxies(at: ['private_ranges']);
        // Quien ya inició sesión y abre /login va al inicio.
        $middleware->redirectUsersTo('/panel');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
