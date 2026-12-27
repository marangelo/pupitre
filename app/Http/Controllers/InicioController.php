<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Asignacion;
use App\Models\ConceptoCobro;
use App\Models\Corte;
use App\Models\Docente;
use App\Models\Escala;
use App\Models\Grado;
use App\Models\Matricula;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use App\Models\SeccionGuia;
use App\Models\Tarifa;
use App\Servicios\Academico\PeriodoActual;
use App\Servicios\Cobros\Saldos;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Panel de inicio según los roles del usuario (puede tener varios: se muestran todos sus bloques).
 * Solo conteos y sumas en SQL: nunca se traen listas completas.
 */
class InicioController extends Controller
{
    public function __invoke(PeriodoActual $periodoActual, Saldos $saldos)
    {
        $usuario = auth()->user();

        // Un encargado sin otro rol va directo a "Mis hijos".
        if ($usuario->tieneRol('encargado') && ! $usuario->tieneRol('administrador', 'caja', 'docente') && Route::has('portal.index')) {
            return redirect()->route('portal.index');
        }

        $periodo = $periodoActual->obtener();

        return view('inicio', [
            'usuario' => $usuario,
            'periodo' => $periodo,
            'admin' => $usuario->tieneRol('administrador') ? $this->administrador($periodo, $saldos) : null,
            'caja' => $usuario->tieneRol('caja', 'administrador') ? $this->caja() : null,
            'docente' => $usuario->tieneRol('docente') ? $this->docente($usuario->docente_id) : null,
        ]);
    }

    /** Cifras del año y la guía de primeros pasos (qué falta configurar). */
    private function administrador(?PeriodoLectivo $periodo, Saldos $saldos): array
    {
        $pid = $periodo?->id;

        $cifras = [
            'matriculados' => $pid ? Matricula::where('periodo_id', $pid)->activas()->count() : 0,
            'secciones' => $pid ? Seccion::where('periodo_id', $pid)->count() : 0,
            'docentes' => Docente::where('activo', true)->count(),
            'vencido' => 0.0,
            'saldo' => 0.0,
        ];

        if ($pid) {
            $t = DB::query()->fromSub($saldos->consultaTotalesDePeriodo($pid), 't')
                ->selectRaw('COALESCE(SUM(t.saldo), 0) AS saldo, COALESCE(SUM(t.vencido), 0) AS vencido')->first();
            $cifras['saldo'] = (float) $t->saldo;
            $cifras['vencido'] = (float) $t->vencido;
        }

        $cortesAbiertos = $pid ? Corte::query()->whereHas('semestre', fn ($q) => $q->where('periodo_id', $pid))->where('cerrado', false)->count() : 0;

        // Primeros pasos: cada uno se marca hecho con un conteo.
        $pasos = [
            ['texto' => 'Crear el año lectivo', 'ayuda' => 'Con sus 2 semestres, 4 cortes y el 70/30', 'ruta' => 'periodos.index',
                'hecho' => $pid !== null && $periodo->semestres()->exists() && $periodo->componentesNota()->exists()],
            ['texto' => 'Escalas de calificación', 'ayuda' => 'AA, AS, AE/AF, AI', 'ruta' => 'materias.index', 'hecho' => Escala::query()->exists()],
            ['texto' => 'Grados y su plan de estudio', 'ayuda' => 'Qué materias lleva cada grado', 'ruta' => 'grados.index',
                'hecho' => Grado::query()->whereHas('materias')->exists()],
            ['texto' => 'Secciones del año', 'ayuda' => 'Con su cupo', 'ruta' => 'secciones.index', 'hecho' => $cifras['secciones'] > 0],
            ['texto' => 'Docentes', 'ayuda' => 'Y asignarlos a sección y materia', 'ruta' => 'docentes.index', 'hecho' => $cifras['docentes'] > 0],
            ['texto' => 'Docentes por sección', 'ayuda' => 'Materias y guía de cada sección', 'ruta' => 'asignaciones.index',
                'hecho' => $pid !== null && Asignacion::query()->vigentes()->whereHas('seccion', fn ($q) => $q->where('periodo_id', $pid))->exists()],
            ['texto' => 'Cobros del año', 'ayuda' => 'Matrícula, mensualidad, actividades y otros', 'ruta' => 'catalogo.index',
                'hecho' => ConceptoCobro::query()->exists() && $pid !== null && Tarifa::where('periodo_id', $pid)->exists()],
            ['texto' => 'Alumnos y matrículas', 'ayuda' => 'Registrar una vez, matricular cada año', 'ruta' => 'matriculas.index',
                'hecho' => Alumno::query()->exists() && $cifras['matriculados'] > 0],
        ];
        $pasos = array_values(array_filter($pasos, fn ($p) => Route::has($p['ruta'])));

        return ['cifras' => $cifras, 'cortesAbiertos' => $cortesAbiertos, 'pasos' => $pasos];
    }

    /** Lo cobrado hoy (recibos no anulados). */
    private function caja(): array
    {
        // El total de un recibo es la suma de sus detalles (pagos no guarda el monto).
        $hoy = DB::table('pagos as p')
            ->leftJoin('pago_detalles as d', 'd.pago_id', '=', 'p.id')
            ->where('p.anulado', false)->where('p.fecha_pago', today()->toDateString())
            ->selectRaw('COUNT(DISTINCT p.id) AS recibos, COALESCE(SUM(d.monto_aplicado), 0) AS total')->first();

        return ['recibos' => (int) $hoy->recibos, 'total' => (float) $hoy->total];
    }

    /** Clases vigentes del docente y secciones donde es guía. */
    private function docente(?int $docenteId): array
    {
        if (! $docenteId) {
            return ['clases' => 0, 'secciones' => 0, 'guia' => 0, 'sinFicha' => true];
        }

        $clases = Asignacion::query()->vigentes()->where('docente_id', $docenteId);

        return [
            'clases' => (clone $clases)->count(),
            'secciones' => (clone $clases)->distinct()->count('seccion_id'),
            'guia' => SeccionGuia::query()->vigentes()->where('docente_id', $docenteId)->count(),
            'sinFicha' => false,
        ];
    }
}
