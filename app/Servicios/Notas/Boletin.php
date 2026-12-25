<?php

namespace App\Servicios\Notas;

/**
 * Boletín de una matrícula: clases × (C1, C2, Sem I, C3, C4, Sem II, Final, Nivel) + asistencia por corte.
 * Lo arma CalculadoraNotas; no se guarda (regla 4).
 */
final class Boletin
{
    /**
     * @param  list<FilaBoletin>  $filas  en el orden del boletín (materias.orden_boletin)
     * @param  array<int, array{asistencia:float, puntualidad:float, inasistencias:int}>  $asistencias  número de corte => totales
     * @param  array<int, bool>  $cortes  número de corte => cerrado (solo los cortes incluidos)
     */
    public function __construct(
        public readonly int $matriculaId,
        public readonly string $alumno,
        public readonly string $codigo,
        public readonly string $seccion,
        public readonly string $periodo,
        public readonly string $estado,
        public readonly float $notaMinima,
        public readonly array $filas,
        public readonly array $asistencias,
        public readonly array $cortes,
        public readonly bool $soloCerrados,
    ) {}

    public function incluyeCorte(int $numero): bool
    {
        return array_key_exists($numero, $this->cortes);
    }

    /** Clases con nota final por debajo de la mínima (solo cuando ya hay final). @return list<FilaBoletin> */
    public function reprobadas(): array
    {
        return array_values(array_filter($this->filas, fn (FilaBoletin $f) => $f->aprobada($this->notaMinima) === false));
    }

    public function tieneNotas(): bool
    {
        foreach ($this->filas as $fila) {
            if ($fila->tieneNotas()) {
                return true;
            }
        }

        return false;
    }
}
