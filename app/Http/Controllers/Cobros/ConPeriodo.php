<?php

namespace App\Http\Controllers\Cobros;

use App\Models\PeriodoLectivo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Año lectivo elegido en las pantallas de cobros (?periodo=id; por defecto el que está en curso o el más reciente). */
trait ConPeriodo
{
    /** @return Collection<int, PeriodoLectivo> */
    protected function periodos(): Collection
    {
        return PeriodoLectivo::query()->orderByDesc('fecha_inicio')->get(['id', 'nombre', 'fecha_inicio', 'fecha_fin']);
    }

    protected function periodoElegido(Request $request, ?Collection $periodos = null): ?PeriodoLectivo
    {
        $periodos ??= $this->periodos();
        $id = (int) $request->query('periodo', 0);
        $hoy = Carbon::today();

        return $periodos->firstWhere('id', $id)
            ?? $periodos->first(fn (PeriodoLectivo $p) => $hoy->betweenIncluded($p->fecha_inicio, $p->fecha_fin))
            ?? $periodos->first();
    }
}
