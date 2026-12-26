<?php

/*
 * Opciones del módulo Matrícula que el colegio aún no confirmó (docs/pendientes.md).
 * Cada una trae la opción recomendada y se muestra como <x-supuesto> en la pantalla afectada.
 */
return [
    // Estado con el que nace una matrícula (individual o en grupo). Confirmado por el colegio (dic. 2026): activa.
    // 'activa': el alumno ya está en la sección. 'pendiente': reservada, falta confirmarla.
    'estado_inicial' => env('ACM_MATRICULA_ESTADO_INICIAL', 'activa'),

    // Estados que ocupan cupo en la sección. Confirmado por el colegio (dic. 2026): la retirada libera su lugar.
    'estados_que_ocupan_cupo' => ['pendiente', 'activa', 'finalizada'],
];
