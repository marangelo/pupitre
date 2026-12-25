<?php

use App\Http\Controllers\Cobros\ActividadController;
use App\Http\Controllers\Cobros\ConceptoController;
use App\Http\Controllers\Cobros\CuentaController;
use App\Http\Controllers\Cobros\PagoController;
use App\Http\Controllers\Cobros\TarifaController;
use Illuminate\Support\Facades\Route;

/*
 * Módulo Cobros. Cargos = lo que se debe; pagos = lo que se recibe (regla 6).
 * Conceptos, tarifas, actividades, descuentos, anulaciones: administrador.
 * Estado de cuenta y registrar pagos: administrador y caja.
 */

Route::prefix('cobros')->group(function () {
    // ---------- Administrador y caja ----------
    Route::middleware('rol:administrador,caja')->group(function () {
        Route::get('/cuentas', [CuentaController::class, 'index'])->name('cuentas.index');
        Route::get('/cuentas/buscar', [CuentaController::class, 'buscar'])->name('cuentas.buscar');
        Route::get('/cuentas/alumno/{alumno}', [CuentaController::class, 'alumno'])->name('cuentas.alumno');
        Route::get('/cuentas/familia/{encargado}', [CuentaController::class, 'encargado'])->name('cuentas.encargado');
        Route::post('/cuentas/matricula/{matricula}/generar', [CuentaController::class, 'generar'])->name('cuentas.generar');

        Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
        Route::get('/pagos/buscar', [PagoController::class, 'buscar'])->name('pagos.buscar');
        Route::get('/pagos/nuevo', [PagoController::class, 'create'])->name('pagos.create');
        Route::post('/pagos', [PagoController::class, 'store'])->name('pagos.store');
        Route::get('/pagos/{pago}', [PagoController::class, 'show'])->name('pagos.show');
    });

    // ---------- Solo administrador ----------
    Route::middleware('rol:administrador')->group(function () {
        Route::post('/cuentas/generar-seccion', [CuentaController::class, 'generarSeccion'])->name('cuentas.generar-seccion');
        Route::post('/cuentas/cargo/{cargo}/descuento', [CuentaController::class, 'descuento'])->name('cuentas.descuento');
        Route::post('/cuentas/cargo/{cargo}/anular', [CuentaController::class, 'anular'])->name('cuentas.anular');

        Route::post('/pagos/{pago}/anular', [PagoController::class, 'anular'])->name('pagos.anular');

        Route::get('/tarifas', [TarifaController::class, 'index'])->name('tarifas.index');
        Route::post('/tarifas', [TarifaController::class, 'guardar'])->name('tarifas.guardar');
        Route::post('/tarifas/copiar', [TarifaController::class, 'copiar'])->name('tarifas.copiar');

        Route::get('/conceptos/buscar', [ConceptoController::class, 'buscar'])->name('conceptos.buscar');
        Route::get('/conceptos/nuevo', [ConceptoController::class, 'create'])->name('conceptos.create');
        Route::post('/conceptos', [ConceptoController::class, 'store'])->name('conceptos.store');
        Route::get('/conceptos/{concepto}/editar', [ConceptoController::class, 'edit'])->name('conceptos.edit');
        Route::put('/conceptos/{concepto}', [ConceptoController::class, 'update'])->name('conceptos.update');
        Route::patch('/conceptos/{concepto}/estado', [ConceptoController::class, 'estado'])->name('conceptos.estado');
        Route::delete('/conceptos/{concepto}', [ConceptoController::class, 'destroy'])->name('conceptos.destroy');

        Route::get('/actividades', [ActividadController::class, 'index'])->name('actividades.index');
        Route::get('/actividades/buscar', [ActividadController::class, 'buscar'])->name('actividades.buscar');
        Route::get('/actividades/nueva', [ActividadController::class, 'create'])->name('actividades.create');
        Route::post('/actividades', [ActividadController::class, 'store'])->name('actividades.store');
        Route::get('/actividades/{actividad}', [ActividadController::class, 'show'])->name('actividades.show');
        Route::get('/actividades/{actividad}/editar', [ActividadController::class, 'edit'])->name('actividades.edit');
        Route::put('/actividades/{actividad}', [ActividadController::class, 'update'])->name('actividades.update');
        Route::delete('/actividades/{actividad}', [ActividadController::class, 'destroy'])->name('actividades.destroy');
        Route::get('/actividades/{actividad}/generar', [ActividadController::class, 'generar'])->name('actividades.generar');
        Route::post('/actividades/{actividad}/generar', [ActividadController::class, 'generarStore'])->name('actividades.generar.store');

        Route::scopeBindings()->group(function () {
            Route::post('/actividades/{actividad}/costos', [ActividadController::class, 'guardarCosto'])->name('actividades.costos.store');
            Route::get('/actividades/{actividad}/costos/{costo}/editar', [ActividadController::class, 'editarCosto'])->name('actividades.costos.edit');
            Route::put('/actividades/{actividad}/costos/{costo}', [ActividadController::class, 'actualizarCosto'])->name('actividades.costos.update');
            Route::delete('/actividades/{actividad}/costos/{costo}', [ActividadController::class, 'borrarCosto'])->name('actividades.costos.destroy');
        });
    });
});
