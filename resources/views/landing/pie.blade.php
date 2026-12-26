{{-- Pie de página --}}
<footer class="l-footer">
    <div class="l-wrap">
        <div class="l-footer-grid">
            <div>
                <x-marca tono="oscuro" />
                <p class="mt-4 max-w-sm text-sub">{{ $c['eslogan'] }}</p>
            </div>
            <nav aria-label="Secciones del sitio">
                <h2>Secciones</h2>
                <ul>
                    @foreach ($anclas as $id => $texto)
                        <li><a href="#{{ $id }}">{{ $texto }}</a></li>
                    @endforeach
                </ul>
            </nav>
            <div>
                <h2>Contacto</h2>
                <ul>
                    <li><a href="{{ $tel }}">{{ $contacto['telefono'] }}</a></li>
                    <li><a href="{{ $contacto['facebook'] }}" target="_blank" rel="noopener">Facebook</a></li>
                    <li><a href="{{ $acceder['url'] }}">{{ $acceder['texto'] }}</a></li>
                </ul>
            </div>
        </div>
        <div class="l-footer-legal">
            <span>© {{ now()->year }} {{ $c['nombre'] }} · {{ $c['ciudad'] }}, {{ $c['pais'] }}</span>
            <span>{{ $c['identidad']['cita'] }}</span>
        </div>
    </div>
</footer>
