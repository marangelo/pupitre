<?php

namespace App\Servicios\Cobros;

/** Lo que hizo GeneradorCargos: cuántos cargos creó, cuántos ya existían y avisos (p. ej. falta una tarifa). */
final class ResultadoGeneracion
{
    public int $creados = 0;

    public int $existentes = 0;

    /** @var list<string> */
    public array $avisos = [];

    public function avisar(string $texto): void
    {
        if (! in_array($texto, $this->avisos, true)) {
            $this->avisos[] = $texto;
        }
    }

    public function sumar(self $otro): void
    {
        $this->creados += $otro->creados;
        $this->existentes += $otro->existentes;
        foreach ($otro->avisos as $a) {
            $this->avisar($a);
        }
    }

    /** Mensaje para mostrar al usuario. */
    public function mensaje(): string
    {
        $texto = match (true) {
            $this->creados === 0 && $this->existentes > 0 => 'No había cargos nuevos que generar: ya estaban todos.',
            $this->creados === 0 => 'No se generó ningún cargo.',
            $this->creados === 1 => 'Se generó 1 cargo.',
            default => "Se generaron {$this->creados} cargos.",
        };

        if ($this->creados > 0 && $this->existentes > 0) {
            $texto .= " {$this->existentes} ya existían.";
        }

        return $texto;
    }
}
