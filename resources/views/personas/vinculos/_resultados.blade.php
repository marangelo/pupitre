{{-- Resultados del buscador de la ventana "Vincular" (se recarga con fetch). Cada fila elige a la persona. --}}
@php($esAlumno = $desde === 'alumno')
@if (mb_strlen($q) < 2)
    <p class="field-hint">{{ $esAlumno ? 'Escribe el nombre, la cédula o el teléfono del encargado.' : 'Escribe el nombre, el código o la cédula del alumno.' }}</p>
@elseif ($resultados->isEmpty())
    <p class="field-hint">Nadie coincide con “{{ $q }}”. Los que ya están vinculados no aparecen.</p>
@else
    <ul class="vincular-lista" role="list">
        @foreach ($resultados as $r)
            @php($detalle = $esAlumno ? trim($r->telefono.($r->documento ? ' · '.$r->documento : '')) : $r->codigo.($r->documento ? ' · '.$r->documento : '').($r->activo ? '' : ' · Inactivo'))
            <li>
                <button type="button" class="vincular-opcion pressable" data-vincular-elegir data-id="{{ $r->id }}"
                        data-nombre="{{ $r->nombres }} {{ $r->apellidos }}" data-detalle="{{ $detalle }}">
                    @include('personas._avatar', ['nombre' => $r->nombres.' '.$r->apellidos, 'foto' => null])
                    <span class="min-w-0 flex-1 text-left">
                        <strong class="block truncate">{{ $r->apellidos }}, {{ $r->nombres }}</strong>
                        <span class="td-sub">{{ $detalle }}</span>
                    </span>
                    <span class="coincidencia-ir" aria-hidden="true">›</span>
                </button>
            </li>
        @endforeach
    </ul>
@endif
