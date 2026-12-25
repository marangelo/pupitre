<?php

namespace App\Enums;

/** Valores del ENUM sexo (alumnos.sexo, docentes.sexo, actividad_costos.sexo). */
enum Sexo: string
{
    case Femenino = 'femenino';
    case Masculino = 'masculino';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Femenino => 'Femenino',
            self::Masculino => 'Masculino',
        };
    }
}
