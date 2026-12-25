{{-- Encabezado fijo translúcido. data-scroll-edge: initScrollEdge (ui.js) le pone .is-scrolled al bajar. --}}
<header class="l-header" data-scroll-edge>
    <div class="l-wrap l-header-row">
        <a href="#inicio" class="rounded-xl" aria-label="{{ $c['nombre'] }}, ir al inicio">
            <x-marca tono="claro" />
        </a>

        <nav class="l-nav" aria-label="Secciones">
            @foreach ($anclas as $id => $texto)
                <a href="#{{ $id }}">{{ $texto }}</a>
            @endforeach
        </nav>

        <div class="l-header-actions">
            <a href="{{ $acceder['url'] }}" class="l-btn l-btn-azul l-btn-sm">
                @include('landing._icono', ['nombre' => 'entrar'])
                {{ $acceder['texto'] }}
            </a>
            <button type="button" class="l-menu-btn" data-landing-menu aria-expanded="false" aria-controls="landing-menu" aria-label="Abrir menú de secciones">
                <span class="l-ico-menu">@include('landing._icono', ['nombre' => 'menu'])</span>
                <span class="l-ico-x">@include('landing._icono', ['nombre' => 'x'])</span>
            </button>
        </div>
    </div>

    {{-- Hoja anclada al botón de menú (solo teléfono y tableta). --}}
    <nav id="landing-menu" class="l-sheet" aria-label="Secciones" data-landing-sheet>
        @foreach ($anclas as $id => $texto)
            <a href="#{{ $id }}">{{ $texto }}</a>
        @endforeach
        <hr>
        <a href="{{ $whatsapp }}" target="_blank" rel="noopener">Escribir por WhatsApp</a>
        <a href="{{ $acceder['url'] }}">{{ $acceder['texto'] }}</a>
    </nav>
</header>
