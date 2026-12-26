{{-- Niveles que ofrece el colegio. Los detalles en null se muestran como "Por confirmar". --}}
@php $acentos = ['var(--color-azul)', 'var(--color-carmesi)', 'var(--color-navy)']; @endphp
<section id="niveles" class="l-section l-bg-crema overflow-hidden" aria-labelledby="niveles-titulo">
    <span class="l-dots" style="top:30px;right:4%;width:240px;height:240px;color:rgb(165 32 32 / .16)" aria-hidden="true"></span>
    <div class="l-wrap">
        <div class="l-section-head" data-reveal>
            <p class="l-eyebrow">Niveles</p>
            <h2 id="niveles-titulo" class="l-h2">Te acompañamos desde los primeros años</h2>
            <p class="l-lead">Tres niveles con la misma visión: una educación integral con valores y excelencia.</p>
        </div>

        <ul class="l-niveles">
            @foreach ($c['niveles'] as $i => $nivel)
                <li data-reveal style="--retraso:{{ $i * 80 }}ms">
                    <article class="l-nivel" style="--acento: {{ $acentos[$i % 3] }}">
                        <span class="l-nivel-num" aria-hidden="true">{{ $i + 1 }}</span>
                        <h3>{{ $nivel['nombre'] }}</h3>
                        @if ($nivel['grados'])
                            <p class="l-nivel-grados">{{ $nivel['grados'] }}</p>
                        @endif
                        <p class="l-nivel-detalle">
                            @if ($nivel['detalle'])
                                {{ $nivel['detalle'] }}
                            @else
                                <span class="mb-2 block">Edades, horario y cupos:</span>
                                @include('landing._por-confirmar')
                            @endif
                        </p>
                    </article>
                </li>
            @endforeach
        </ul>
    </div>
</section>
