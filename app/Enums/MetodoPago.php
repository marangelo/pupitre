<?php

namespace App\Enums;

/** Valores del ENUM pagos.metodo (db/colegio.dbml, metodo_pago). */
enum MetodoPago: string
{
    case Efectivo = 'efectivo';
    case Transferencia = 'transferencia';
    case Deposito = 'deposito';
    case Tarjeta = 'tarjeta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Efectivo => 'Efectivo',
            self::Transferencia => 'Transferencia',
            self::Deposito => 'Depósito',
            self::Tarjeta => 'Tarjeta',
        };
    }
}
