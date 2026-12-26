<?php

namespace App\Http\Controllers\Matricula;

use App\Http\Controllers\Controller;
use App\Http\Requests\Matricula\ReinscribirRequest;
use App\Models\Seccion;
use App\Servicios\Matricula\AniosLectivos;
use App\Servicios\Matricula\Cupos;
use App\Servicios\Matricula\Reinscripcion;
use Illuminate\Http\Request;

/**
 * "Pasar a continuidad" (inicio de año): elegir una sección del año anterior, marcar a sus alumnos
 * y matricularlos como continuidad en una sección del año nuevo, sin duplicados ni pasar el cupo.
 */
class ReinscripcionController extends Controller
{
    public function create(Request $request, AniosLectivos $anios, Cupos $cupos, Reinscripcion $reinscripcion)
    {
        $destino = $anios->elegido($request->query('periodo'));
        $origen = $destino ? $anios->anterior($destino) : null;

        $seccionesOrigen = $origen ? $cupos->delAnio($origen->id) : collect();
        $seccionesDestino = $destino ? $cupos->delAnio($destino->id) : collect();

        $seccionOrigen = $seccionesOrigen->firstWhere('id', (int) $request->query('origen'));
        $seccionDestino = $seccionesDestino->firstWhere('id', (int) $request->query('destino'))
            ?? ($seccionOrigen ? $this->sugerirDestino($seccionOrigen, $seccionesDestino) : null);

        return view('matricula.matriculas.continuidad', [
            'destino' => $destino,
            'origen' => $origen,
            'periodos' => $anios->opciones(),
            'seccionesOrigen' => $seccionesOrigen,
            'seccionesDestino' => $seccionesDestino,
            'seccionOrigen' => $seccionOrigen,
            'seccionDestino' => $seccionDestino,
            'candidatos' => $seccionOrigen ? $reinscripcion->candidatos($seccionOrigen, $destino->id) : collect(),
        ]);
    }

    public function store(ReinscribirRequest $request, Reinscripcion $reinscripcion)
    {
        $origen = Seccion::query()->findOrFail($request->integer('seccion_origen_id'));
        $destino = Seccion::query()->with('grado:id,nombre')->findOrFail($request->integer('seccion_destino_id'));

        $r = $reinscripcion->ejecutar($origen, $destino, $request->input('alumnos', []), $request->date('fecha_matricula'));

        $mensaje = match ($r['creadas']) {
            0 => 'No se matriculó a nadie',
            1 => 'Se matriculó 1 alumno',
            default => "Se matricularon {$r['creadas']} alumnos",
        }.' en '.Cupos::nombre($destino).'.';
        if ($r['omitidas']) {
            $mensaje .= " {$r['omitidas']} ya tenían matrícula o no correspondían.";
        }

        return redirect()->route('matriculas.index', ['periodo' => $destino->periodo_id, 'seccion' => $destino->id])->with('ok', $mensaje);
    }

    /** Sección del grado siguiente con el mismo nombre (Primero A → Segundo A), si existe. */
    private function sugerirDestino(Seccion $origen, $secciones): ?Seccion
    {
        $siguiente = $secciones
            ->filter(fn (Seccion $s) => $s->grado->orden > $origen->grado->orden)
            ->sortBy(fn (Seccion $s) => $s->grado->orden)
            ->first()?->grado->orden;

        return $secciones->first(fn (Seccion $s) => $s->grado->orden === $siguiente && $s->nombre === $origen->nombre);
    }
}
