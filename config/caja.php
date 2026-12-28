<?php

/*
 * Caja: apertura, cierre y salidas de efectivo (App\Servicios\Cobros\Caja).
 * Confirmado dic. 2026: se cobra siempre con caja abierta (la abre la cajera o un administrador), el
 * efectivo se cuenta por billetes y monedas, hay salidas de efectivo, y se reciben córdobas y dólares
 * con el tipo de cambio fijado al abrir la caja; el vuelto se da en córdobas.
 */
return [
    // Billetes y monedas que se cuentan, de mayor a menor.
    'denominaciones' => [
        'NIO' => [1000, 500, 200, 100, 50, 20, 10, 5, 1, 0.5, 0.25, 0.1],
        'USD' => [100, 50, 20, 10, 5, 1],
    ],

    // Tipo de cambio que se propone al abrir si no hay una caja anterior (C$ por US$1).
    'tipo_cambio_inicial' => 36.6243,
];
