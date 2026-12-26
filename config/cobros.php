<?php

/*
 * Opciones del módulo Cobros que el colegio aún no ha decidido (docs/pendientes.md).
 * Cada una trae la opción recomendada y la pantalla afectada muestra un aviso <x-supuesto>.
 */
return [
    // ¿Mensualidades generadas al matricular o mes a mes? Recomendado: al matricular (todas las del año).
    // false = solo se generan las mensualidades hasta el mes en curso (las demás, al volver a generar).
    'mensualidades_al_matricular' => (bool) env('COBROS_MENSUALIDADES_AL_MATRICULAR', true),

    // Meses que se cobran (1 = enero … 12 = diciembre). null = todos los meses del año lectivo
    // (de fecha_inicio a fecha_fin del periodo). Falta el dato de cuántos meses se cobran.
    'meses' => null,

    // Día del mes en que vence cada mensualidad (confirmado dic. 2026: hasta el 10). null = último día del mes.
    'dia_vencimiento_mensualidad' => 10,

    // Matrícula y papelería vencen el primer día de clases (o el día de emisión, si ya pasó).
    // Actividades: vencen el día de la actividad; si no tiene fecha, estos días después de emitir.
    'dias_vencimiento_actividad' => 15,

    // ¿Se cobra mora por atraso? Pendiente: no se calcula mora.
    'mora_activa' => false,

    // Número de recibo correlativo: prefijo + número con ceros a la izquierda (R-000001).
    'recibo_prefijo' => env('COBROS_RECIBO_PREFIJO', 'R-'),
    'recibo_digitos' => 6,
];
