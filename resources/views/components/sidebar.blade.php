@props(['section' => null, 'menu' => []])
@php
    $nombre = trim((string) config('acm.usuario.nombre'));
    $partes = preg_split('/\s+/', $nombre, -1, PREG_SPLIT_NO_EMPTY);
    $iniciales = mb_strtoupper(mb_substr($partes[0] ?? 'U', 0, 1).mb_substr($partes[1] ?? '', 0, 1));
@endphp
<aside class="side no-print" id="appSide" aria-label="Navegación principal">
    <svg class="side-waves" viewBox="0 0 300 190" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <path d="M0 190 L0 140 C 80 118, 170 86, 300 52 L300 190 Z" fill="#3446b3" opacity=".55"></path>
        <path d="M0 122 C 82 100, 172 66, 300 30" fill="none" stroke="#29b6e8" stroke-width="4"></path>
        <path d="M0 108 C 84 86, 174 52, 300 16" fill="none" stroke="#ffffff" stroke-width="1.6" opacity=".9"></path>
        <path d="M110 190 C 170 160, 236 146, 300 140" fill="none" stroke="#ffffff" stroke-width="1.2" opacity=".35"></path>
    </svg>

    <a class="side-brand" href="{{ route('inicio') }}" aria-label="{{ config('acm.nombre') }}, inicio">
        <img class="side-brand-full" src="/logo-20-white.png" alt="{{ config('acm.nombre') }}" width="196" height="54">
        <img class="side-brand-iso" src="/logo-20-iso-white.png" alt="{{ config('acm.nombre') }}" width="44" height="44">
    </a>

    <nav class="side-nav" aria-label="Secciones">
        @foreach ($menu as $item)
            @php($on = $section === $item['clave'])
            <a href="{{ route($item['ruta']) }}" title="{{ $item['texto'] }}" class="side-item {{ $on ? 'on' : '' }}" @if ($on) aria-current="page" @endif>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icono'] !!}</svg>
                <span class="side-lbl">{{ $item['texto'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="side-foot">
        <span class="side-av" aria-hidden="true">{{ $iniciales }}</span>
        <div class="side-lbl min-w-0">
            <div class="side-foot-name">{{ $nombre ?: 'Usuario' }}</div>
            <div class="side-foot-sub">{{ config('acm.usuario.rol') }}</div>
        </div>
    </div>
</aside>
<div class="side-scrim no-print" data-side-close></div>
