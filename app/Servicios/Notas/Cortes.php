<?php

namespace App\Servicios\Notas;

use App\Models\Corte;
use Illuminate\Support\Collection;

/** Cortes de un año y cuál mostrar por defecto. */
final class Cortes
{
    /**
     * Cortes del periodo, del 1 al 4.
     *
     * @param  list<int>|int  $periodoIds
     * @return Collection<int, Corte> (cada uno con periodo_id)
     */
    public function delPeriodo(array|int $periodoIds): Collection
    {
        return Corte::query()
            ->join('semestres', 'semestres.id', '=', 'cortes.semestre_id')
            ->whereIn('semestres.periodo_id', (array) $periodoIds)
            ->orderBy('cortes.numero')
            ->get(['cortes.*', 'semestres.periodo_id']);
    }

    /**
     * El pedido si es de la lista; si no, el corte abierto que contiene hoy, el primer abierto o el último.
     *
     * @param  Collection<int, Corte>  $cortes
     */
    public function elegir(Collection $cortes, mixed $pedido = null): ?Corte
    {
        if ($pedido !== null && ($c = $cortes->firstWhere('id', (int) $pedido))) {
            return $c;
        }
        $hoy = today();

        return $cortes->first(fn (Corte $c) => ! $c->cerrado && $c->fecha_inicio->lte($hoy) && $c->fecha_fin->gte($hoy))
            ?? $cortes->first(fn (Corte $c) => ! $c->cerrado)
            ?? $cortes->last();
    }
}
