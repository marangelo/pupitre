<?php

use App\Http\Controllers\Portal\PortalController;
use Illuminate\Support\Facades\Route;

/*
 * Portal de familias. Solo el rol encargado; además, cada pantalla filtra en el servidor por los
 * hijos vinculados con acceso_en_linea (App\Servicios\Portal\Familia). Una matrícula ajena da 404.
 */
Route::middleware('rol:encargado')->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [PortalController::class, 'index'])->name('index');
    Route::get('/boletin/{matricula}', [PortalController::class, 'boletin'])->whereNumber('matricula')->name('boletin');
    Route::get('/cuenta/{matricula?}', [PortalController::class, 'cuenta'])->whereNumber('matricula')->name('cuenta');
});
