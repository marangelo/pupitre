<?php

namespace App\Enums;

/** Valores del ENUM conceptos_cobro.tipo (db/colegio.dbml, tipo_concepto). */
enum TipoConcepto: string
{
    case Matricula = 'matricula';
    case Papeleria = 'papeleria';
    case Mensualidad = 'mensualidad';
    case Actividad = 'actividad';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Matricula => 'Matrícula',
            self::Papeleria => 'Papelería',
            self::Mensualidad => 'Mensualidad',
            self::Actividad => 'Actividad',
            self::Otro => 'Otro',
        };
    }
}
