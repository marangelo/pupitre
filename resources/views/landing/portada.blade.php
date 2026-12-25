{{-- Portada: eslogan, campaña de inscripciones y llamados a la acción. --}}
<section id="inicio" class="l-hero l-bg-crema" aria-labelledby="portada-titulo">
    {{-- Manchas orgánicas y trama de puntos, como en los afiches --}}
    <svg class="l-blob" style="top:-120px;right:-160px;width:min(620px,110vw)" viewBox="0 0 600 600" aria-hidden="true" focusable="false">
        <path fill="#fbbf06" opacity=".9" d="M421 76c64 46 118 121 112 196s-73 151-146 192-154 46-214 9S73 360 66 292s16-150 70-198 136-64 203-60 18-4 82 42z"/>
    </svg>
    <svg class="l-blob" style="bottom:-140px;left:-180px;width:min(520px,95vw)" viewBox="0 0 600 600" aria-hidden="true" focusable="false">
        <path fill="#1b5899" opacity=".14" d="M455 112c55 54 79 141 58 216s-87 138-163 160-162 3-213-50-67-140-42-211 91-126 165-145 140-24 195 30z"/>
    </svg>
    <span class="l-dots" style="top:40px;left:46%;width:220px;height:220px;color:rgb(11 42 79 / .18)" aria-hidden="true"></span>

    <div class="l-wrap l-hero-grid">
        <div data-reveal>
            <p class="l-eyebrow">{{ $c['nombre'] }} · {{ $c['ciudad'] }}</p>
            <h1 id="portada-titulo" class="l-display l-hero-title">
                Una educación integral con <em>valores y excelencia.</em>
            </h1>
            <p class="l-lead">
                Colegio cristiano con Preescolar, Primaria y Secundaria (7mo, 8vo y 9no).
                Formamos corazones con propósito y mentes preparadas.
            </p>
            <div class="l-hero-ctas">
                <a href="{{ $whatsapp }}" class="l-btn l-btn-verde" target="_blank" rel="noopener">
                    @include('landing._icono', ['nombre' => 'whatsapp'])
                    Solicitar información
                </a>
                <a href="{{ $acceder['url'] }}" class="l-btn l-btn-claro">
                    @include('landing._icono', ['nombre' => 'entrar'])
                    {{ $acceder['texto'] }}
                </a>
            </div>
        </div>

        @if ($c['campana']['activa'])
            <aside class="l-campana" aria-label="Campaña de inscripciones" data-reveal style="--retraso:120ms">
                <span class="l-dots" style="top:-30px;right:-30px;width:200px;height:200px;color:rgb(255 255 255 / .22)" aria-hidden="true"></span>
                <x-marca tono="oscuro" compacta />
                <p class="l-display l-campana-title mt-5">{{ $c['campana']['etiqueta'] }}</p>
                <p class="l-campana-ciclo">{{ \Illuminate\Support\Str::beforeLast($c['campana']['ciclo'], ' ') }} <span>{{ \Illuminate\Support\Str::afterLast($c['campana']['ciclo'], ' ') }}</span></p>
                <p class="l-campana-llamado">{{ $c['campana']['llamado'] }}</p>
                <div class="l-campana-tel">
                    <span class="l-icono-circulo">@include('landing._icono', ['nombre' => 'telefono'])</span>
                    <span>
                        <small>Más información</small>
                        <a href="{{ $tel }}" class="pressable">{{ $contacto['telefono'] }}</a>
                    </span>
                </div>
            </aside>
        @endif
    </div>
</section>
