<?php

/*
 * Opciones del módulo Cobros que el colegio aún no ha decidido (docs/pendientes.md).
 * Cada una trae la opción recomendada y la pantalla afectada muestra un aviso <x-supuesto>.
 */
return [
    // ¿Mensualidades generadas al matricular o mes a mes? Recomendado: al matricular (todas las del año).
    // false = solo se generan las mensualidades hasta el mes en curso (las demás, al volver a generar).
    'mensualidades_al_matricular' => (bool) env('COBROS_MENSUALIDADES_AL_MATRICULAR', true),

    // Meses que se cobran (1 = enero … 12 = diciembre), desde el mes de inicio del año lectivo hasta
    // diciembre. Confirmado dic. 2026: de enero a diciembre (12), aunque las clases terminen en noviembre.
    // null = solo los meses del año lectivo (de fecha_inicio a fecha_fin).
    'meses' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],

    // Día del mes en que vence cada mensualidad (confirmado dic. 2026: hasta el 10). null = último día del mes.
    'dia_vencimiento_mensualidad' => 10,

    // Matrícula y papelería vencen el primer día de clases (o el día de emisión, si ya pasó).
    // Actividades: vencen el día de la actividad; si no tiene fecha, estos días después de emitir.
    'dias_vencimiento_actividad' => 15,

    // Matrícula anticipada (confirmado dic. 2026): a fin de año el alumno que se queda paga la matrícula del
    // año siguiente sin abrir ese año. Se cobra con este concepto; al matricularlo, no se le cobra otra vez.
    'concepto_anticipada' => 'Matrícula anticipada',

    // ¿Se cobra mora por atraso? Pendiente: no se calcula mora.
    'mora_activa' => false,

    // Número de recibo correlativo: prefijo + número con ceros a la izquierda (R-000001).
    'recibo_prefijo' => env('COBROS_RECIBO_PREFIJO', 'R-'),
    'recibo_digitos' => 6,
];
