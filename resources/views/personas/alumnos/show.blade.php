@php($nombre = $alumno->nombres.' '.$alumno->apellidos)
<x-layouts.app title="Expediente" :sub="$alumno->apellidos.', '.$alumno->nombres" section="alumnos">
    <x-slot:actions>
        <a href="{{ route('alumnos.edit', $alumno) }}" class="btn btn-line pressable">Editar</a>
        @if (Route::has('matriculas.create') && $alumno->activo)
            <a href="{{ route('matriculas.create', ['alumno' => $alumno->id]) }}" class="btn btn-solid pressable">Matricular</a>
        @endif
    </x-slot:actions>

    <a href="{{ route('alumnos.index') }}" class="volver pressable">← Alumnos</a>

    <div class="expediente">
        {{-- Encabezado de la ficha --}}
        <section class="card card-pad ficha" aria-label="Resumen">
            @include('personas._avatar', ['nombre' => $nombre, 'foto' => $alumno->foto_ruta ? route('alumnos.foto', $alumno) : null, 'grande' => true])
            <div class="min-w-0 flex-1">
                <h2 class="ficha-nombre">{{ $nombre }}</h2>
                <p class="ficha-sub">
                    <span class="num">{{ $alumno->codigo }}</span>
                    @if ($alumno->documento) · {{ $alumno->documento }} @endif
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    @if ($alumno->activo)
                        <span class="tag tag-ok">Activo</span>
                    @else
                        <span class="tag tag-bad">Inactivo</span>
                    @endif
                    @php($actual = $periodo ? $matriculas->firstWhere('periodo_id', $periodo->id) : null)
                    @if ($actual)
                        <span class="tag tag-info">{{ $actual->seccion->grado->nombre }} {{ $actual->seccion->nombre }} · {{ $actual->periodo->nombre }}</span>
                    @elseif ($periodo)
                        <span class="tag tag-neutral">Sin matrícula en {{ $periodo->nombre }}</span>
                    @endif
                </div>
            </div>
            <form method="POST" action="{{ route('alumnos.estado', $alumno) }}" class="ficha-accion"
                  @if ($alumno->activo) data-swal-confirm="¿Desactivar a {{ $nombre }}?" data-swal-texto="No se borra: sus matrículas, notas y pagos se conservan. Podrás activarlo de nuevo." data-swal-boton="Sí, desactivar" data-swal-peligro @endif>
                @csrf
                @method('PATCH')
                <input type="hidden" name="activo" value="{{ $alumno->activo ? 0 : 1 }}">
                <button type="submit" class="btn btn-line btn-sm pressable">{{ $alumno->activo ? 'Desactivar' : 'Activar' }}</button>
            </form>
        </section>

        {{-- Datos personales --}}
        <section class="card card-pad" aria-labelledby="t-datos">
            <h2 id="t-datos" class="bloque-titulo">Datos personales</h2>
            <dl class="datos">
                <div><dt>Fecha de nacimiento</dt><dd>{{ $alumno->fecha_nacimiento->format('d/m/Y') }} <span class="td-sub">{{ $alumno->fecha_nacimiento->age }} años</span></dd></div>
                <div><dt>Sexo</dt><dd>{{ $alumno->sexo->etiqueta() }}</dd></div>
                <div><dt>Documento</dt><dd>{{ $alumno->documento ?: '—' }}</dd></div>
                <div><dt>Dirección</dt><dd>{{ $alumno->direccion ?: '—' }}</dd></div>
                <div><dt>Registrado</dt><dd>{{ $alumno->creado_en ? $alumno->creado_en->format('d/m/Y') : '—' }}</dd></div>
            </dl>
        </section>

        {{-- Encargados --}}
        <section class="card card-pad" aria-labelledby="t-encargados">
            <div class="bloque-head">
                <h2 id="t-encargados" class="bloque-titulo">Encargados</h2>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn btn-line btn-sm pressable" data-modal-abrir="vincular">Vincular existente</button>
                    <a href="{{ route('encargados.create', ['alumno' => $alumno->id]) }}" class="btn btn-solid btn-sm pressable">Registrar nuevo</a>
                </div>
            </div>
            @if ($alumno->encargados->isEmpty())
                <p class="vacio-sm">Aún no tiene encargados. Vincula a su madre, padre o tutor para que pueda pagar y consultar en línea.</p>
            @else
                <ul class="lista-personas">
                    @foreach ($alumno->encargados as $e)
                        <li>
                            <a href="{{ route('encargados.show', $e) }}" class="persona-celda min-w-0 flex-1">
                                @include('personas._avatar', ['nombre' => $e->nombres.' '.$e->apellidos, 'foto' => null])
                                <span class="min-w-0">
                                    <strong class="block truncate">{{ $e->nombres }} {{ $e->apellidos }}</strong>
                                    <span class="td-sub">{{ ucfirst($e->pivot->parentesco) }} · {{ $e->telefono }}</span>
                                </span>
                            </a>
                            <span class="flex flex-wrap gap-1">
                                @if ($e->pivot->es_principal)<span class="tag tag-info">Principal</span>@endif
                                @if ($e->pivot->acceso_en_linea)
                                    <span class="tag tag-ok">Ve en línea</span>
                                @else
                                    <span class="tag tag-neutral">Sin acceso en línea</span>
                                @endif
                            </span>
                            <span class="flex gap-2">
                                <button type="button" class="btn btn-line btn-sm pressable" aria-label="Editar vínculo con {{ $e->nombres }}" data-modal-abrir="editar-vinculo" data-editar-vinculo
                                        data-accion="{{ route('vinculos.update', [$alumno, $e]) }}" data-titulo="{{ $e->nombres }} {{ $e->apellidos }} · {{ $alumno->nombres }} {{ $alumno->apellidos }}"
                                        data-parentesco="{{ $e->pivot->parentesco }}" data-principal="{{ (int) $e->pivot->es_principal }}" data-acceso="{{ (int) $e->pivot->acceso_en_linea }}">Editar</button>
                                <form method="POST" action="{{ route('vinculos.destroy', [$alumno, $e]) }}"
                                      data-swal-confirm="¿Desvincular a {{ $e->nombres }} {{ $e->apellidos }}?" data-swal-texto="Dejará de ver a {{ $alumno->nombres }} en línea. El encargado no se borra." data-swal-boton="Sí, desvincular" data-swal-peligro>
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="volver" value="alumno">
                                    <button type="submit" class="btn btn-line btn-sm pressable">Quitar</button>
                                </form>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Historial de matrículas (solo lectura: matricular es del módulo Matrículas) --}}
        <section class="card card-pad expediente-ancho" aria-labelledby="t-matriculas">
            <div class="bloque-head">
                <h2 id="t-matriculas" class="bloque-titulo">Matrículas por año</h2>
                @if (Route::has('matriculas.create') && $alumno->activo)
                    <a href="{{ route('matriculas.create', ['alumno' => $alumno->id]) }}" class="btn btn-line btn-sm pressable">Matricular</a>
                @endif
            </div>
            @if ($matriculas->isEmpty())
                <p class="vacio-sm">Todavía no tiene matrículas.@if (Route::has('matriculas.create') && $alumno->activo) <a class="text-azul font-semibold" href="{{ route('matriculas.create', ['alumno' => $alumno->id]) }}">Matricularlo</a>@endif</p>
            @else
                <div class="tbl-box">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th scope="col">Año</th>
                                <th scope="col">Grado y sección</th>
                                <th scope="col">Tipo</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($matriculas as $m)
                                <tr>
                                    <td class="num"><strong>{{ $m->periodo->nombre }}</strong></td>
                                    <td>{{ $m->seccion->grado->nombre }} {{ $m->seccion->nombre }}</td>
                                    <td>{{ $m->tipo->etiqueta() }}@if ($m->colegio_procedencia)<span class="td-sub">De {{ $m->colegio_procedencia }}</span>@endif</td>
                                    <td>
                                        @php($tono = ['activa' => 'tag-ok', 'pendiente' => 'tag-warn', 'retirada' => 'tag-bad', 'finalizada' => 'tag-neutral'][$m->estado->value] ?? 'tag-neutral')
                                        <span class="tag {{ $tono }}">{{ $m->estado->etiqueta() }}</span>
                                        @if ($m->fecha_retiro)<span class="td-sub">{{ $m->fecha_retiro->format('d/m/Y') }}{{ $m->motivo_retiro ? ' · '.$m->motivo_retiro : '' }}</span>@endif
                                    </td>
                                    <td class="num">{{ $m->fecha_matricula->format('d/m/Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Notas y cuenta: los llenan otros módulos --}}
        <section class="card card-pad expediente-ancho" aria-labelledby="t-mas">
            <h2 id="t-mas" class="bloque-titulo">Notas y estado de cuenta</h2>
            <div class="accesos">
                @php($ultimaMatricula = $matriculas->first())
                @if (Route::has('boletines.show') && $ultimaMatricula)
                    <a href="{{ route('boletines.show', $ultimaMatricula) }}" class="acceso-rapido pressable">
                        <strong>Boletín de notas</strong><span class="td-sub">Notas por corte y nota final</span><span aria-hidden="true">›</span>
                    </a>
                @else
                    <div class="acceso-rapido is-off"><strong>Boletín de notas</strong><span class="td-sub">Aparece cuando tenga una matrícula</span></div>
                @endif
                @if (Route::has('cuentas.alumno'))
                    <a href="{{ route('cuentas.alumno', $alumno) }}" class="acceso-rapido pressable">
                        <strong>Estado de cuenta</strong><span class="td-sub">Cargos, pagos y saldo</span><span aria-hidden="true">›</span>
                    </a>
                @else
                    <div class="acceso-rapido is-off"><strong>Estado de cuenta</strong><span class="td-sub">No disponible</span></div>
                @endif
            </div>
        </section>
    </div>
    @include('personas.vinculos._modal', ['desde' => 'alumno', 'alumno' => $alumno, 'encargado' => null])
    @include('personas.vinculos._modal-editar', ['volver' => 'alumno'])
</x-layouts.app>
