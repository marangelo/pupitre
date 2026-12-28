{{--
    Landing pública del colegio. Los textos se editan en config/landing.php (no aquí).
    Cada sección es un parcial en resources/views/landing/. Estilos: resources/css/modulos/landing.css.
    JS: resources/js/modulos/landing.js (menú del teléfono y aparición al desplazar).
--}}
@php
    $c = config('landing');
    $c['campana'] = app(\App\Servicios\Landing\Campana::class)->actual(); // «Ciclo escolar 2027» o «Todo el año», según la fecha
    $contacto = $c['contacto'];
    $whatsapp = 'https://wa.me/'.$contacto['whatsapp'].'?text='.rawurlencode($contacto['whatsapp_mensaje']);
    $tel = 'tel:+'.$contacto['telefono_e164'];
    // Con sesión iniciada el botón lleva al panel; sin sesión, al login.
    $acceder = auth()->check()
        ? ['url' => route('inicio'), 'texto' => 'Ir al panel']
        : ['url' => route('login'), 'texto' => 'Acceder'];
    $anclas = [
        'identidad' => 'Identidad',
        'niveles' => 'Niveles',
        'por-que' => 'Por qué ACM',
        'plataforma' => 'Familias',
        'contacto' => 'Contacto',
    ];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b2a4f">
    <title>{{ $c['nombre'] }} · {{ $c['ciudad'] }}</title>
    <meta name="description" content="{{ $c['descripcion'] }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="es_NI">
    <meta property="og:title" content="{{ $c['nombre'] }}">
    <meta property="og:description" content="{{ $c['eslogan'] }} {{ $c['ciudad'] }}, {{ $c['pais'] }}.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ url('/img/icono-192.png') }}">
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link rel="apple-touch-icon" href="/img/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&family=Barlow+Condensed:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-landing>
    <a class="l-skip" href="#contenido">Saltar al contenido</a>

    @include('landing.encabezado')

    <main id="contenido" tabindex="-1">
        @include('landing.portada')
        @include('landing.identidad')
        @include('landing.niveles')
        @include('landing.por-que')
        @include('landing.plataforma')
        @include('landing.inscripciones')
        @include('landing.contacto')
    </main>

    @include('landing.pie')
</body>
</html>
