{{-- Visítanos / contacto. Dirección, horario, correo y mapa: "Por confirmar" mientras estén en null. --}}
@php
    $datos = [
        ['icono' => 'telefono', 'titulo' => 'Teléfono', 'valor' => $contacto['telefono'], 'url' => $tel],
        ['icono' => 'whatsapp', 'titulo' => 'WhatsApp', 'valor' => $contacto['telefono'], 'url' => $whatsapp, 'externo' => true],
        ['icono' => 'facebook', 'titulo' => 'Facebook', 'valor' => preg_replace('#^https?://(www\.)?#', '', $contacto['facebook']), 'url' => $contacto['facebook'], 'externo' => true],
        ['icono' => 'correo', 'titulo' => 'Correo', 'valor' => $contacto['correo'], 'url' => $contacto['correo'] ? 'mailto:'.$contacto['correo'] : null],
        ['icono' => 'pin', 'titulo' => 'Dirección', 'valor' => $contacto['direccion'] ? $contacto['direccion'].', '.$c['ciudad'] : null],
        ['icono' => 'reloj', 'titulo' => 'Horario de atención', 'valor' => $contacto['horario']],
    ];
@endphp
<section id="contacto" class="l-section l-bg-crema" aria-labelledby="contacto-titulo">
    <div class="l-wrap">
        <div class="l-section-head" data-reveal>
            <p class="l-eyebrow">Visítanos</p>
            <h2 id="contacto-titulo" class="l-h2">Estamos en {{ $c['ciudad'] }}, {{ $c['pais'] }}</h2>
            <p class="l-lead">Conoce el colegio y resuelve tus dudas sobre inscripciones.</p>
        </div>

        <div class="l-contacto-grid">
            <dl class="l-datos" data-reveal>
                @foreach ($datos as $d)
                    <div class="l-dato">
                        <span class="l-dato-icono">@include('landing._icono', ['nombre' => $d['icono']])</span>
                        <div>
                            <dt>{{ $d['titulo'] }}</dt>
                            <dd>
                                @if (! $d['valor'])
                                    @include('landing._por-confirmar')
                                @elseif (! empty($d['url']))
                                    <a href="{{ $d['url'] }}" @if (! empty($d['externo'])) target="_blank" rel="noopener" @endif>{{ $d['valor'] }}</a>
                                @else
                                    {{ $d['valor'] }}
                                @endif
                            </dd>
                        </div>
                    </div>
                @endforeach
            </dl>

            <div class="l-mapa" data-reveal style="--retraso:100ms">
                <span class="l-dots" style="inset:0;width:100%;height:100%;color:rgb(11 42 79 / .1)" aria-hidden="true"></span>
                <div class="grid justify-items-center gap-3">
                    <svg class="l-mapa-pin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <path d="M20 10c0 5-5.5 10.2-7.4 11.8a1 1 0 0 1-1.2 0C9.5 20.2 4 15 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle>
                    </svg>
                    @if ($contacto['mapa_url'])
                        <p class="m-0 font-semibold text-ink">Ubicación en el mapa</p>
                        <a href="{{ $contacto['mapa_url'] }}" class="l-btn l-btn-azul l-btn-sm" target="_blank" rel="noopener">Abrir en Google Maps</a>
                    @else
                        <p class="m-0 font-semibold text-ink">Mapa de ubicación</p>
                        @include('landing._por-confirmar')
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
