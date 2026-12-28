<?php

/*
 * Datos propios de ACM: marca, moneda y menú lateral.
 *
 * Menú: grupos con ítems, en el orden de los módulos del modelo de datos.
 *   clave:  la que recibe <x-layouts.app section="…"> para marcarla activa.
 *   ruta:   nombre de la ruta (si aún no existe, el ítem no se muestra).
 *   texto:  etiqueta visible.
 *   icono:  trazos SVG de lucide.dev (viewBox 24, stroke).
 *   roles:  quién lo ve (valores de App\Enums\Rol). Sin 'roles' = todos los usuarios.
 *           Esto solo oculta el ítem: la ruta debe protegerse con ->middleware('rol:…').
 *   movil:  aparece en la barra inferior del teléfono (máx. 4 visibles; el resto, en "Menú").
 *   corto:  texto para esa barra si 'texto' es largo.
 */
return [
    // Nombre en la pestaña del navegador y en el menú.
    'nombre' => env('APP_NAME', 'ACM'),
    'colegio' => env('ACM_COLEGIO', 'Academia Cristiana Maranatha'),
    'ciudad' => env('ACM_CIUDAD', 'Jinotepe'),

    // Símbolo que usa el helper dinero().
    'moneda' => env('ACM_MONEDA', 'C$'),

    'menu' => [
        [
            'grupo' => null,
            'items' => [
                ['clave' => 'inicio', 'ruta' => 'inicio', 'texto' => 'Inicio', 'movil' => true,
                    'icono' => '<path d="M3 10.5 12 3l9 7.5"></path><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"></path>'],
            ],
        ],
        [
            'grupo' => 'Académico',
            'items' => [
                ['clave' => 'periodos', 'ruta' => 'periodos.index', 'texto' => 'Años lectivos', 'roles' => ['administrador'],
                    'icono' => '<rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path>'],
                ['clave' => 'grados', 'ruta' => 'grados.index', 'texto' => 'Grados y plan', 'roles' => ['administrador'],
                    'icono' => '<path d="M22 10 12 5 2 10l10 5 10-5Z"></path><path d="M6 12v5c3 3 9 3 12 0v-5"></path>'],
                ['clave' => 'materias', 'ruta' => 'materias.index', 'texto' => 'Materias y escalas', 'roles' => ['administrador'],
                    'icono' => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>'],
                ['clave' => 'secciones', 'ruta' => 'secciones.index', 'texto' => 'Secciones', 'roles' => ['administrador'],
                    'icono' => '<rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect>'],
            ],
        ],
        [
            'grupo' => 'Personas',
            'items' => [
                ['clave' => 'alumnos', 'ruta' => 'alumnos.index', 'texto' => 'Alumnos', 'roles' => ['administrador'], 'movil' => true,
                    'icono' => '<circle cx="12" cy="8" r="4"></circle><path d="M6 21v-1a6 6 0 0 1 12 0v1"></path>'],
                ['clave' => 'encargados', 'ruta' => 'encargados.index', 'texto' => 'Encargados', 'roles' => ['administrador'],
                    'icono' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path>'],
                ['clave' => 'docentes', 'ruta' => 'docentes.index', 'texto' => 'Docentes', 'roles' => ['administrador'],
                    'icono' => '<path d="M2 3h20v13H2z"></path><path d="M8 21h8M12 16v5"></path>'],
            ],
        ],
        [
            'grupo' => 'Operación',
            'items' => [
                ['clave' => 'matriculas', 'ruta' => 'matriculas.index', 'texto' => 'Matrículas', 'roles' => ['administrador'], 'movil' => true,
                    'icono' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M9 15l2 2 4-4"></path>'],
                ['clave' => 'asignaciones', 'ruta' => 'asignaciones.index', 'texto' => 'Docentes por sección', 'roles' => ['administrador'],
                    'icono' => '<path d="M16 3h5v5M21 3l-7 7M8 21H3v-5M3 21l7-7"></path>'],
            ],
        ],
        [
            'grupo' => 'Notas',
            'items' => [
                ['clave' => 'notas', 'ruta' => 'notas.index', 'texto' => 'Mis clases', 'roles' => ['docente'], 'movil' => true,
                    'icono' => '<path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"></path>'],
                ['clave' => 'asistencias', 'ruta' => 'asistencias.index', 'texto' => 'Asistencia', 'roles' => ['docente'],
                    'icono' => '<path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>'],
                ['clave' => 'boletines', 'ruta' => 'boletines.index', 'texto' => 'Boletines', 'roles' => ['administrador'],
                    'icono' => '<path d="M3 3v18h18"></path><path d="m7 15 4-4 3 3 5-6"></path>'],
                ['clave' => 'cortes', 'ruta' => 'cortes.index', 'texto' => 'Cierre de cortes', 'roles' => ['administrador'],
                    'icono' => '<rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path>'],
            ],
        ],
        [
            'grupo' => 'Cobros',
            'items' => [
                ['clave' => 'caja', 'ruta' => 'caja.index', 'texto' => 'Caja', 'roles' => ['administrador', 'caja'],
                    'icono' => '<rect x="3" y="8" width="18" height="12" rx="2"></rect><path d="M7 8V5a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v3"></path><path d="M3 13h18"></path><circle cx="12" cy="16.5" r="1"></circle>'],
                ['clave' => 'cuentas', 'ruta' => 'cuentas.index', 'texto' => 'Estado de cuenta', 'corto' => 'Cuentas', 'roles' => ['administrador', 'caja'], 'movil' => true,
                    'icono' => '<rect x="2" y="5" width="20" height="14" rx="2"></rect><path d="M2 10h20"></path>'],
                ['clave' => 'pagos', 'ruta' => 'pagos.index', 'texto' => 'Pagos y recibos', 'corto' => 'Pagos', 'roles' => ['administrador', 'caja'], 'movil' => true,
                    'icono' => '<path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 1 .7V2l-1 .7-3-2-3 2-3-2-3 2-3-2Z"></path><path d="M8 7h8M8 11h8M8 15h5"></path>'],
                ['clave' => 'catalogo', 'ruta' => 'catalogo.index', 'texto' => 'Cobros del año', 'roles' => ['administrador'],
                    'icono' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8Z"></path><circle cx="7" cy="7" r="1.5"></circle>'],
            ],
        ],
        [
            'grupo' => 'Familia',
            'items' => [
                ['clave' => 'portal', 'ruta' => 'portal.index', 'texto' => 'Mis hijos', 'roles' => ['encargado'], 'movil' => true,
                    'icono' => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7Z"></path>'],
            ],
        ],
        [
            'grupo' => 'Accesos',
            'items' => [
                ['clave' => 'usuarios', 'ruta' => 'usuarios.index', 'texto' => 'Usuarios', 'roles' => ['administrador'],
                    'icono' => '<rect x="3" y="11" width="18" height="11" rx="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path>'],
            ],
        ],
    ],
];
