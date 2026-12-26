<?php

namespace App\Enums;

/** Valores del ENUM matriculas.tipo (db/colegio.dbml, tipo_ingreso). */
enum TipoIngreso: string
{
    case Nuevo = 'nuevo';
    case Continuidad = 'continuidad';
    case Reingreso = 'reingreso';
    case Traslado = 'traslado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Nuevo => 'Nuevo ingreso',
            self::Continuidad => 'Continuidad',
            self::Reingreso => 'Reingreso',
            self::Traslado => 'Traslado',
        };
    }
}
