<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Parámetros de un listado con fetch (initListado en resources/js/ui.js): q, f, per, page, o, d.
 *
 *   $l = Listado::desde($request, filtros: ['todos', 'activos'], ordenes: ['nombre' => 'apellidos']);
 *   $query->when($l->q !== '', …)->orderBy($l->columnaOrden('apellidos'), $l->direccion())->paginate($l->per);
 *   return view('x._resultados', $l->datos(['alumnos' => $pagina, 'contadores' => [...]]));
 */
final class Listado
{
    public const POR_PAGINA = [10, 25, 50];

    /** @param  array<string, string>  $ordenes  campo del encabezado => columna real */
    private function __construct(
        public readonly string $q,
        public readonly string $f,
        public readonly int $per,
        public readonly ?Orden $orden,
        private readonly array $ordenes,
    ) {}

    /**
     * @param  list<string>  $filtros  el primero es el de por defecto
     * @param  array<string, string>  $ordenes
     */
    public static function desde(Request $request, array $filtros = [], array $ordenes = [], int $porDefecto = 25): self
    {
        $f = (string) $request->query('f', $filtros[0] ?? '');
        $per = (int) $request->query('per', $porDefecto);

        return new self(
            q: trim((string) $request->query('q', '')),
            f: $filtros && ! in_array($f, $filtros, true) ? $filtros[0] : $f,
            per: in_array($per, self::POR_PAGINA, true) ? $per : $porDefecto,
            orden: Orden::desde($request, array_keys($ordenes)),
            ordenes: $ordenes,
        );
    }

    /** Columna real por la que ordenar (nunca la que manda el usuario). */
    public function columnaOrden(string $porDefecto): string
    {
        return $this->orden ? $this->ordenes[$this->orden->campo] : $porDefecto;
    }

    public function direccion(string $porDefecto = 'asc'): string
    {
        return $this->orden?->dir() ?? $porDefecto;
    }

    /** Datos para la vista: q, f, per, orden + lo que se agregue. @return array<string, mixed> */
    public function datos(array $extra = []): array
    {
        return ['q' => $this->q, 'f' => $this->f, 'per' => $this->per, 'orden' => $this->orden] + $extra;
    }
}
