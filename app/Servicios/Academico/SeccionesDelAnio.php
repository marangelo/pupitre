<?php

namespace App\Servicios\Academico;

use App\Models\Grado;
use App\Models\PeriodoLectivo;
use App\Models\Seccion;
use Illuminate\Support\Facades\DB;

/**
 * Secciones de cada grado en un año. Al crear el año se abre la de cada grado
 * (config academico.abrir_seccion_por_grado); el límite opcional es academico.secciones_por_grado.
 */
class SeccionesDelAnio
{
    /** Máximo de secciones por grado y año; null = sin límite. */
    public static function limite(): ?int
    {
        $n = config('academico.secciones_por_grado');

        return $n ? (int) $n : null;
    }

    /** Grados (id => nombre) que aún no tienen sección en el año. */
    public function gradosSinSeccion(PeriodoLectivo $periodo): array
    {
        return Grado::query()
            ->whereDoesntHave('secciones', fn ($q) => $q->where('periodo_id', $periodo->id))
            ->orderBy('orden')
            ->pluck('nombre', 'id')
            ->all();
    }

    /** Abre la sección de cada grado que no la tiene. Devuelve cuántas creó. */
    public function crearFaltantes(PeriodoLectivo $periodo): int
    {
        $grados = array_keys($this->gradosSinSeccion($periodo));

        DB::transaction(function () use ($grados, $periodo) {
            foreach ($grados as $gradoId) {
                Seccion::create([
                    'periodo_id' => $periodo->id,
                    'grado_id' => $gradoId,
                    'nombre' => config('academico.nombre_seccion', 'A'),
                    'cupo_maximo' => config('academico.cupo_sugerido', 30),
                ]);
            }
        });

        return count($grados);
    }
}
