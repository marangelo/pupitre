@if ($contadores)
    <span data-contadores @foreach ($contadores as $clave => $n) data-{{ $clave }}="{{ $n }}" @endforeach hidden></span>
@endif

@if ($error)
    <div class="empty">
        <strong>Sin conexión a la base de datos</strong>
        No se pudo consultar MySQL. Intenta de nuevo en un momento.
    </div>
@elseif (! $matriculas || ! $matriculas->count())
    <div class="empty">
        <strong>Sin matrículas</strong>
        @if ($q !== '')
            Ningún alumno coincide con “{{ $q }}”@if ($f !== 'todas') en este filtro @endif.
        @elseif ($f !== 'todas')
            No hay matrículas en este estado.
        @else
            Aún no hay alumnos matriculados{{ $periodo ? ' en '.$periodo->nombre : '' }}.
            @if ($periodo)
                <div class="mt-4"><a href="{{ route('matriculas.create', ['periodo' => $periodo->id]) }}" class="btn btn-solid pressable">Nueva matrícula</a></div>
            @endif
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl mat-tbl">
            <thead>
                <tr>
                    <x-th-orden campo="alumno" :orden="$orden">Alumno</x-th-orden>
                    <x-th-orden campo="seccion" :orden="$orden">Sección</x-th-orden>
                    <th scope="col">Tipo</th>
                    <th scope="col">Estado</th>
                    <x-th-orden campo="fecha" :orden="$orden">Matrícula</x-th-orden>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($matriculas as $m)
                    <tr @class(['row-off' => $m->estado === \App\Enums\EstadoMatricula::Retirada])>
                        <td>
                            <a href="{{ route('matriculas.show', $m) }}" class="mat-enlace">{{ $m->alumno->apellidos }}, {{ $m->alumno->nombres }}</a>
                            <span class="td-sub num">{{ $m->alumno->codigo }}</span>
                        </td>
                        <td>{{ $m->seccion->grado->nombre }} {{ $m->seccion->nombre }}</td>
                        <td>{{ $m->tipo->etiqueta() }}</td>
                        <td>@include('matricula.matriculas._estado', ['estado' => $m->estado])</td>
                        <td class="whitespace-nowrap">{{ $m->fecha_matricula->format('d/m/Y') }}</td>
                        <td class="text-right">
                            <a href="{{ route('matriculas.show', $m) }}" class="btn btn-line btn-sm pressable" aria-label="Ver la matrícula de {{ $m->alumno->nombres }} {{ $m->alumno->apellidos }}">Ver</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-paginador :p="$matriculas" nombre="matrículas" />
@endif
