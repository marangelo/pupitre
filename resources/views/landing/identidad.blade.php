{{-- Nuestra identidad: colegio cristiano, lema del escudo y versículo. --}}
<section id="identidad" class="l-section l-bg-paper" aria-labelledby="identidad-titulo">
    <div class="l-wrap l-identidad-grid">
        <div data-reveal>
            <p class="l-eyebrow">Nuestra identidad</p>
            <h2 id="identidad-titulo" class="l-h2">Educación con la fe como fundamento</h2>
            <p class="l-lead">{{ $c['identidad']['texto'] }}</p>

            <ul class="l-lema" aria-label="Lema del escudo">
                @foreach ($c['identidad']['lema'] as $palabra)
                    <li>{{ $palabra }}</li>
                @endforeach
            </ul>

            <p class="mt-6 flex flex-wrap items-center gap-2 text-sub text-ink-soft">
                Nuestra historia:
                @if ($c['identidad']['historia'])
                    <span class="text-ink">{{ $c['identidad']['historia'] }}</span>
                @else
                    @include('landing._por-confirmar')
                @endif
            </p>
        </div>

        <blockquote class="l-versiculo" data-reveal style="--retraso:120ms">
            <span class="l-dots" style="bottom:-40px;right:-40px;width:220px;height:220px;color:rgb(255 255 255 / .16)" aria-hidden="true"></span>
            <p>{{ $c['identidad']['versiculo'] }}</p>
            <footer>{{ $c['identidad']['cita'] }}</footer>
        </blockquote>
    </div>
</section>
