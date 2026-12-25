<?php

namespace App\Http\Controllers\Academico;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academico\EscalaRequest;
use App\Models\Escala;
use Illuminate\Support\Facades\DB;

/**
 * Escalas cualitativas (tablas escalas y escala_niveles). Se listan en la pantalla Materias y escalas.
 * Los niveles se guardan juntos con la escala; nada apunta a un nivel, así que se reemplazan.
 */
class EscalaController extends Controller
{
    public function create()
    {
        return view('academico.escalas.form', ['escala' => new Escala, 'niveles' => []]);
    }

    public function store(EscalaRequest $request)
    {
        $escala = DB::transaction(function () use ($request) {
            $escala = Escala::create(['nombre' => $request->validated('nombre')]);
            $escala->niveles()->createMany($request->niveles());

            return $escala;
        });

        return redirect()->route('materias.index')->with('ok', "Se creó la escala {$escala->nombre}.");
    }

    public function edit(Escala $escala)
    {
        $niveles = $escala->niveles()->orderByDesc('minimo')->get(['codigo', 'nombre', 'minimo', 'maximo'])->toArray();

        return view('academico.escalas.form', ['escala' => $escala, 'niveles' => $niveles]);
    }

    public function update(EscalaRequest $request, Escala $escala)
    {
        DB::transaction(function () use ($request, $escala) {
            $escala->update(['nombre' => $request->validated('nombre')]);
            $escala->niveles()->delete();
            $escala->niveles()->createMany($request->niveles());
        });

        return redirect()->route('materias.index')->with('ok', "Se guardó la escala {$escala->nombre}.");
    }

    public function destroy(Escala $escala)
    {
        $usos = $escala->materias()->count();
        if ($usos) {
            return back()->with('aviso', "No se puede eliminar {$escala->nombre}: la usan {$usos} ".($usos === 1 ? 'materia' : 'materias').'.');
        }

        DB::transaction(function () use ($escala) {
            $escala->niveles()->delete();
            $escala->delete();
        });

        return redirect()->route('materias.index')->with('ok', "Se eliminó la escala {$escala->nombre}.");
    }

    /** Crea las dos escalas confirmadas del colegio (config/academico.php) que aún no existan. */
    public function colegio()
    {
        $creadas = DB::transaction(function () {
            $creadas = [];
            foreach (config('academico.escalas_colegio', []) as $nombre => $niveles) {
                if (Escala::where('nombre', $nombre)->exists()) {
                    continue;
                }
                Escala::create(['nombre' => $nombre])->niveles()->createMany($niveles);
                $creadas[] = $nombre;
            }

            return $creadas;
        });

        return redirect()->route('materias.index')->with(...($creadas
            ? ['ok', 'Se crearon las escalas: '.implode(' y ', $creadas).'.']
            : ['aviso', 'Las escalas del colegio ya existían.']));
    }
}
