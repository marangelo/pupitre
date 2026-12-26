<?php

use App\Http\Controllers\Personas\AlumnoController;
use App\Http\Controllers\Personas\CuentaController;
use App\Http\Controllers\Personas\DocenteController;
use App\Http\Controllers\Personas\EncargadoController;
use App\Http\Controllers\Personas\VinculoController;
use Illuminate\Support\Facades\Route;

// Personas: alumnos, encargados y docentes. Solo administrador.
// Alumnos y docentes se desactivan, no se borran.
Route::middleware('rol:administrador')->group(function () {
    Route::prefix('alumnos')->name('alumnos.')->controller(AlumnoController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/buscar', 'buscar')->name('buscar');
        Route::get('/coincidencias', 'coincidencias')->name('coincidencias');
        Route::get('/nuevo', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{alumno}', 'show')->whereNumber('alumno')->name('show');
        Route::get('/{alumno}/editar', 'edit')->whereNumber('alumno')->name('edit');
        Route::put('/{alumno}', 'update')->whereNumber('alumno')->name('update');
        Route::patch('/{alumno}/estado', 'estado')->whereNumber('alumno')->name('estado');
        // La foto está en almacenamiento privado: solo se ve con sesión y rol.
        Route::get('/{alumno}/foto', 'foto')->whereNumber('alumno')->name('foto');
        Route::get('/{alumno}/vincular', [VinculoController::class, 'buscarEncargado'])->whereNumber('alumno')->name('vincular');
    });

    Route::prefix('encargados')->name('encargados.')->controller(EncargadoController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/buscar', 'buscar')->name('buscar');
        Route::get('/nuevo', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{encargado}', 'show')->whereNumber('encargado')->name('show');
        Route::get('/{encargado}/editar', 'edit')->whereNumber('encargado')->name('edit');
        Route::put('/{encargado}', 'update')->whereNumber('encargado')->name('update');
        Route::delete('/{encargado}', 'destroy')->whereNumber('encargado')->name('destroy');
        Route::post('/{encargado}/cuenta', [CuentaController::class, 'encargado'])->whereNumber('encargado')->name('cuenta');
        Route::get('/{encargado}/vincular', [VinculoController::class, 'buscarAlumno'])->whereNumber('encargado')->name('vincular');
    });

    Route::prefix('docentes')->name('docentes.')->controller(DocenteController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/buscar', 'buscar')->name('buscar');
        Route::get('/nuevo', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{docente}', 'show')->whereNumber('docente')->name('show');
        Route::get('/{docente}/editar', 'edit')->whereNumber('docente')->name('edit');
        Route::get('/{docente}/foto', 'foto')->whereNumber('docente')->name('foto');
        Route::put('/{docente}', 'update')->whereNumber('docente')->name('update');
        Route::post('/{docente}/salida', 'salida')->whereNumber('docente')->name('salida');
        Route::post('/{docente}/reincorporar', 'reincorporar')->whereNumber('docente')->name('reincorporar');
        Route::post('/{docente}/cuenta', [CuentaController::class, 'docente'])->whereNumber('docente')->name('cuenta');
    });

    // Vínculo alumno ↔ encargado (alumno_encargados).
    Route::prefix('vinculos')->name('vinculos.')->controller(VinculoController::class)->group(function () {
        Route::post('/', 'store')->name('store');
        Route::get('/{alumno}/{encargado}/editar', 'edit')->whereNumber(['alumno', 'encargado'])->name('edit');
        Route::put('/{alumno}/{encargado}', 'update')->whereNumber(['alumno', 'encargado'])->name('update');
        Route::delete('/{alumno}/{encargado}', 'destroy')->whereNumber(['alumno', 'encargado'])->name('destroy');
    });
});
