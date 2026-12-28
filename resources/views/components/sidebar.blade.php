@props(['section' => null, 'menu' => [], 'usuario' => null])
<aside class="side no-print" id="appSide" aria-label="Navegación principal">
    <svg class="side-waves" viewBox="0 0 300 190" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <path d="M0 190 L0 140 C 80 118, 170 86, 300 52 L300 190 Z" class="onda-fondo" opacity=".55"></path>
        <path d="M0 122 C 82 100, 172 66, 300 30" fill="none" stroke="#fbbf06" stroke-width="4"></path>
        <path d="M0 108 C 84 86, 174 52, 300 16" fill="none" stroke="#ffffff" stroke-width="1.6" opacity=".9"></path>
        <path d="M110 190 C 170 160, 236 146, 300 140" fill="none" stroke="#ffffff" stroke-width="1.2" opacity=".35"></path>
    </svg>

    <a class="side-brand" href="{{ route('inicio') }}" aria-label="{{ config('acm.nombre') }}, inicio">
        <x-marca class="side-brand-full" />
        <x-marca class="side-brand-iso" compacta />
    </a>

    <nav class="side-nav" aria-label="Secciones">
        @foreach ($menu as $grupo)
            @if ($grupo['grupo'])
                <p class="side-grupo side-lbl">{{ $grupo['grupo'] }}</p>
            @endif
            @foreach ($grupo['items'] as $item)
                @php($on = $section === $item['clave'])
                <a href="{{ route($item['ruta']) }}" title="{{ $item['texto'] }}" class="side-item {{ $on ? 'on' : '' }}" @if ($on) aria-current="page" @endif>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $item['icono'] !!}</svg>
                    <span class="side-lbl">{{ $item['texto'] }}</span>
                </a>
            @endforeach
        @endforeach
    </nav>

</aside>
<div class="side-scrim no-print" data-side-close></div>
