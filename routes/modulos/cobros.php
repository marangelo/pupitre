<?php

use App\Http\Controllers\Cobros\ActividadController;
use App\Http\Controllers\Cobros\CajaController;
use App\Http\Controllers\Cobros\CatalogoController;
use App\Http\Controllers\Cobros\ConceptoController;
use App\Http\Controllers\Cobros\CuentaController;
use App\Http\Controllers\Cobros\PagoController;
use App\Http\Controllers\Cobros\TarifaController;
use Illuminate\Support\Facades\Route;

/*
 * Módulo Cobros. Cargos = lo que se debe; pagos = lo que se recibe (regla 6).
 * Cobros del año (conceptos, tarifas y actividades en una pantalla), descuentos, anulaciones: administrador.
 * Estado de cuenta, caja (abrir, salidas, cerrar), registrar pagos y agregar al alumno un cobro definido:
 * administrador y caja. Revisar cierres de caja: administrador.
 */

Route::prefix('cobros')->group(function () {
    // ---------- Administrador y caja ----------
    Route::middleware('rol:administrador,caja')->group(function () {
        Route::get('/cuentas', [CuentaController::class, 'index'])->name('cuentas.index');
        Route::get('/cuentas/buscar', [CuentaController::class, 'buscar'])->name('cuentas.buscar');
        Route::get('/cuentas/alumno/{alumno}', [CuentaController::class, 'alumno'])->name('cuentas.alumno');
        Route::get('/cuentas/familia/{encargado}', [CuentaController::class, 'encargado'])->name('cuentas.encargado');
        Route::post('/cuentas/matricula/{matricula}/generar', [CuentaController::class, 'generar'])->name('cuentas.generar');

        // Caja: apertura, salidas y cierre (cada quien la suya; el administrador, todas).
        Route::get('/caja', [CajaController::class, 'index'])->name('caja.index');
        Route::get('/caja/historial', [CajaController::class, 'historial'])->name('caja.historial');
        Route::post('/caja/abrir', [CajaController::class, 'abrir'])->name('caja.abrir');
        Route::get('/caja/{turno}', [CajaController::class, 'show'])->name('caja.show');
        Route::get('/caja/{turno}/cierre', [CajaController::class, 'cierre'])->name('caja.cierre');
        Route::post('/caja/{turno}/cerrar', [CajaController::class, 'cerrar'])->name('caja.cerrar');
        Route::post('/caja/{turno}/salidas', [CajaController::class, 'salida'])->name('caja.salida');
        Route::post('/caja/salidas/{salida}/anular', [CajaController::class, 'anularSalida'])->name('caja.salida.anular');

        Route::get('/pagos', [PagoController::class, 'index'])->name('pagos.index');
        Route::get('/pagos/buscar', [PagoController::class, 'buscar'])->name('pagos.buscar');
        Route::get('/pagos/nuevo', [PagoController::class, 'create'])->name('pagos.create');
        Route::post('/pagos', [PagoController::class, 'store'])->name('pagos.store');
        Route::post('/pagos/agregar-cobro', [PagoController::class, 'agregarCobro'])->name('pagos.agregar');
        Route::get('/pagos/{pago}', [PagoController::class, 'show'])->name('pagos.show');
    });

    // ---------- Solo administrador ----------
    Route::middleware('rol:administrador')->group(function () {
        Route::post('/cuentas/generar-seccion', [CuentaController::class, 'generarSeccion'])->name('cuentas.generar-seccion');
        Route::post('/cuentas/cargo/{cargo}/descuento', [CuentaController::class, 'descuento'])->name('cuentas.descuento');
        Route::post('/cuentas/cargo/{cargo}/anular', [CuentaController::class, 'anular'])->name('cuentas.anular');

        Route::post('/pagos/{pago}/anular', [PagoController::class, 'anular'])->name('pagos.anular');
        Route::post('/caja/{turno}/revisar', [CajaController::class, 'revisar'])->name('caja.revisar');

        Route::get('/catalogo', [CatalogoController::class, 'index'])->name('catalogo.index');
        Route::post('/catalogo', [CatalogoController::class, 'store'])->name('catalogo.store');
        Route::put('/catalogo/concepto/{concepto}', [CatalogoController::class, 'updateConcepto'])->name('catalogo.concepto.update');
        Route::put('/catalogo/actividad/{actividad}', [CatalogoController::class, 'updateActividad'])->name('catalogo.actividad.update');
        Route::post('/catalogo/anticipada', [CatalogoController::class, 'guardarAnticipada'])->name('catalogo.anticipada');

        // Pantallas anteriores: ahora todo está en Cobros del año.
        Route::get('/tarifas', fn (\Illuminate\Http\Request $r) => redirect()->route('catalogo.index', $r->only('periodo')))->name('tarifas.index');
        Route::post('/tarifas/copiar', [TarifaController::class, 'copiar'])->name('tarifas.copiar');

        Route::patch('/conceptos/{concepto}/estado', [ConceptoController::class, 'estado'])->name('conceptos.estado');
        Route::delete('/conceptos/{concepto}', [ConceptoController::class, 'destroy'])->name('conceptos.destroy');

        Route::get('/actividades', fn (\Illuminate\Http\Request $r) => redirect()->route('catalogo.index', $r->only('periodo')))->name('actividades.index');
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
