<span data-contadores data-todas="{{ $contadores['todas'] }}" data-obligatorias="{{ $contadores['obligatorias'] }}" data-opcionales="{{ $contadores['opcionales'] }}" hidden></span>

@if (! $actividades->count())
    <div class="empty">
        <strong>Sin actividades</strong>
        @if ($q !== '')
            No hay actividades que coincidan con “{{ $q }}”.
        @else
            Aún no hay actividades en este año.
            @if ($periodoId)<a href="{{ route('actividades.create', ['periodo' => $periodoId]) }}" class="text-azul font-semibold">Crear actividad</a>@endif
        @endif
    </div>
@else
    <div class="tbl-box">
        <table class="tbl">
            <thead>
                <tr>
                    <x-th-orden campo="nombre" :orden="$orden">Actividad</x-th-orden>
                    <x-th-orden campo="fecha" :orden="$orden">Fecha</x-th-orden>
                    <th scope="col" class="th-num">Precios</th>
                    <th scope="col" class="th-num">Cargos</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($actividades as $a)
                    <tr>
                        <td>
                            <a href="{{ route('actividades.show', $a) }}" class="font-semibold text-ink hover:text-azul">{{ $a->nombre }}</a>
                            @if ($a->obligatoria)<span class="tag tag-warn ml-1">Obligatoria</span>@endif
                            @if ($a->descripcion)<span class="td-sub">{{ \Illuminate\Support\Str::limit($a->descripcion, 80) }}</span>@endif
                        </td>
                        <td>{{ $a->fecha ? $a->fecha->format('d/m/Y') : '—' }}</td>
                        <td class="td-num">{{ number_format($a->costos_count) }}</td>
                        <td class="td-num">{{ number_format($a->cargos_count) }}</td>
                        <td><div class="flex justify-end"><a href="{{ route('actividades.show', $a) }}" class="btn btn-line btn-sm" aria-label="Ver {{ $a->nombre }}">Ver</a></div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <x-paginador :p="$actividades" nombre="actividades" />
@endif
