<?php

use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

// Inicio: KPIs y muestrario de los componentes de la UI.
Route::view('/', 'inicio')->name('inicio');

// Ejemplo de listado (buscador + filtros + orden + paginación con fetch) sobre la tabla users de MySQL.
Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
Route::get('/usuarios/buscar', [UsuarioController::class, 'buscar'])->name('usuarios.buscar');
Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');
