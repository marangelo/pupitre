<?php

use App\Http\Controllers\Auth\ContrasenaController;
use App\Http\Controllers\Auth\SesionController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// Página pública del colegio (landing). El botón Acceder lleva al login.
Route::view('/', 'landing')->name('landing');

// Inicio de sesión (con el correo de usuarios). Máximo 5 intentos por minuto.
Route::middleware('guest')->group(function () {
    Route::get('/login', [SesionController::class, 'create'])->name('login');
    Route::post('/login', [SesionController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware(['auth', 'cuenta'])->group(function () {
    Route::post('/logout', [SesionController::class, 'destroy'])->name('logout');

    // Cambiar la propia contraseña. Con clave temporal es la única pantalla disponible.
    Route::get('/contrasena', [ContrasenaController::class, 'edit'])->name('contrasena.edit');
    Route::put('/contrasena', [ContrasenaController::class, 'update'])->name('contrasena.update');

    Route::get('/panel', InicioController::class)->name('inicio');

    // Módulos del sistema: un archivo por módulo en routes/modulos/ (cada uno protege sus rutas por rol).
    foreach (glob(__DIR__.'/modulos/*.php') as $modulo) {
        require $modulo;
    }

    // Cuentas de acceso: solo administrador. Los usuarios se desactivan, no se borran.
    Route::middleware('rol:administrador')->prefix('usuarios')->name('usuarios.')->group(function () {
        Route::get('/', [UsuarioController::class, 'index'])->name('index');
        Route::get('/buscar', [UsuarioController::class, 'buscar'])->name('buscar');
        Route::get('/nuevo', [UsuarioController::class, 'create'])->name('create');
        Route::post('/', [UsuarioController::class, 'store'])->name('store');
        Route::get('/{usuario}/editar', [UsuarioController::class, 'edit'])->name('edit');
        Route::put('/{usuario}', [UsuarioController::class, 'update'])->name('update');
        Route::post('/{usuario}/restablecer', [UsuarioController::class, 'restablecer'])->name('restablecer');
        Route::patch('/{usuario}/estado', [UsuarioController::class, 'estado'])->name('estado');
    });
});
