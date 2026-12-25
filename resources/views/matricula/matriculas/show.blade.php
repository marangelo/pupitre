@use('App\Enums\EstadoMatricula')
@php
    $a = $matricula->alumno;
    $retirada = $matricula->estado === EstadoMatricula::Retirada;
    $retirable = in_array($matricula->estado, [EstadoMatricula::Pendiente, EstadoMatricula::Activa], true);
    $nombreSeccion = $matricula->seccion->grado->nombre.' '.$matricula->seccion->nombre;
@endphp
<x-layouts.app :title="$a->nombres.' '.$a->apellidos" :sub="'Matrícula '.$matricula->periodo->nombre.' · '.$nombreSeccion" section="matriculas">
    <x-slot:actions>
        <a href="{{ route('matriculas.index', ['periodo' => $matricula->periodo_id, 'seccion' => $matricula->seccion_id]) }}" class="btn btn-line pressable">← Matrículas</a>
        <a href="{{ route('matriculas.edit', $matricula) }}" class="btn btn-solid pressable">Editar</a>
    </x-slot:actions>

    @if ($retirada)
        <div class="alerta mb-4" role="status">
            <strong>Matrícula retirada.</strong> Las mensualidades pendientes que ya no correspondan deben anularse en Cobros (no se borran).
            @if ($rutaCobros)<a href="{{ $rutaCobros }}" class="text-azul ml-1 font-semibold underline">Ir al estado de cuenta</a>@endif
        </div>
    @endif
    @error('reactivar')<div class="alerta mb-4" role="alert">{{ $message }}</div>@enderror

    <div class="mat-ficha">
        <section class="card card-pad" aria-labelledby="t-datos">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 id="t-datos" class="text-ink text-[17px] font-bold">Datos de la matrícula</h2>
                @include('matricula.matriculas._estado', ['estado' => $matricula->estado])
            </div>
            <dl class="mat-dl">
                <div><dt>Alumno</dt><dd>{{ $a->apellidos }}, {{ $a->nombres }}
                    <span class="td-sub"><span class="num">{{ $a->codigo }}</span>@if ($a->documento) · {{ $a->documento }}@endif</span>
                    @if ($rutaAlumno)<a href="{{ $rutaAlumno }}" class="text-azul text-[13px] font-semibold">Ver expediente</a>@endif
                </dd></div>
                <div><dt>Año lectivo</dt><dd>{{ $matricula->periodo->nombre }}</dd></div>
                <div><dt>Sección</dt><dd>{{ $nombreSeccion }}</dd></div>
                <div><dt>Tipo de ingreso</dt><dd>{{ $matricula->tipo->etiqueta() }}@if ($matricula->colegio_procedencia)<span class="td-sub">Viene de {{ $matricula->colegio_procedencia }}</span>@endif</dd></div>
                <div><dt>Fecha de matrícula</dt><dd>{{ $matricula->fecha_matricula->format('d/m/Y') }}</dd></div>
                @if ($matricula->fecha_retiro)
                    <div><dt>Retiro</dt><dd>{{ $matricula->fecha_retiro->format('d/m/Y') }}<span class="td-sub">{{ $matricula->motivo_retiro }}</span></dd></div>
                @endif
                @if ($matricula->observaciones)
                    <div class="sm:col-span-2"><dt>Observaciones</dt><dd class="whitespace-pre-line">{{ $matricula->observaciones }}</dd></div>
                @endif
            </dl>
        </section>

        <div class="grid content-start gap-4">
            @unless ($retirada)
                <section class="card card-pad" aria-labelledby="t-seccion">
                    <h2 id="t-seccion" class="text-ink mb-1 text-[17px] font-bold">Cambiar de sección</h2>
                    <p class="field-hint mb-3">Dentro de {{ $matricula->periodo->nombre }}. Es la misma matrícula: las notas ya registradas se conservan.</p>
                    @if ($secciones->count() > 1)
                        <form method="POST" action="{{ route('matriculas.seccion', $matricula) }}" class="grid gap-3" novalidate>
                            @csrf
                            @method('PATCH')
                            @include('matricula.matriculas._secciones', ['secciones' => $secciones, 'actual' => $matricula->seccion_id, 'name' => 'seccion_id'])
                            <div><button type="submit" class="btn btn-line pressable mat-tactil">Cambiar sección</button></div>
                        </form>
                    @else
                        <p class="td-sub">No hay otra sección en este año.</p>
                    @endif
                </section>
            @endunless

            @if ($retirable)
                <section class="card card-pad" aria-labelledby="t-retiro">
                    <h2 id="t-retiro" class="text-ink mb-1 text-[17px] font-bold">Retirar</h2>
                    <p class="field-hint mb-3">El alumno deja el colegio durante el año. Si regresa, se reactiva esta misma matrícula.</p>
                    <form method="POST" action="{{ route('matriculas.retirar', $matricula) }}" class="grid gap-3" novalidate
                          data-swal-confirm="¿Retirar a {{ $a->nombres }}?" data-swal-texto="Quedará como retirada y liberará su cupo. Las mensualidades pendientes se anulan en Cobros." data-swal-boton="Sí, retirar" data-swal-peligro>
                        @csrf
                        <x-campo.texto name="fecha_retiro" label="Fecha de retiro" type="date" :value="now()->toDateString()" required />
                        <x-campo.texto name="motivo_retiro" label="Motivo" maxlength="150" required placeholder="Ej.: cambio de domicilio" />
                        <div><button type="submit" class="btn btn-danger pressable mat-tactil">Retirar</button></div>
                    </form>
                </section>
            @endif

            @if ($retirada)
                <section class="card card-pad" aria-labelledby="t-reactivar">
                    <h2 id="t-reactivar" class="text-ink mb-1 text-[17px] font-bold">Regresó al colegio</h2>
                    <p class="field-hint mb-3">Se reactiva esta misma matrícula, se vacía la fecha de retiro y la salida queda anotada en observaciones.</p>
                    <form method="POST" action="{{ route('matriculas.reactivar', $matricula) }}"
                          data-swal-confirm="¿Reactivar la matrícula de {{ $a->nombres }}?" data-swal-texto="Volverá a ocupar un cupo en {{ $nombreSeccion }}." data-swal-boton="Sí, reactivar">
                        @csrf
                        <button type="submit" class="btn btn-solid pressable mat-tactil">Reactivar matrícula</button>
                    </form>
                </section>
            @endif
        </div>
    </div>
</x-layouts.app>
