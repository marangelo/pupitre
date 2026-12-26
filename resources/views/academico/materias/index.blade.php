<x-layouts.app title="Materias y escalas" sub="Las clases del boletín y las escalas con las que se obtiene su nota cualitativa" section="materias">
    <x-slot:actions>
        <a href="{{ route('escalas.create') }}" class="btn btn-line pressable">Nueva escala</a>
        <a href="{{ route('materias.create') }}" class="btn btn-solid pressable">Nueva materia</a>
    </x-slot:actions>

    {{-- ---------- Escalas ---------- --}}
    <section class="mb-4" aria-labelledby="t-escalas">
        <div class="aca-card-head mb-3">
            <h2 id="t-escalas" class="aca-h2">Escalas</h2>
            @if ($faltanEscalasColegio)
                <form method="POST" action="{{ route('escalas.colegio') }}">
                    @csrf
                    <button type="submit" class="btn btn-solid btn-sm pressable">Crear escalas del colegio</button>
                </form>
            @endif
        </div>

        @if ($escalas->isEmpty())
            <div class="card empty">
                <strong>Aún no hay escalas</strong>
                Toda materia necesita una escala. Crea las dos del colegio (Clases: AA/AS/AE/AI; Desempeño Personal y Ciudadano: AA/AS/AF/AI) con un toque.
            </div>
        @else
            <div class="aca-escalas">
                @foreach ($escalas as $e)
                    <article class="card card-pad aca-escala">
                        <div class="aca-card-head">
                            <div class="min-w-0">
                                <h3 class="text-ink text-[15px] font-semibold">{{ $e->nombre }}</h3>
                                <p class="field-hint">{{ $e->materias_count }} {{ $e->materias_count === 1 ? 'materia' : 'materias' }}</p>
                            </div>
                            <div class="flex gap-2">
                                <a href="{{ route('escalas.edit', $e) }}" class="btn btn-line btn-sm pressable" aria-label="Editar la escala {{ $e->nombre }}">Editar</a>
                                @unless ($e->materias_count)
                                    <form method="POST" action="{{ route('escalas.destroy', $e) }}"
                                          data-swal-confirm="¿Eliminar la escala {{ $e->nombre }}?" data-swal-texto="Ninguna materia la usa." data-swal-boton="Sí, eliminar" data-swal-peligro>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-line btn-sm pressable">Eliminar</button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                        <ol class="aca-niveles">
                            @foreach ($e->niveles as $n)
                                <li>
                                    <span class="aca-nivel-cod">{{ $n->codigo }}</span>
                                    <span class="aca-nivel-nom">{{ $n->nombre }}</span>
                                    <span class="aca-nivel-rango num">{{ $n->minimo }}–{{ $n->maximo }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ---------- Materias ---------- --}}
    <h2 class="aca-h2 mb-3">Materias</h2>

    <x-supuesto class="mb-3">El boletín también lista, sin notas, Economía, Sociología, Filosofía, Historia, Química, Física y Biología. Falta confirmar si se registran como materias.</x-supuesto>

    <div class="card" data-listado data-endpoint="{{ route('materias.buscar') }}">
        <x-listado-toolbar :action="route('materias.index')" :listado="$listado" buscar="Buscar por nombre o código…"
            :filtros="['todas' => 'Todas', 'en_plan' => 'En algún plan', 'sin_plan' => 'Sin plan']" />

        <div data-results aria-live="polite" aria-busy="false">
            @include('academico.materias._resultados', $listado)
        </div>
    </div>
</x-layouts.app>
