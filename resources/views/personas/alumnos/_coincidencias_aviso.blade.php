{{-- Aviso en "Nuevo alumno": solo si hay alguien parecido; si no, nada (no estorba al registrar). --}}
@if ($coincidencias->isNotEmpty())
    <div class="coincidencias-aviso" role="status">
        <p><strong>¿Ya está registrado?</strong> {{ $coincidencias->count() === 1 ? 'Hay un alumno parecido' : 'Hay '.$coincidencias->count().' alumnos parecidos' }}. Si es uno de ellos, abre su expediente en lugar de registrarlo otra vez.</p>
        <ul class="coincidencias mt-2">
            @foreach ($coincidencias as $c)
                <li>
                    <a href="{{ route('alumnos.show', $c) }}" class="coincidencia pressable">
                        <span class="min-w-0">
                            <strong class="block truncate">{{ $c->apellidos }}, {{ $c->nombres }}</strong>
                            <span class="td-sub"><span class="num">{{ $c->codigo }}</span> · {{ $c->documento ?: 'Sin documento' }} · {{ $c->fecha_nacimiento->format('d/m/Y') }}</span>
                        </span>
                        @unless ($c->activo)<span class="tag tag-bad">Inactivo</span>@endunless
                        <span class="coincidencia-ir" aria-hidden="true">›</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
