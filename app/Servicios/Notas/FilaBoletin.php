<?php

namespace App\Servicios\Notas;

/**
 * Una clase (materia) del boletín de una matrícula.
 *
 * Guarda las notas de corte SIN redondear (regla 5). Semestre y final se calculan
 * aquí a partir de ellas y solo se redondean para mostrarlos:
 *   - semestre = promedio de sus 2 cortes;
 *   - final    = promedio de los 4 cortes, redondeado solo al final (nunca de semestres redondeados);
 *   - nivel    = escala de la materia aplicada a la nota final ya redondeada.
 */
final class FilaBoletin
{
    /**
     * @param  array<int, float|null>  $cortes  número de corte (1..4) => nota sin redondear; null = sin evaluaciones (o corte no incluido)
     * @param  list<array{codigo:string, nombre:string, minimo:int, maximo:int}>  $niveles  niveles de la escala de la materia
     */
    public function __construct(
        public readonly int $materiaId,
        public readonly string $materia,
        public readonly array $cortes,
        private readonly array $niveles = [],
    ) {}

    public function corte(int $numero): ?float
    {
        return $this->cortes[$numero] ?? null;
    }

    public function corteRedondeado(int $numero): ?int
    {
        $nota = $this->corte($numero);

        return $nota === null ? null : CalculadoraNotas::redondear($nota);
    }

    /** Promedio de los 2 cortes del semestre (1: cortes 1 y 2; 2: cortes 3 y 4). Null si falta alguno. */
    public function semestre(int $numero): ?float
    {
        $a = $this->corte($numero * 2 - 1);
        $b = $this->corte($numero * 2);

        return $a === null || $b === null ? null : ($a + $b) / 2;
    }

    public function semestreRedondeado(int $numero): ?int
    {
        $nota = $this->semestre($numero);

        return $nota === null ? null : CalculadoraNotas::redondear($nota);
    }

    /** Promedio de los 4 cortes sin redondear. Null si falta alguno. */
    public function final(): ?float
    {
        $notas = array_map(fn (int $n) => $this->corte($n), [1, 2, 3, 4]);

        return in_array(null, $notas, true) ? null : array_sum($notas) / 4;
    }

    public function finalRedondeado(): ?int
    {
        $nota = $this->final();

        return $nota === null ? null : CalculadoraNotas::redondear($nota);
    }

    /** Promedio de los cortes que ya tienen nota (para "a la fecha" mientras el año no termina). */
    public function promedioParcial(): ?float
    {
        $notas = array_values(array_filter($this->cortes, fn ($n) => $n !== null));

        return $notas ? array_sum($notas) / count($notas) : null;
    }

    public function tieneNotas(): bool
    {
        return $this->promedioParcial() !== null;
    }

    /** Nivel cualitativo de la nota final redondeada. @return array{codigo:string, nombre:string}|null */
    public function nivel(): ?array
    {
        return CalculadoraNotas::nivelPara($this->niveles, $this->finalRedondeado());
    }

    /** Aprueba si la nota final redondeada llega a la mínima del año. Null si aún no hay final. */
    public function aprobada(float $notaMinima): ?bool
    {
        $final = $this->finalRedondeado();

        return $final === null ? null : $final >= $notaMinima;
    }
}
