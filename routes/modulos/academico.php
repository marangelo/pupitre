<?php

use App\Http\Controllers\Academico\EscalaController;
use App\Http\Controllers\Academico\GradoController;
use App\Http\Controllers\Academico\MateriaController;
use App\Http\Controllers\Academico\PeriodoController;
use App\Http\Controllers\Academico\SeccionController;
use Illuminate\Support\Facades\Route;

// Módulo Académico: años lectivos, grados y plan, materias y escalas, secciones. Solo administrador.
Route::middleware('rol:administrador')->group(function () {
    // Años lectivos y, en su ficha, semestres, cortes y componentes de nota.
    Route::prefix('anios')->name('periodos.')->controller(PeriodoController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/buscar', 'buscar')->name('buscar');
        Route::get('/nuevo', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/abrir', 'abrir')->name('abrir');
        Route::post('/abrir', 'abrirGuardar')->name('abrir.guardar');
        Route::get('/{periodo}', 'show')->name('show');
        Route::get('/{periodo}/editar', 'edit')->name('edit');
        Route::put('/{periodo}', 'update')->name('update');
        Route::delete('/{periodo}', 'destroy')->name('destroy');
        Route::post('/{periodo}/estructura', 'estructura')->name('estructura');
        Route::put('/{periodo}/calendario', 'calendario')->name('calendario');
        Route::put('/{periodo}/componentes', 'componentes')->name('componentes');
    });

    // Grados y su plan de estudio.
    Route::prefix('grados')->name('grados.')->controller(GradoController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/buscar', 'buscar')->name('buscar');
        Route::get('/nuevo', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{grado}/editar', 'edit')->name('edit');
        Route::put('/{grado}', 'update')->name('update');
        Route::put('/{grado}/plan', 'plan')->name('plan');
        Route::delete('/{grado}', 'destroy')->name('destroy');
    });

    // Materias (y escalas, en la misma pantalla).
    Route::prefix('materias')->name('materias.')->controller(MateriaController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/buscar', 'buscar')->name('buscar');
        Route::get('/nueva', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{materia}/editar', 'edit')->name('edit');
        Route::put('/{materia}', 'update')->name('update');
        Route::delete('/{materia}', 'destroy')->name('destroy');
    });

    Route::prefix('escalas')->name('escalas.')->controller(EscalaController::class)->group(function () {
        Route::get('/nueva', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/colegio', 'colegio')->name('colegio');
        Route::get('/{escala}/editar', 'edit')->name('edit');
        Route::put('/{escala}', 'update')->name('update');
        Route::delete('/{escala}', 'destroy')->name('destroy');
    });

    // Secciones por año.
    Route::prefix('secciones')->name('secciones.')->controller(SeccionController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/buscar', 'buscar')->name('buscar');
        Route::get('/nueva', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::post('/abrir-faltantes', 'abrirFaltantes')->name('faltantes');
        Route::get('/{seccion}/editar', 'edit')->name('edit');
        Route::put('/{seccion}', 'update')->name('update');
        Route::delete('/{seccion}', 'destroy')->name('destroy');
    });
});
