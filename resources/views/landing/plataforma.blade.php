{{-- Plataforma para familias: lo que hace el sistema de control escolar. --}}
<section id="plataforma" class="l-section l-bg-paper" aria-labelledby="plataforma-titulo">
    <div class="l-wrap l-plataforma-grid">
        <div data-reveal>
            <p class="l-eyebrow">Plataforma para familias</p>
            <h2 id="plataforma-titulo" class="l-h2">El avance de tus hijos, en línea</h2>
            <p class="l-lead">Nuestro sistema de control escolar conecta a la familia, a los docentes y a la administración.</p>

            <ul class="l-roles">
                <li class="l-rol">
                    <span class="l-rol-icono">@include('landing._icono', ['nombre' => 'familia'])</span>
                    <div>
                        <h3>Madres, padres y encargados</h3>
                        <p>Consultan las notas, la asistencia y el estado de cuenta de sus hijos desde el teléfono.</p>
                    </div>
                </li>
                <li class="l-rol">
                    <span class="l-rol-icono" style="background:var(--color-carmesi)">@include('landing._icono', ['nombre' => 'docente'])</span>
                    <div>
                        <h3>Docentes</h3>
                        <p>Registran las calificaciones y la asistencia de las materias y secciones que tienen asignadas.</p>
                    </div>
                </li>
                <li class="l-rol">
                    <span class="l-rol-icono" style="background:var(--color-navy)">@include('landing._icono', ['nombre' => 'recibo'])</span>
                    <div>
                        <h3>Caja</h3>
                        <p>Registra los pagos y emite los recibos al momento.</p>
                    </div>
                </li>
            </ul>

            <p class="l-nota">
                @include('landing._icono', ['nombre' => 'candado'])
                <span>El colegio habilita el acceso en línea a cada familia, y cada familia ve únicamente la información de sus hijos.</span>
            </p>

            <a href="{{ $acceder['url'] }}" class="l-btn l-btn-azul mt-7">
                @include('landing._icono', ['nombre' => 'entrar'])
                {{ $acceder['texto'] }}
            </a>
        </div>

        {{-- Pantalla ilustrativa: solo formas, sin datos. --}}
        <div aria-hidden="true" data-reveal style="--retraso:120ms">
            <div class="l-telefono">
                <div class="l-telefono-pantalla">
                    <div class="l-telefono-barra">
                        <x-marca tono="oscuro" compacta />
                        <span><strong>Portal de familias</strong><small>Mis hijos</small></span>
                    </div>
                    <div class="l-telefono-cuerpo">
                        @foreach ([['Notas', 'var(--color-azul)'], ['Asistencia', 'var(--color-ok)'], ['Estado de cuenta', 'var(--color-carmesi)']] as [$titulo, $color])
                            <div class="l-tarjeta-mini" style="--acento: {{ $color }}">
                                <div class="l-tarjeta-mini-tit">{{ $titulo }} <span></span></div>
                                <span class="l-skel" style="width:88%"></span>
                                <span class="l-skel" style="width:64%"></span>
                                <span class="l-skel" style="width:76%"></span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
