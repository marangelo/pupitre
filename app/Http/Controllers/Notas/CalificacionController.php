<?php

namespace App\Http\Controllers\Notas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notas\CalificarRequest;
use App\Models\Calificacion;
use App\Models\Evaluacion;
use App\Servicios\Notas\CalculadoraNotas;
use Illuminate\Http\JsonResponse;

/**
 * Guardado de una celda de la planilla (fetch). Registra quién y cuándo la ingresó o la cambió.
 * Responde con la nota del corte recalculada del alumno (no se guarda: regla 4).
 */
class CalificacionController extends Controller
{
    public function guardar(CalificarRequest $request, Evaluacion $evaluacion, CalculadoraNotas $calculadora): JsonResponse
    {
        $matriculaId = (int) $request->validated('matricula_id');
        $puntos = $request->validated('puntos');
        $usuario = $request->user();

        $actual = Calificacion::query()->where('evaluacion_id', $evaluacion->id)->where('matricula_id', $matriculaId)->first();

        if ($puntos === null) {
            // Vacío = sin calificar (cuenta 0 en la nota del corte).
            $actual?->delete();
        } elseif ($actual) {
            if ((float) $actual->puntos !== (float) $puntos) {
                $actual->update(['puntos' => $puntos, 'modificado_por' => $usuario->id, 'modificado_en' => now()]);
            }
        } else {
            Calificacion::create([
                'evaluacion_id' => $evaluacion->id,
                'matricula_id' => $matriculaId,
                'puntos' => $puntos,
                'registrado_por' => $usuario->id,
                'registrado_en' => now(),
            ]);
        }

        $nota = $calculadora->notaDelCorte([$matriculaId], $evaluacion->materia_id, $evaluacion->corte_id)[$matriculaId] ?? null;

        return response()->json([
            'ok' => true,
            'puntos' => $puntos === null ? null : cantidad($puntos),
            'nota_corte' => $nota === null ? null : CalculadoraNotas::redondear($nota),
            'nota_corte_exacta' => $nota === null ? null : round($nota, 2),
        ]);
    }
}
