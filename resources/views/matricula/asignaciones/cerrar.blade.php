{{-- Cierre de una asignación o de un guía. $registro: Asignacion|SeccionGuia con docente y seccion.grado. --}}
@php
    $s = $registro->seccion;
    $volver = route('asignaciones.index', ['periodo' => $s->periodo_id, 'seccion' => $s->id]);
@endphp
<x-layouts.app :title="$titulo" :sub="$que.' · '.$s->grado->nombre.' '.$s->nombre.' · '.$registro->docente->nombres.' '.$registro->docente->apellidos" section="asignaciones">
    <x-slot:actions>
        <a href="{{ $volver }}" class="btn btn-line pressable">← Volver</a>
    </x-slot:actions>

    <div class="card card-pad">
        <form method="POST" action="{{ $accion }}" class="form-grid" novalidate
              data-swal-confirm="¿Cerrar esta asignación?" data-swal-texto="Desde el día siguiente quedará sin docente. El historial y las notas se conservan." data-swal-boton="Sí, cerrar" data-swal-peligro>
            @csrf
            <p class="td-sub">Desde {{ $registro->fecha_inicio->format('d/m/Y') }}@if ($registro->fecha_fin) hasta {{ $registro->fecha_fin->format('d/m/Y') }}@endif</p>
            <x-campo.texto name="fecha_fin" label="Último día" type="date" :value="now()->max($registro->fecha_inicio)->toDateString()" required />
            <x-campo.texto name="motivo_fin" label="Motivo" maxlength="100" required placeholder="Ej.: licencia, retiro voluntario" />

            <x-form-acciones guardar="Cerrar" :cancelar="$volver" />
        </form>
    </div>
</x-layouts.app>
