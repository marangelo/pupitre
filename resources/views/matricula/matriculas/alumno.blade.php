<x-layouts.app title="Nueva matrícula" sub="Paso 1 de 2 · Busca al alumno para no registrarlo dos veces" section="matriculas">
    <x-slot:actions>
        <a href="{{ route('matriculas.index') }}" class="btn btn-line pressable">← Volver</a>
    </x-slot:actions>

    <div class="card card-pad mb-4">
        <form method="GET" action="{{ route('matriculas.create') }}" role="search" class="grid gap-3 sm:flex sm:items-end">
            @if ($periodo)<input type="hidden" name="periodo" value="{{ $periodo }}">@endif
            <div class="field grow">
                <label class="field-label" for="buscar-alumno">Documento, código o apellido</label>
                <input id="buscar-alumno" class="input" type="search" name="q" value="{{ $q }}" minlength="2" autocomplete="off" spellcheck="false" enterkeyhint="search" autofocus
                       placeholder="Ej.: 001-010115-0001A, ALU-000123 o Pérez">
            </div>
            <button type="submit" class="btn btn-solid pressable mat-tactil">Buscar</button>
        </form>
    </div>

    @if ($q !== '')
        <div class="card">
            @if (mb_strlen($q) < 2)
                <div class="empty"><strong>Escribe al menos 2 caracteres</strong></div>
            @elseif ($alumnos->isEmpty())
                <div class="empty">
                    <strong>No hay alumnos que coincidan con “{{ $q }}”</strong>
                    Revisa el documento o el apellido. Si es la primera vez que viene, regístralo primero.
                    @if ($rutaNuevoAlumno)
                        <div class="mt-4"><a href="{{ $rutaNuevoAlumno }}" class="btn btn-solid pressable">Registrar alumno</a></div>
                    @endif
                </div>
            @else
                <ul class="mat-lista" role="list">
                    @foreach ($alumnos as $a)
                        @php($ultima = $a->matriculas->first())
                        <li>
                            <a href="{{ route('matriculas.create', array_filter(['alumno' => $a->id, 'periodo' => $periodo])) }}" class="mat-lista-item pressable" @if (! $a->activo) aria-disabled="true" @endif>
                                <span class="min-w-0">
                                    <strong class="block truncate">{{ $a->apellidos }}, {{ $a->nombres }}</strong>
                                    <span class="td-sub"><span class="num">{{ $a->codigo }}</span>@if ($a->documento) · {{ $a->documento }}@endif</span>
                                    <span class="td-sub">
                                        @if ($ultima)
                                            Última matrícula: {{ $ultima->periodo->nombre }}, {{ $ultima->seccion->grado->nombre }} {{ $ultima->seccion->nombre }} ({{ mb_strtolower($ultima->estado->etiqueta()) }})
                                        @else
                                            Sin matrículas
                                        @endif
                                    </span>
                                </span>
                                @if ($a->activo)
                                    <span class="btn btn-line btn-sm">Matricular</span>
                                @else
                                    <span class="tag tag-bad">Inactivo</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if ($rutaNuevoAlumno)
                    <p class="td-sub border-line border-t px-4 py-3">¿No está en la lista? <a class="text-azul font-semibold" href="{{ $rutaNuevoAlumno }}">Registrar alumno</a></p>
                @endif
            @endif
        </div>
    @endif
</x-layouts.app>
