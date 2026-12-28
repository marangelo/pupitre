<?php

namespace App\Enums;

/** Valores del ENUM moneda (db/colegio.dbml): pagos, conteos y salidas de caja. */
enum Moneda: string
{
    case Cordobas = 'NIO';
    case Dolares = 'USD';

    public function simbolo(): string
    {
        return match ($this) {
            self::Cordobas => 'C$',
            self::Dolares => 'US$',
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Cordobas => 'Córdobas',
            self::Dolares => 'Dólares',
        };
    }

    /** «C$1,234.50» / «US$100.00» */
    public function formato(float|string|int $monto): string
    {
        return $this->simbolo().number_format((float) $monto, 2);
    }
}
