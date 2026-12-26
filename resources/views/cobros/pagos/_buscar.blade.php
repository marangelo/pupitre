{{-- Resultados de la ventana "Registrar pago" (se recargan con fetch). Tocar a alguien abre su cobro con lo que debe. --}}
@if (mb_strlen($q) < 2)
    <p class="field-hint">Escribe el nombre o el código del alumno, o el nombre, la cédula o el teléfono del encargado.</p>
@elseif ($alumnos->isEmpty() && $encargados->isEmpty())
    <p class="field-hint">Nadie coincide con “{{ $q }}”.</p>
@else
    <ul class="vincular-lista" role="list">
        @foreach ($alumnos as $a)
            <li>
                <a href="{{ route('pagos.create', ['alumno' => $a->id]) }}" class="vincular-opcion pressable">
                    @include('personas._avatar', ['nombre' => $a->nombres.' '.$a->apellidos, 'foto' => null])
                    <span class="min-w-0 flex-1 text-left">
                        <strong class="block truncate">{{ $a->apellidos }}, {{ $a->nombres }}</strong>
                        <span class="td-sub">Alumno · <span class="num">{{ $a->codigo }}</span>@unless ($a->activo) · inactivo @endunless</span>
                    </span>
                    <span class="coincidencia-ir" aria-hidden="true">›</span>
                </a>
            </li>
        @endforeach
        @foreach ($encargados as $e)
            <li>
                <a href="{{ route('pagos.create', ['encargado' => $e->id]) }}" class="vincular-opcion pressable">
                    @include('personas._avatar', ['nombre' => $e->nombres.' '.$e->apellidos, 'foto' => null])
                    <span class="min-w-0 flex-1 text-left">
                        <strong class="block truncate">{{ $e->apellidos }}, {{ $e->nombres }}</strong>
                        <span class="td-sub">Encargado · {{ $e->alumnos_count }} {{ $e->alumnos_count === 1 ? 'alumno' : 'alumnos' }}@if ($e->telefono) · {{ $e->telefono }}@endif</span>
                    </span>
                    <span class="tag tag-info">Familia</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif