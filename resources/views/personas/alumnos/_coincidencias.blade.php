{{-- Posibles coincidencias al registrar un alumno (se recarga con fetch desde personas.js). --}}
@if (mb_strlen($q) < 2)
    <p class="field-hint">Escribe al menos 2 letras o números del documento, el código o el apellido.</p>
@elseif ($coincidencias->isEmpty())
    <p class="coincidencias-vacio">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
        Nadie coincide con “{{ $q }}”. Puedes registrarlo abajo.
    </p>
@else
    <p class="field-hint mb-2">{{ $coincidencias->count() === 8 ? 'Las primeras 8 coincidencias' : $coincidencias->count().' '.($coincidencias->count() === 1 ? 'coincidencia' : 'coincidencias') }} con “{{ $q }}”. ¿Es alguno de ellos? Abre su expediente en lugar de registrarlo otra vez.</p>
    <ul class="coincidencias">
        @foreach ($coincidencias as $c)
            <li>
                <a href="{{ route('alumnos.show', $c) }}" class="coincidencia pressable">
                    <span class="min-w-0">
                        <strong class="block truncate">{{ $c->apellidos }}, {{ $c->nombres }}</strong>
                        <span class="td-sub">
                            <span class="num">{{ $c->codigo }}</span> · {{ $c->documento ?: 'Sin documento' }} · {{ $c->fecha_nacimiento->format('d/m/Y') }}
                        </span>
                    </span>
                    @unless ($c->activo)<span class="tag tag-bad">Inactivo</span>@endunless
                    <span class="coincidencia-ir" aria-hidden="true">›</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
