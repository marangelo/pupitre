@php
    $esAlumno = $desde === 'alumno';
    $titulo = $esAlumno ? 'Vincular encargado' : 'Vincular alumno';
    $sub = $esAlumno ? 'A '.$alumno->nombres.' '.$alumno->apellidos : 'A '.$encargado->nombres.' '.$encargado->apellidos;
    $volver = $esAlumno ? route('alumnos.show', $alumno) : route('encargados.show', $encargado);
    $accion = $esAlumno ? route('alumnos.vincular', $alumno) : route('encargados.vincular', $encargado);
@endphp
<x-layouts.app :title="$titulo" :sub="$sub" :section="$esAlumno ? 'alumnos' : 'encargados'">
    <a href="{{ $volver }}" class="volver pressable">← Volver</a>

    <section class="card card-pad mb-4">
        <form method="GET" action="{{ $accion }}" role="search">
            <label class="search-box">
                <span class="sr-only">Buscar</span>
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" value="{{ $q }}" autocomplete="off" spellcheck="false" enterkeyhint="search" autofocus
                       placeholder="{{ $esAlumno ? 'Nombre, documento o teléfono del encargado…' : 'Código, documento o apellido del alumno…' }}">
            </label>
        </form>
        @if ($esAlumno)
            <p class="field-hint mt-2">¿No está registrado? <a class="text-azul font-semibold" href="{{ route('encargados.create', ['alumno' => $alumno->id]) }}">Registrar encargado nuevo</a></p>
        @endif
    </section>

    @if (mb_strlen($q) >= 2)
        @if ($resultados->isEmpty())
            <div class="card empty"><strong>Sin resultados</strong>Nadie coincide con “{{ $q }}” (los ya vinculados no aparecen).</div>
        @else
            @error('encargado_id')<div class="alerta mb-3" role="alert">{{ $message }}</div>@enderror
            <ul class="vinculo-lista">
                @foreach ($resultados as $r)
                    <li class="card card-pad">
                        <form method="POST" action="{{ route('vinculos.store') }}" class="vinculo-form" novalidate>
                            @csrf
                            <input type="hidden" name="alumno_id" value="{{ $esAlumno ? $alumno->id : $r->id }}">
                            <input type="hidden" name="encargado_id" value="{{ $esAlumno ? $r->id : $encargado->id }}">
                            <input type="hidden" name="volver" value="{{ $desde }}">
                            <div class="persona-celda">
                                @include('personas._avatar', ['nombre' => $r->nombres.' '.$r->apellidos, 'foto' => null])
                                <span class="min-w-0">
                                    <strong class="block truncate">{{ $r->apellidos }}, {{ $r->nombres }}</strong>
                                    <span class="td-sub">
                                        @if ($esAlumno)
                                            {{ $r->telefono }}{{ $r->documento ? ' · '.$r->documento : '' }}
                                        @else
                                            <span class="num">{{ $r->codigo }}</span>{{ $r->documento ? ' · '.$r->documento : '' }}{{ $r->activo ? '' : ' · Inactivo' }}
                                        @endif
                                    </span>
                                </span>
                            </div>
                            <div class="vinculo-campos">
                                <label class="field">
                                    <span class="field-label">Parentesco</span>
                                    <input class="input" name="parentesco" maxlength="30" required list="parentescos-{{ $r->id }}" placeholder="madre, padre, tutor…" autocomplete="off">
                                    <datalist id="parentescos-{{ $r->id }}">
                                        @foreach (['madre', 'padre', 'abuela', 'abuelo', 'tía', 'tío', 'tutora', 'tutor'] as $p)<option value="{{ $p }}"></option>@endforeach
                                    </datalist>
                                </label>
                                <label class="check check-sm"><input type="hidden" name="es_principal" value="0"><input type="checkbox" name="es_principal" value="1"><span>Principal</span></label>
                                <label class="check check-sm"><input type="hidden" name="acceso_en_linea" value="0"><input type="checkbox" name="acceso_en_linea" value="1" checked><span>Ve en línea</span></label>
                                <button type="submit" class="btn btn-solid btn-sm pressable">Vincular</button>
                            </div>
                        </form>
                    </li>
                @endforeach
            </ul>
            @error('parentesco')<div class="alerta mt-3" role="alert">{{ $message }}</div>@enderror
        @endif
    @endif
</x-layouts.app>
