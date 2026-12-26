<?php

namespace App\Http\Controllers\Personas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Personas\VinculoRequest;
use App\Models\Alumno;
use App\Models\Encargado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Vínculo alumno ↔ encargado (alumno_encargados): parentesco, es_principal y acceso_en_linea.
 * Se puede hacer desde el expediente del alumno o desde el del encargado, en una ventana modal
 * (personas.vinculos._modal) que busca con ?parcial=1; la página buscar queda para quien no tiene JS.
 * acceso_en_linea decide si el encargado verá a ese alumno en el portal.
 */
class VinculoController extends Controller
{
    /** Desde el alumno: buscar un encargado ya registrado para vincularlo. */
    public function buscarEncargado(Request $request, Alumno $alumno)
    {
        $q = trim((string) $request->query('q', ''));
        $vinculados = DB::table('alumno_encargados')->where('alumno_id', $alumno->id)->pluck('encargado_id');

        $resultados = mb_strlen($q) < 2 ? collect() : Encargado::query()
            ->select(['id', 'documento', 'nombres', 'apellidos', 'telefono'])
            ->whereNotIn('id', $vinculados)
            ->where(fn (Builder $w) => $w
                ->where('documento', 'like', "%{$q}%")
                ->orWhere('apellidos', 'like', "%{$q}%")
                ->orWhere('nombres', 'like', "%{$q}%")
                ->orWhere(DB::raw("CONCAT(nombres, ' ', apellidos)"), 'like', "%{$q}%")
                ->orWhere('telefono', 'like', "%{$q}%"))
            ->orderBy('apellidos')->orderBy('nombres')
            ->limit(15)->get();

        return view($request->boolean('parcial') ? 'personas.vinculos._resultados' : 'personas.vinculos.buscar', [
            'desde' => 'alumno',
            'alumno' => $alumno,
            'encargado' => null,
            'q' => $q,
            'resultados' => $resultados,
        ]);
    }

    /** Desde el encargado: buscar un alumno para vincularlo. */
    public function buscarAlumno(Request $request, Encargado $encargado)
    {
        $q = trim((string) $request->query('q', ''));
        $vinculados = DB::table('alumno_encargados')->where('encargado_id', $encargado->id)->pluck('alumno_id');

        $resultados = mb_strlen($q) < 2 ? collect() : Alumno::query()
            ->select(['id', 'codigo', 'documento', 'nombres', 'apellidos', 'activo'])
            ->whereNotIn('id', $vinculados)
            ->where(fn (Builder $w) => $w
                ->where('documento', 'like', "%{$q}%")
                ->orWhere('codigo', 'like', "%{$q}%")
                ->orWhere('apellidos', 'like', "%{$q}%")
                ->orWhere('nombres', 'like', "%{$q}%")
                ->orWhere(DB::raw("CONCAT(nombres, ' ', apellidos)"), 'like', "%{$q}%"))
            ->orderBy('apellidos')->orderBy('nombres')
            ->limit(15)->get();

        return view($request->boolean('parcial') ? 'personas.vinculos._resultados' : 'personas.vinculos.buscar', [
            'desde' => 'encargado',
            'alumno' => null,
            'encargado' => $encargado,
            'q' => $q,
            'resultados' => $resultados,
        ]);
    }

    public function store(VinculoRequest $request)
    {
        $alumno = Alumno::query()->select(['id', 'nombres', 'apellidos'])->findOrFail($request->integer('alumno_id'));
        $encargado = Encargado::query()->select(['id', 'nombres', 'apellidos'])->findOrFail($request->integer('encargado_id'));

        $alumno->encargados()->attach($encargado->id, [
            'parentesco' => $request->validated('parentesco'),
            'es_principal' => $request->boolean('es_principal'),
            'acceso_en_linea' => $request->boolean('acceso_en_linea'),
        ]);

        return $this->volver($request->validated('volver'), $alumno, $encargado)
            ->with('ok', "Se vinculó a {$encargado->nombres} {$encargado->apellidos} con {$alumno->nombres} {$alumno->apellidos}.");
    }

    public function edit(Request $request, Alumno $alumno, Encargado $encargado)
    {
        $vinculado = $alumno->encargados()->whereKey($encargado->id)->first();
        abort_unless($vinculado, 404);

        return view('personas.vinculos.editar', [
            'alumno' => $alumno,
            'encargado' => $vinculado,
            'volver' => $request->query('volver') === 'encargado' ? 'encargado' : 'alumno',
        ]);
    }

    public function update(VinculoRequest $request, Alumno $alumno, Encargado $encargado)
    {
        $cambiados = $alumno->encargados()->updateExistingPivot($encargado->id, [
            'parentesco' => $request->validated('parentesco'),
            'es_principal' => $request->boolean('es_principal'),
            'acceso_en_linea' => $request->boolean('acceso_en_linea'),
        ]);
        abort_unless($cambiados || $alumno->encargados()->whereKey($encargado->id)->exists(), 404);

        return $this->volver($request->validated('volver'), $alumno, $encargado)->with('ok', 'Se guardó el vínculo.');
    }

    public function destroy(Request $request, Alumno $alumno, Encargado $encargado)
    {
        $alumno->encargados()->detach($encargado->id);

        return $this->volver($request->input('volver'), $alumno, $encargado)
            ->with('ok', "Se desvinculó a {$encargado->nombres} {$encargado->apellidos}. Ya no verá a {$alumno->nombres} en línea.");
    }

    private function volver(?string $volver, Alumno $alumno, Encargado $encargado)
    {
        return $volver === 'encargado'
            ? redirect()->route('encargados.show', $encargado)
            : redirect()->route('alumnos.show', $alumno);
    }
}
