<?php

namespace App\Support;

use App\Models\Usuario;
use Illuminate\Support\Facades\Route;

/** Menú de config/acm.php filtrado para un usuario: por rol y solo con rutas que existen. */
final class Menu
{
    /** @return list<array{grupo: ?string, items: list<array<string, mixed>>}> */
    public static function para(?Usuario $usuario): array
    {
        $grupos = [];
        foreach (config('acm.menu', []) as $grupo) {
            $items = array_values(array_filter($grupo['items'], fn (array $item) => Route::has($item['ruta'])
                && (empty($item['roles']) || $usuario?->tieneRol(...$item['roles']))));

            if ($items) {
                $grupos[] = ['grupo' => $grupo['grupo'], 'items' => $items];
            }
        }

        return $grupos;
    }

    /** Ítems de la barra inferior del teléfono (los marcados 'movil', máx. 4). */
    public static function movil(array $grupos): array
    {
        $items = array_merge(...array_map(fn ($g) => $g['items'], $grupos ?: [['items' => []]]));

        return array_slice(array_values(array_filter($items, fn ($i) => ! empty($i['movil']))), 0, 4);
    }
}
