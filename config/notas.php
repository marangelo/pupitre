<?php

/*
 * Opciones del módulo Notas que el colegio aún no decidió (docs/pendientes.md).
 * Cada una trae la opción recomendada por defecto y se avisa con <x-supuesto> en la pantalla afectada.
 */
return [
    // ¿Los padres ven las notas al cerrar el corte o de inmediato? Recomendado: al cerrar.
    // true: el portal de familias solo muestra los cortes cerrados.
    'padres_ven_al_cerrar' => (bool) env('NOTAS_PADRES_VEN_AL_CERRAR', true),

    // Supuesto por confirmar: la asistencia la ingresa el docente guía de la sección,
    // un registro por alumno y corte.
    'asistencia_solo_guia' => true,

    // Con el corte cerrado tampoco se cambia la asistencia (igual que las notas).
    'corte_cerrado_bloquea_asistencia' => true,
];
