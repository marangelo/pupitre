@props(['title' => 'Inicio', 'sub' => null, 'section' => null])
{{--
    Shell de la app (heredada del Cotizador): menú lateral, barra superior y encabezado de página.
    Slots opcionales:
      $actions   botones a la derecha del título
      $leading   contenido junto al botón de menú en la barra superior
      $trailing  contenido a la derecha de la barra superior
--}}
@php
    // Menú que puede ver el usuario actual (config/acm.php → roles).
    $usuario = auth()->user();
    $menu = \App\Support\Menu::para($usuario);
    $tabs = \App\Support\Menu::movil($menu);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1b5899">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="currency" content="{{ config('acm.moneda') }}">
    <title>{{ $title }} · {{ config('acm.nombre') }}</title>
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link rel="apple-touch-icon" href="/img/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@400;500;600;700;800;900&family=Barlow+Condensed:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh overflow-x-hidden">
    <div class="app-shell" id="appShell">
        <script>
            // Aplica el estado colapsado antes de pintar para evitar parpadeo
            try { if (localStorage.getItem('acmSideCollapsed') === '1') document.getElementById('appShell').classList.add('side-collapsed'); } catch (e) {}
        </script>

        <x-sidebar :section="$section" :menu="$menu" :usuario="$usuario" />

        <div class="app-main">
            <header class="topbar no-print">
                <button type="button" class="icon-btn" data-side-toggle aria-label="Menú" aria-controls="appSide" aria-expanded="false">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
                </button>

                {{ $leading ?? '' }}

                {{ $trailing ?? '' }}

                @if ($usuario)
                    <x-menu-usuario :usuario="$usuario" />
                @endif
            </header>

            <main class="page">
                <div class="page-head">
                    <div class="min-w-0">
                        <h1 class="page-title">{{ $title }}</h1>
                        @if ($sub)
                            <p class="page-sub">{{ $sub }}</p>
                        @endif
                    </div>
                    @isset($actions)
                        <div class="page-actions no-print">{{ $actions }}</div>
                    @endisset
                </div>

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Barra de pestañas: solo en móvil/tablet (< lg). Ítems 'movil' del menú + "Menú" (abre el cajón con todo). --}}
    <nav class="material-bar no-print border-line fixed inset-x-0 bottom-0 z-30 border-t lg:hidden"
         style="padding-bottom: env(safe-area-inset-bottom)" aria-label="Secciones">
        <div class="mx-auto grid h-[56px] max-w-lg" style="grid-template-columns: repeat({{ count($tabs) + 1 }}, minmax(0, 1fr))">
            @foreach ($tabs as $item)
                @php($on = $section === $item['clave'])
                <a href="{{ route($item['ruta']) }}" @if ($on) aria-current="page" @endif
                   class="pressable relative flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold tracking-[0.04em] uppercase {{ $on ? 'text-azul' : 'text-ink-soft' }}">
                    <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icono'] !!}</svg>
                    <span class="max-w-full truncate px-1">{{ $item['corto'] ?? $item['texto'] }}</span>
                    @if ($on)
                        <span class="bg-oro absolute top-0 left-1/2 h-[3px] w-8 -translate-x-1/2 rounded-b-full" aria-hidden="true"></span>
                    @endif
                </a>
            @endforeach
            <button type="button" data-side-toggle aria-controls="appSide" aria-expanded="false"
                    class="pressable text-ink-soft flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold tracking-[0.04em] uppercase">
                <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
                Menú
            </button>
        </div>
    </nav>

    @if (session('aviso'))
        <script>window.__aviso = @json(session('aviso'));</script>
    @endif
    @if (session('ok'))
        <script>window.__ok = @json(session('ok'));</script>
    @endif
    @if (session('clave_temporal'))
        {{-- Se muestra una sola vez: la clave no se guarda en texto plano en ningún lado. --}}
        <script>window.__claveTemporal = @json(session('clave_temporal'));</script>
    @endif
</body>
</html>
