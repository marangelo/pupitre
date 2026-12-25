<?php

namespace App\Servicios\Notas;

use App\Models\Asignacion;
use App\Models\Evaluacion;
use App\Models\SeccionGuia;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;

/**
 * Quién puede poner notas y asistencia (docs/reglas-de-negocio.md, Permisos; AGENTS.md regla 2).
 *
 *  - Notas: el usuario tiene docente_id y existe una asignación VIGENTE de esa sección y materia.
 *    Ser docente guía no da permiso para poner notas de otras materias.
 *  - Asistencia (supuesto, config notas.asistencia_solo_guia): el docente guía vigente de la sección.
 *
 * Todo se comprueba en el servidor; los métodos autorizar* responden 403 si no se cumple.
 */
final class PermisosNotas
{
    /** Asignaciones vigentes del docente de la cuenta (vacío si la cuenta no es de un docente). @return Builder<Asignacion> */
    public function asignacionesVigentes(Usuario $usuario): Builder
    {
        return Asignacion::query()
            ->where('asignaciones.docente_id', $usuario->docente_id ?? 0)
            ->vigentes();
    }

    public function asignacionVigente(Usuario $usuario, int $seccionId, int $materiaId): ?Asignacion
    {
        if (! $usuario->docente_id) {
            return null;
        }

        return $this->asignacionesVigentes($usuario)
            ->where('seccion_id', $seccionId)
            ->where('materia_id', $materiaId)
            ->first();
    }

    public function puedeCalificar(Usuario $usuario, int $seccionId, int $materiaId): bool
    {
        return $this->asignacionVigente($usuario, $seccionId, $materiaId) !== null;
    }

    /** La asignación es del docente de la cuenta y está vigente hoy. */
    public function autorizarAsignacion(Usuario $usuario, Asignacion $asignacion): void
    {
        $vigente = $usuario->docente_id
            && (int) $asignacion->docente_id === (int) $usuario->docente_id
            && $asignacion->fecha_inicio->lte(today())
            && ($asignacion->fecha_fin === null || $asignacion->fecha_fin->gte(today()));

        abort_unless($vigente, 403, 'Solo el docente con la asignación vigente de esta clase puede cambiar sus notas.');
    }

    /** Devuelve la asignación vigente que permite tocar la evaluación (403 si no hay). */
    public function autorizarEvaluacion(Usuario $usuario, Evaluacion $evaluacion): Asignacion
    {
        $asignacion = $this->asignacionVigente($usuario, $evaluacion->seccion_id, $evaluacion->materia_id);
        abort_if($asignacion === null, 403, 'Solo el docente con la asignación vigente de esta clase puede cambiar sus notas.');

        return $asignacion;
    }

    /** Secciones de las que el docente de la cuenta es guía hoy. @return Builder<SeccionGuia> */
    public function guiasVigentes(Usuario $usuario): Builder
    {
        return SeccionGuia::query()
            ->where('seccion_guias.docente_id', $usuario->docente_id ?? 0)
            ->vigentes();
    }

    public function esGuia(Usuario $usuario, int $seccionId): bool
    {
        return $usuario->docente_id !== null
            && $this->guiasVigentes($usuario)->where('seccion_id', $seccionId)->exists();
    }

    public function autorizarAsistencia(Usuario $usuario, int $seccionId): void
    {
        abort_unless($this->esGuia($usuario, $seccionId), 403, 'La asistencia la ingresa el docente guía de la sección.');
    }
}
