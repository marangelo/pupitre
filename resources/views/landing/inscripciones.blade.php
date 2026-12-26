{{-- Franja de inscripciones: teléfono, WhatsApp y Facebook. --}}
<section id="inscripciones" class="l-cta" aria-labelledby="inscripciones-titulo">
    <span class="l-dots" style="bottom:-30px;left:-30px;width:260px;height:260px;color:rgb(255 255 255 / .18)" aria-hidden="true"></span>
    <div class="l-wrap l-cta-grid">
        <div data-reveal>
            <h2 id="inscripciones-titulo" class="l-display l-cta-title">
                {{ $c['campana']['etiqueta'] }} <span>{{ $c['campana']['ciclo'] }}</span>
            </h2>
            <p>{{ $c['campana']['llamado'] }} Escríbenos o llámanos y con gusto te atendemos.</p>
        </div>
        <div class="l-cta-acciones" data-reveal style="--retraso:100ms">
            <a href="{{ $tel }}" class="l-cta-tel">
                <span class="l-icono-circulo">@include('landing._icono', ['nombre' => 'telefono'])</span>
                <span><small>Más información</small><strong>{{ $contacto['telefono'] }}</strong></span>
            </a>
            <a href="{{ $whatsapp }}" class="l-btn l-btn-claro" target="_blank" rel="noopener">
                @include('landing._icono', ['nombre' => 'whatsapp'])
                WhatsApp
            </a>
            <a href="{{ $contacto['facebook'] }}" class="l-btn l-btn-contorno" target="_blank" rel="noopener">
                @include('landing._icono', ['nombre' => 'facebook'])
                Facebook
            </a>
        </div>
    </div>
</section>
