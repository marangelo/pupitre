<?php

namespace App\Servicios\Academico;

/**
 * Revisa los rangos de una escala cualitativa (tabla escala_niveles).
 *
 * Reglas (docs/reglas-de-negocio.md):
 *  - cada nivel: 0 <= mínimo <= máximo <= 100;
 *  - los rangos no se cruzan ni dejan huecos, y cubren de 0 a 100.
 * Las notas que se convierten ya están redondeadas, así que los rangos son enteros: 60-75 y 76-89 no dejan hueco.
 */
final class RangosEscala
{
    public const MINIMO = 0;

    public const MAXIMO = 100;

    /**
     * Problemas encontrados, en español y listos para mostrar. Vacío si la escala está bien.
     *
     * @param  list<array{codigo?:string, minimo:int|string, maximo:int|string}>  $niveles
     * @return list<string>
     */
    public function problemas(array $niveles): array
    {
        if ($niveles === []) {
            return ['La escala necesita al menos un nivel.'];
        }

        $problemas = [];
        foreach ($niveles as $n) {
            $min = (int) $n['minimo'];
            $max = (int) $n['maximo'];
            $nombre = trim((string) ($n['codigo'] ?? '')) ?: "{$min}-{$max}";
            if ($min < self::MINIMO || $max > self::MAXIMO || $min > $max) {
                $problemas[] = "El nivel {$nombre} debe cumplir 0 ≤ mínimo ≤ máximo ≤ 100.";
            }
        }
        if ($problemas) {
            return $problemas;
        }

        usort($niveles, fn ($a, $b) => (int) $a['minimo'] <=> (int) $b['minimo']);

        $primero = $niveles[0];
        if ((int) $primero['minimo'] > self::MINIMO) {
            $problemas[] = 'Falta un nivel para las notas de 0 a '.((int) $primero['minimo'] - 1).'.';
        }

        for ($i = 1, $total = count($niveles); $i < $total; $i++) {
            $ant = $niveles[$i - 1];
            $act = $niveles[$i];
            $finAnterior = (int) $ant['maximo'];
            $inicio = (int) $act['minimo'];

            if ($inicio <= $finAnterior) {
                $problemas[] = 'Los niveles '.$this->nombre($ant).' y '.$this->nombre($act)." se cruzan (de {$inicio} a ".min($finAnterior, (int) $act['maximo']).').';
            } elseif ($inicio > $finAnterior + 1) {
                $problemas[] = 'Hay un hueco: ninguna nota de '.($finAnterior + 1).' a '.($inicio - 1).' tiene nivel.';
            }
        }

        $ultimoMax = max(array_map(fn ($n) => (int) $n['maximo'], $niveles));
        if ($ultimoMax < self::MAXIMO) {
            $problemas[] = 'Falta un nivel para las notas de '.($ultimoMax + 1).' a 100.';
        }

        return $problemas;
    }

    /** @param  array{codigo?:string, minimo:int|string, maximo:int|string}  $n */
    private function nombre(array $n): string
    {
        $codigo = trim((string) ($n['codigo'] ?? ''));

        return $codigo !== '' ? $codigo : ((int) $n['minimo']).'-'.((int) $n['maximo']);
    }
}
