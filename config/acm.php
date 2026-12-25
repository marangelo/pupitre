<?php

/*
 * Datos propios de ACM: marca, moneda y menú lateral.
 * Para agregar una sección: crea la ruta con nombre y súmala a 'menu'.
 */
return [
    // Texto que acompaña al título en la pestaña del navegador: "Inicio · ACM".
    'nombre' => env('APP_NAME', 'ACM'),

    // Persona que aparece al pie del menú (mientras no haya inicio de sesión).
    'usuario' => [
        'nombre' => env('ACM_USUARIO_NOMBRE', 'Usuario ACM'),
        'rol' => env('ACM_USUARIO_ROL', 'Administrador'),
    ],

    // Símbolo que usa el helper dinero().
    'moneda' => env('ACM_MONEDA', 'C$'),

    /*
     * Menú lateral (escritorio) y barra de pestañas (móvil).
     * clave:  la que recibe <x-layouts.app section="…"> para marcarla activa.
     * ruta:   nombre de la ruta.
     * icono:  trazos SVG de lucide.dev (viewBox 24, stroke).
     */
    'menu' => [
        [
            'clave' => 'inicio',
            'ruta' => 'inicio',
            'texto' => 'Inicio',
            'icono' => '<path d="M3 10.5 12 3l9 7.5"></path><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"></path>',
        ],
        [
            'clave' => 'usuarios',
            'ruta' => 'usuarios.index',
            'texto' => 'Usuarios',
            'icono' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path>',
        ],
    ],
];
