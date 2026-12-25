<?php

/*
 * Opciones del módulo Académico.
 * Lo que el colegio aún no confirmó (docs/pendientes.md) va con la opción recomendada y la
 * pantalla lo muestra con <x-supuesto>.
 */
return [
    // Componentes que se sugieren al crear la estructura de un año (docs/reglas-de-negocio.md, Notas).
    // Por confirmar: que el 70/30 sea igual para todas las clases, incluida Desempeño Personal y Ciudadano.
    'componentes_sugeridos' => [
        ['nombre' => 'Acumulativo', 'porcentaje' => 70],
        ['nombre' => 'Examen', 'porcentaje' => 30],
    ],

    // Nota mínima para aprobar (confirmada: 60).
    'nota_minima' => 60,

    // Confirmado (2026-12-25): cada grado tiene una sola sección por año. Al crear el año se abre
    // la de cada grado y no se permite una segunda. null = sin límite (varias secciones por grado).
    'secciones_por_grado' => 1,

    // Nombre de la sección que se abre sola en cada grado.
    'nombre_seccion' => 'A',

    // Cupo que se propone al crear una sección (default de la base).
    'cupo_sugerido' => 30,

    // Las fechas reales del año y de los 4 cortes están pendientes: se sugieren dividiendo el año
    // en partes iguales y el administrador las corrige.
    'sugerir_fechas' => true,

    // Escalas confirmadas del colegio (docs/reglas-de-negocio.md, Escala cualitativa).
    'escalas_colegio' => [
        'Escala de Calificaciones' => [
            ['codigo' => 'AA', 'nombre' => 'Aprendizaje Avanzado', 'minimo' => 90, 'maximo' => 100],
            ['codigo' => 'AS', 'nombre' => 'Aprendizaje Satisfactorio', 'minimo' => 76, 'maximo' => 89],
            ['codigo' => 'AE', 'nombre' => 'Aprendizaje Elemental', 'minimo' => 60, 'maximo' => 75],
            ['codigo' => 'AI', 'nombre' => 'Aprendizaje Inicial', 'minimo' => 0, 'maximo' => 59],
        ],
        'Desempeño Personal y Ciudadano' => [
            ['codigo' => 'AA', 'nombre' => 'Aprendizaje Avanzado', 'minimo' => 90, 'maximo' => 100],
            ['codigo' => 'AS', 'nombre' => 'Aprendizaje Satisfactorio', 'minimo' => 76, 'maximo' => 89],
            ['codigo' => 'AF', 'nombre' => 'Aprendizaje Fundamental', 'minimo' => 60, 'maximo' => 75],
            ['codigo' => 'AI', 'nombre' => 'Aprendizaje Inicial', 'minimo' => 0, 'maximo' => 59],
        ],
    ],
];
