@if ($contadores)
    <span data-contadores data-activas="{{ $contadores['activas'] }}" data-todas="{{ $contadores['todas'] }}" data-retiradas="{{ $contadores['retiradas'] }}" hidden></span>
@endif

@if (! $matriculas || ! $matriculas->count())
    <div class="empty">
        <strong>Sin resultados</strong>
        @if ($q !== '')
            No hay alumnos que coincidan con “{{ $q }}”.
        @elseif ($seccion)
            No hay matrículas en {{ $seccion->grado->nombre }} {{ $seccion->nombre }} con este filtro.
        @else
            No hay matrículas en {{ $periodo?->nombre }} con este filtro.
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl">
            <thead>
                <tr>
                    <x-th-orden campo="alumno" :orden="$orden">Alumno</x-th-orden>
                    <x-th-orden campo="seccion" :orden="$orden">Sección</x-th-orden>
                    <th scope="col">Matrícula</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($matriculas as $m)
                    <tr @class(['row-off' => $m->estado === \App\Enums\EstadoMatricula::Retirada])>
                        <td>
                            <strong>{{ $m->alumno->apellidos }}, {{ $m->alumno->nombres }}</strong>
                            <span class="td-sub">{{ $m->alumno->codigo }}</span>
                        </td>
                        <td>{{ $m->seccion->grado->nombre }} {{ $m->seccion->nombre }}</td>
                        <td>
                            <span @class(['tag', 'tag-ok' => $m->estado === \App\Enums\EstadoMatricula::Activa, 'tag-neutral' => $m->estado !== \App\Enums\EstadoMatricula::Activa])>{{ $m->estado->etiqueta() }}</span>
                        </td>
                        <td class="text-right">
                            <a href="{{ route('boletines.show', $m) }}" class="btn btn-line btn-sm pressable" aria-label="Ver boletín de {{ $m->alumno->nombres }} {{ $m->alumno->apellidos }}">Ver boletín</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-paginador :p="$matriculas" nombre="alumnos" />
@endif
