<?php

use App\Http\Controllers\Notas\AsistenciaController;
use App\Http\Controllers\Notas\BoletinController;
use App\Http\Controllers\Notas\CalificacionController;
use App\Http\Controllers\Notas\CorteController;
use App\Http\Controllers\Notas\EvaluacionController;
use App\Http\Controllers\Notas\MisClasesController;
use Illuminate\Support\Facades\Route;

/*
 * Módulo Notas. El docente solo toca las clases donde tiene una asignación vigente
 * (lo comprueba App\Servicios\Notas\PermisosNotas en cada acción, además del rol).
 */

// Docente: mis clases, evaluaciones, planilla de calificaciones.
Route::middleware('rol:docente')->group(function () {
    Route::prefix('notas')->name('notas.')->group(function () {
        Route::get('/', [MisClasesController::class, 'index'])->name('index');
        Route::get('/clases/{asignacion}', [MisClasesController::class, 'planilla'])->name('planilla');

        Route::get('/clases/{asignacion}/evaluaciones/nueva', [EvaluacionController::class, 'create'])->name('evaluaciones.create');
        Route::post('/clases/{asignacion}/evaluaciones', [EvaluacionController::class, 'store'])->name('evaluaciones.store');
        Route::get('/evaluaciones/{evaluacion}/editar', [EvaluacionController::class, 'edit'])->name('evaluaciones.edit');
        Route::put('/evaluaciones/{evaluacion}', [EvaluacionController::class, 'update'])->name('evaluaciones.update');
        Route::delete('/evaluaciones/{evaluacion}', [EvaluacionController::class, 'destroy'])->name('evaluaciones.destroy');

        // Guardado de una celda de la planilla (fetch, JSON).
        Route::post('/evaluaciones/{evaluacion}/calificaciones', [CalificacionController::class, 'guardar'])->name('calificar');
    });

    // Asistencia por corte: la ingresa el docente guía (supuesto, config notas.asistencia_solo_guia).
    Route::prefix('asistencia')->name('asistencias.')->group(function () {
        Route::get('/', [AsistenciaController::class, 'index'])->name('index');
        Route::put('/secciones/{seccion}/cortes/{corte}', [AsistenciaController::class, 'guardar'])->name('guardar');
    });
});

// Administrador: cierre de cortes y boletines.
Route::middleware('rol:administrador')->group(function () {
    Route::prefix('cortes')->name('cortes.')->group(function () {
        Route::get('/', [CorteController::class, 'index'])->name('index');
        Route::patch('/{corte}/estado', [CorteController::class, 'estado'])->name('estado');
    });

    Route::prefix('boletines')->name('boletines.')->group(function () {
        Route::get('/', [BoletinController::class, 'index'])->name('index');
        Route::get('/buscar', [BoletinController::class, 'buscar'])->name('buscar');
        Route::get('/matriculas/{matricula}', [BoletinController::class, 'show'])->name('show');
        Route::get('/secciones/{seccion}', [BoletinController::class, 'seccion'])->name('seccion');
    });
});
