{{-- Por qué ACM: los cuatro pilares de los afiches y "Formando jóvenes con…". --}}
<section id="por-que" class="l-section l-bg-navy l-on-dark overflow-hidden" aria-labelledby="porque-titulo">
    <span class="l-dots" style="top:-20px;left:-20px;width:300px;height:300px;color:rgb(255 255 255 / .14)" aria-hidden="true"></span>
    <svg class="l-blob" style="bottom:-200px;right:-160px;width:min(560px,100vw)" viewBox="0 0 600 600" aria-hidden="true" focusable="false">
        <path fill="#1b5899" opacity=".5" d="M455 112c55 54 79 141 58 216s-87 138-163 160-162 3-213-50-67-140-42-211 91-126 165-145 140-24 195 30z"/>
    </svg>
    <div class="l-wrap">
        <div class="l-section-head" data-reveal>
            <p class="l-eyebrow">Por qué ACM</p>
            <h2 id="porque-titulo" class="l-h2">Lo que nos distingue</h2>
        </div>

        <ul class="l-pilares">
            @foreach ($c['pilares'] as $i => $pilar)
                <li class="l-pilar" data-reveal style="--retraso:{{ $i * 70 }}ms">
                    <span class="l-pilar-icono">@include('landing._icono', ['nombre' => $pilar['icono']])</span>
                    <h3>{{ $pilar['titulo'] }}</h3>
                </li>
            @endforeach
        </ul>

        <div class="l-formando" data-reveal>
            <p class="l-display l-formando-title">{{ $c['formando']['titulo'] }}</p>
            <ul>
                @foreach ($c['formando']['items'] as $item)
                    <li>@include('landing._icono', ['nombre' => 'check']) {{ $item }}</li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
