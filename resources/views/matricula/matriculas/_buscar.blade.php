{{-- Resultados de la ventana "Matricular" (se recargan con fetch). Tocar un alumno abre su matrícula con todo cargado. --}}
@if (mb_strlen($q) < 2)
    <p class="field-hint">Escribe el nombre, el código o la cédula del alumno.</p>
@elseif ($alumnos->isEmpty())
    <p class="field-hint">Nadie coincide con “{{ $q }}”. Si es la primera vez que viene, regístralo primero.</p>
@else
    <ul class="vincular-lista" role="list">
        @foreach ($alumnos as $a)
            @php
                $ya = $periodo ? $a->matriculas->firstWhere('periodo_id', $periodo->id) : null;
                $ultima = $a->matriculas->first();
                $url = $ya ? route('matriculas.show', $ya) : route('matriculas.create', array_filter(['alumno' => $a->id, 'periodo' => $periodo?->id]));
            @endphp
            <li>
                <a href="{{ $url }}" class="vincular-opcion pressable" @unless ($a->activo) aria-disabled="true" @endunless>
                    @include('personas._avatar', ['nombre' => $a->nombres.' '.$a->apellidos, 'foto' => $a->foto_ruta ? route('alumnos.foto', $a) : null])
                    <span class="min-w-0 flex-1 text-left">
                        <strong class="block truncate">{{ $a->apellidos }}, {{ $a->nombres }}</strong>
                        <span class="td-sub"><span class="num">{{ $a->codigo }}</span> ·
                            @if ($ultima)
                                {{ $ultima->periodo->nombre }}: {{ $ultima->seccion->grado->nombre }} {{ $ultima->seccion->nombre }}
                            @else
                                Nunca matriculado
                            @endif
                        </span>
                    </span>
                    @if ($ya)
                        <span class="tag tag-ok">Ya matriculado</span>
                    @elseif (! $a->activo)
                        <span class="tag tag-bad">Inactivo</span>
                    @else
                        <span class="coincidencia-ir" aria-hidden="true">›</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
@endif