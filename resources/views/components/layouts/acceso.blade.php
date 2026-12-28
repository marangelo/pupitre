@props(['title'])
{{-- Pantallas fuera del shell: inicio de sesión y cambio de contraseña obligatorio. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-tema />
    <title>{{ $title }} · {{ config('acm.nombre') }}</title>
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link rel="apple-touch-icon" href="/img/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&family=Barlow+Condensed:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <main class="acceso">
        <x-boton-tema class="acceso-tema" />
        <svg class="acceso-waves" viewBox="0 0 1440 400" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <path d="M0 400 L0 260 C 300 210, 620 160, 980 130 C 1180 114, 1320 90, 1440 70 L1440 400 Z" class="onda-fondo" opacity=".55"></path>
            <path d="M0 230 C 300 180, 640 130, 990 100 C 1190 84, 1330 60, 1440 44" fill="none" stroke="#fbbf06" stroke-width="5"></path>
            <path d="M0 212 C 310 164, 650 114, 1000 84 C 1200 68, 1335 46, 1440 30" fill="none" stroke="#ffffff" stroke-width="2" opacity=".9"></path>
        </svg>

        <div class="w-full max-w-[400px]">
            <x-marca class="acceso-logo" />
            <div class="acceso-card">
                {{ $slot }}
            </div>
        </div>
    </main>

    @if (session('aviso'))
        <script>window.__aviso = @json(session('aviso'));</script>
    @endif
</body>
</html>
