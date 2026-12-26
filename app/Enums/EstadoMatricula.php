<?php

namespace App\Enums;

/** Valores del ENUM matriculas.estado (db/colegio.dbml, estado_matricula). */
enum EstadoMatricula: string
{
    case Pendiente = 'pendiente';
    case Activa = 'activa';
    case Retirada = 'retirada';
    case Finalizada = 'finalizada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Activa => 'Activa',
            self::Retirada => 'Retirada',
            self::Finalizada => 'Finalizada',
        };
    }
}
