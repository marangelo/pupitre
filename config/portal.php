<?php

/*
 * Opciones del Portal de familias que el colegio aún no decidió (docs/pendientes.md).
 * Cada una trae la opción recomendada por defecto y se avisa con <x-supuesto> en la pantalla afectada.
 * Lo que ve una familia lo limita siempre la regla 8: solo sus hijos con acceso_en_linea.
 */
return [
    // ¿Los padres ven también pagos y saldos? Supuesto: sí.
    // false: la pantalla Estado de cuenta responde 404 y los saldos no aparecen en ninguna parte del portal.
    'ver_cobros' => (bool) env('PORTAL_VER_COBROS', true),

    // Cuántos recibos recientes se muestran en el estado de cuenta.
    'recibos_recientes' => 10,
];
