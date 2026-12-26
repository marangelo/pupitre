<?php

use App\Http\Controllers\Matricula\AsignacionController;
use App\Http\Controllers\Matricula\GuiaController;
use App\Http\Controllers\Matricula\MatriculaController;
use App\Http\Controllers\Matricula\ReinscripcionController;
use App\Http\Controllers\Matricula\SalidaDocenteController;
use Illuminate\Support\Facades\Route;

/*
 * Módulo Matrícula (solo administrador): matrículas por año y docentes por sección.
 * Reglas: docs/reglas-de-negocio.md → Matrícula y Docentes.
 */
Route::middleware('rol:administrador')->group(function () {
    Route::prefix('matriculas')->name('matriculas.')->group(function () {
        Route::get('/', [MatriculaController::class, 'index'])->name('index');
        Route::get('/buscar', [MatriculaController::class, 'buscar'])->name('buscar');
        Route::get('/nueva', [MatriculaController::class, 'create'])->name('create');
        Route::post('/', [MatriculaController::class, 'store'])->name('store');

        // "Pasar a continuidad": inscribe en el año nuevo a los alumnos de una sección del año anterior.
        Route::get('/continuidad', [ReinscripcionController::class, 'create'])->name('continuidad');
        Route::post('/continuidad', [ReinscripcionController::class, 'store'])->name('continuidad.store');

        Route::get('/{matricula}', [MatriculaController::class, 'show'])->whereNumber('matricula')->name('show');
        Route::get('/{matricula}/editar', [MatriculaController::class, 'edit'])->whereNumber('matricula')->name('edit');
        Route::put('/{matricula}', [MatriculaController::class, 'update'])->whereNumber('matricula')->name('update');
        Route::patch('/{matricula}/seccion', [MatriculaController::class, 'cambiarSeccion'])->whereNumber('matricula')->name('seccion');
        Route::post('/{matricula}/retirar', [MatriculaController::class, 'retirar'])->whereNumber('matricula')->name('retirar');
        Route::post('/{matricula}/reactivar', [MatriculaController::class, 'reactivar'])->whereNumber('matricula')->name('reactivar');
    });

    Route::prefix('asignaciones')->name('asignaciones.')->group(function () {
        Route::get('/', [AsignacionController::class, 'index'])->name('index');
        Route::get('/nueva', [AsignacionController::class, 'create'])->name('create');
        Route::post('/', [AsignacionController::class, 'store'])->name('store');
        Route::post('/lote', [AsignacionController::class, 'lote'])->name('lote');
        Route::get('/historial/{seccion}', [AsignacionController::class, 'historial'])->whereNumber('seccion')->name('historial');
        Route::get('/{asignacion}/relevo', [AsignacionController::class, 'relevo'])->whereNumber('asignacion')->name('relevo');
        Route::post('/{asignacion}/relevo', [AsignacionController::class, 'relevar'])->whereNumber('asignacion')->name('relevar');
        Route::get('/{asignacion}/cerrar', [AsignacionController::class, 'cerrar'])->whereNumber('asignacion')->name('cerrar');
        Route::post('/{asignacion}/cerrar', [AsignacionController::class, 'cerrarGuardar'])->whereNumber('asignacion')->name('cerrar.store');

        // Docente guía de la sección (mismo historial: relevo sin sobrescribir).
        Route::get('/guia', [GuiaController::class, 'create'])->name('guia');
        Route::post('/guia', [GuiaController::class, 'store'])->name('guia.store');
        Route::post('/guia/{guia}/relevo', [GuiaController::class, 'relevar'])->whereNumber('guia')->name('guia.relevar');
        Route::get('/guia/{guia}/cerrar', [GuiaController::class, 'cerrar'])->whereNumber('guia')->name('guia.cerrar');
        Route::post('/guia/{guia}/cerrar', [GuiaController::class, 'cerrarGuardar'])->whereNumber('guia')->name('guia.cerrar.store');

        // Un docente deja el colegio: cerrar todas sus asignaciones y guías.
        Route::get('/salida', [SalidaDocenteController::class, 'create'])->name('salida');
        Route::post('/salida', [SalidaDocenteController::class, 'store'])->name('salida.store');
    });
});
