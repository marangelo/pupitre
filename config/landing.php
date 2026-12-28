<?php

/*
 * Contenido de la página pública (landing) del colegio.
 *
 * Aquí se cambian los textos sin tocar las vistas (resources/views/landing/*).
 * Un valor en null se muestra como "Por confirmar": completarlo cuando el colegio lo confirme.
 * No escribir datos que el colegio no haya confirmado (cifras, testimonios, nombres).
 *
 * Después de editar en producción: php artisan config:clear (o config:cache).
 */
return [
    'nombre' => env('ACM_COLEGIO', 'Academia Cristiana Maranatha'),
    'ciudad' => env('ACM_CIUDAD', 'Jinotepe'),
    'pais' => 'Nicaragua',

    'descripcion' => 'Colegio cristiano en Jinotepe, Nicaragua: Preescolar, Primaria y Secundaria (7mo, 8vo y 9no). Una educación integral con valores y excelencia.',

    // Portada
    'eslogan' => 'Una educación integral con valores y excelencia.',
    // Campaña de inscripciones (App\Servicios\Landing\Campana, se calcula con la fecha de cada visita):
    //   del 1 de noviembre (desde) al 31 de enero: «Ciclo escolar 2027» (:anio = el ciclo que empieza);
    //   desde el 1 de febrero (hasta) hasta octubre: el mensaje general, porque el colegio recibe alumnos
    //   en cualquier momento (confirmado dic. 2026). En 'ciclo' la última palabra se resalta en oro.
    'campana' => [
        'activa' => env('LANDING_CAMPANA_ACTIVA', true),
        'desde' => '11-01', // mes-día
        'hasta' => '02-01', // mes-día (ese día ya es el mensaje general)
        'etiqueta' => '¡Inscripciones abiertas!',
        'ciclo' => 'Ciclo escolar :anio',
        'llamado' => '¡Asegura el lugar de tus hijos hoy!',
        'general' => [
            'ciclo' => 'Todo el año',
            'llamado' => 'Preescolar, Primaria y Secundaria. ¡Asegura el lugar de tus hijos!',
        ],
    ],

    // Nuestra identidad
    'identidad' => [
        'texto' => 'Somos un colegio cristiano. Acompañamos a cada estudiante para que crezca en conocimiento y en carácter, con la fe como fundamento.',
        'lema' => ['Fe', 'Virtud', 'Patria', 'Excelencia'],
        'versiculo' => 'Instruye al niño en su camino, y aun cuando fuere viejo no se apartará de él.',
        'cita' => 'Proverbios 22:6',
        'historia' => null, // historia y año de fundación: por confirmar
    ],

    // Niveles. 'detalle' en null = "Por confirmar" (edades, horario, cupos).
    'niveles' => [
        ['nombre' => 'Preescolar', 'grados' => null, 'detalle' => null],
        ['nombre' => 'Primaria', 'grados' => null, 'detalle' => null],
        ['nombre' => 'Secundaria', 'grados' => '7mo, 8vo y 9no', 'detalle' => null],
    ],

    // Por qué ACM: pilares del afiche
    'pilares' => [
        ['titulo' => 'Educación de calidad', 'icono' => 'libro'],
        ['titulo' => 'Formación en valores', 'icono' => 'corazon'],
        ['titulo' => 'Desarrollo de talentos', 'icono' => 'estrella'],
        ['titulo' => 'Ambiente seguro', 'icono' => 'escudo'],
    ],
    'formando' => [
        'titulo' => 'Formando jóvenes con',
        'items' => ['Herramientas para la vida', 'Valores', 'Corazones con propósito', 'Mentes preparadas'],
    ],

    // Contacto. Teléfono en formato local; 'telefono_e164' para enlaces tel: y WhatsApp (sin +).
    'contacto' => [
        'telefono' => env('LANDING_TELEFONO', '8945 8746'),
        'telefono_e164' => env('LANDING_TELEFONO_E164', '50589458746'),
        'whatsapp' => env('LANDING_WHATSAPP', '50589458746'),
        'whatsapp_mensaje' => 'Hola, quisiera información sobre las inscripciones en la Academia Cristiana Maranatha.',
        'facebook' => env('LANDING_FACEBOOK', 'https://www.facebook.com/a.c.maranatha'),
        'correo' => env('LANDING_CORREO'), // por confirmar
        'direccion' => null, // por confirmar
        'horario' => null, // horario de atención: por confirmar
        'mapa_url' => null, // enlace a Google Maps: por confirmar
    ],
];
