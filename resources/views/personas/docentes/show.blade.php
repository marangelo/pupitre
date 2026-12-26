@php($nombre = $docente->nombres.' '.$docente->apellidos)
@php($vigentes = $docente->asignaciones->count())
<x-layouts.app title="Docente" :sub="$nombre" section="docentes">
    <x-slot:actions>
        <a href="{{ route('docentes.edit', $docente) }}" class="btn btn-line pressable">Editar</a>
    </x-slot:actions>

    <a href="{{ route('docentes.index') }}" class="volver pressable">← Docentes</a>

    <div class="expediente">
        <section class="card card-pad ficha" aria-label="Resumen">
            @include('personas._avatar', ['nombre' => $nombre, 'foto' => $docente->foto_ruta ? route('docentes.foto', $docente) : null, 'grande' => true])
            <div class="min-w-0 flex-1">
                <h2 class="ficha-nombre">{{ $nombre }}</h2>
                <p class="ficha-sub">{{ $docente->especialidad ?: 'Sin especialidad registrada' }}</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    @if ($docente->activo)
                        <span class="tag tag-ok">Activo</span>
                    @else
                        <span class="tag tag-bad">Retirado{{ $docente->fecha_salida ? ' el '.$docente->fecha_salida->format('d/m/Y') : '' }}</span>
                    @endif
                    <span class="tag tag-neutral"><span class="num">{{ $vigentes }}</span>&nbsp;{{ $vigentes === 1 ? 'clase' : 'clases' }} hoy</span>
                </div>
            </div>
        </section>

        <section class="card card-pad" aria-labelledby="t-datos">
            <h2 id="t-datos" class="bloque-titulo">Datos</h2>
            <dl class="datos">
                <div><dt>Documento</dt><dd>{{ $docente->documento }}</dd></div>
                <div><dt>Teléfono</dt><dd>@if ($docente->telefono)<a class="text-azul num" href="tel:{{ preg_replace('/[^0-9+]/', '', $docente->telefono) }}">{{ $docente->telefono }}</a>@else — @endif</dd></div>
                <div><dt>Correo</dt><dd>{{ $docente->correo ?: '—' }}</dd></div>
                <div><dt>Fecha de nacimiento</dt><dd>{{ $docente->fecha_nacimiento?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>Sexo</dt><dd>{{ $docente->sexo?->etiqueta() ?? '—' }}</dd></div>
                <div><dt>Dirección</dt><dd>{{ $docente->direccion ?: '—' }}</dd></div>
                <div><dt>Ingreso</dt><dd>{{ $docente->fecha_ingreso?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>Emergencia</dt><dd>{{ $docente->contacto_emergencia ?: '—' }}@if ($docente->telefono_emergencia)<span class="td-sub num">{{ $docente->telefono_emergencia }}</span>@endif</dd></div>
            </dl>
        </section>

        @include('personas._cuenta', [
            'usuario' => $docente->usuario,
            'correo' => $docente->correo,
            'crear' => route('docentes.cuenta', $docente),
            'editar' => route('docentes.edit', $docente),
            'explicacion' => 'Con su cuenta pondrá notas solo en las secciones y materias que tenga asignadas.',
            'bloqueado' => $docente->activo ? null : 'Tiene registrada la salida: no puede tener una cuenta activa.',
        ])

        {{-- Lo que imparte hoy (solo lectura: se asigna en Docentes por sección) --}}
        <section class="card card-pad expediente-ancho" aria-labelledby="t-clases">
            <div class="bloque-head">
                <h2 id="t-clases" class="bloque-titulo">Clases y guías vigentes</h2>
                @if (Route::has('asignaciones.index'))
                    <a href="{{ route('asignaciones.index') }}" class="btn btn-line btn-sm pressable">Docentes por sección</a>
                @endif
            </div>
            @if ($docente->guias->isNotEmpty())
                <p class="mb-3 flex flex-wrap gap-2">
                    @foreach ($docente->guias as $g)
                        <span class="tag tag-info">Guía de {{ $g->seccion->grado->nombre }} {{ $g->seccion->nombre }} · {{ $g->seccion->periodo->nombre }}</span>
                    @endforeach
                </p>
            @endif
            @if ($docente->asignaciones->isEmpty())
                <p class="vacio-sm">No tiene clases asignadas hoy.</p>
            @else
                <div class="tbl-box">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th scope="col">Materia</th>
                                <th scope="col">Sección</th>
                                <th scope="col">Año</th>
                                <th scope="col">Desde</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($docente->asignaciones->sortBy(fn ($a) => [$a->seccion->grado->orden, $a->seccion->nombre]) as $a)
                                <tr>
                                    <td><strong>{{ $a->materia->nombre }}</strong></td>
                                    <td>{{ $a->seccion->grado->nombre }} {{ $a->seccion->nombre }}</td>
                                    <td class="num">{{ $a->seccion->periodo->nombre }}</td>
                                    <td class="num">{{ $a->fecha_inicio->format('d/m/Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Salida del colegio --}}
        <section class="card card-pad expediente-ancho" aria-labelledby="t-salida">
            @if ($docente->activo)
                <h2 id="t-salida" class="bloque-titulo">Registrar salida</h2>
                <p class="field-hint">Si deja el colegio: se guarda la fecha, queda inactivo y su cuenta se desactiva. Sus notas y asignaciones anteriores se conservan.</p>
                @if ($vigentes || $docente->guias->isNotEmpty())
                    <div class="alerta mt-3" role="note">
                        Tiene <strong>{{ $vigentes }} {{ $vigentes === 1 ? 'clase vigente' : 'clases vigentes' }}</strong>@if ($docente->guias->isNotEmpty()) y es <strong>guía de {{ $docente->guias->count() }} {{ $docente->guias->count() === 1 ? 'sección' : 'secciones' }}</strong>@endif.
                        Después de registrar la salida, haz el relevo en Docentes por sección (se cierran con fecha de fin; no se borran).
                    </div>
                @endif
                <form method="POST" action="{{ route('docentes.salida', $docente) }}" class="salida-form mt-3" novalidate
                      data-swal-confirm="¿Registrar la salida de {{ $nombre }}?" data-swal-texto="Quedará inactivo y no podrá iniciar sesión." data-swal-boton="Sí, registrar salida" data-swal-peligro>
                    @csrf
                    <x-campo.fecha name="fecha_salida" label="Fecha de salida" :value="now()->toDateString()" required :min="$docente->fecha_ingreso?->toDateString()" />
                    <button type="submit" class="btn btn-line text-danger pressable">Registrar salida</button>
                </form>
            @else
                <h2 id="t-salida" class="bloque-titulo">Salida registrada</h2>
                <p class="field-hint">Dejó el colegio el {{ $docente->fecha_salida?->format('d/m/Y') ?? '—' }}. Si regresa, reincorpóralo; su cuenta se activa aparte.</p>
                <form method="POST" action="{{ route('docentes.reincorporar', $docente) }}" class="mt-3"
                      data-swal-confirm="¿Reincorporar a {{ $nombre }}?" data-swal-texto="Se borrará la fecha de salida y volverá a estar activo." data-swal-boton="Sí, reincorporar">
                    @csrf
                    <button type="submit" class="btn btn-line pressable">Reincorporar</button>
                </form>
            @endif
        </section>
    </div>
</x-layouts.app>
