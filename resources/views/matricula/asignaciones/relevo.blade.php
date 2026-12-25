{{-- Relevo de una asignación o de un guía. $registro: Asignacion|SeccionGuia con docente y seccion.grado. --}}
@php
    $s = $registro->seccion;
    $volver = route('asignaciones.index', ['periodo' => $s->periodo_id, 'seccion' => $s->id]);
@endphp
<x-layouts.app :title="$titulo" :sub="$que.' · '.$s->grado->nombre.' '.$s->nombre" section="asignaciones">
    <x-slot:actions>
        <a href="{{ $volver }}" class="btn btn-line pressable">← Volver</a>
    </x-slot:actions>

    <div class="card card-pad mb-4">
        <p class="field-label">Docente actual</p>
        <p class="text-ink text-[16px] font-semibold">{{ $registro->docente->nombres }} {{ $registro->docente->apellidos }}</p>
        <p class="td-sub">Desde {{ $registro->fecha_inicio->format('d/m/Y') }}@if ($registro->fecha_fin) hasta {{ $registro->fecha_fin->format('d/m/Y') }}@endif</p>
    </div>

    <div class="card card-pad">
        <form method="POST" action="{{ $accion }}" class="form-grid" novalidate>
            @csrf
            @if ($docentes)
                <x-campo.seleccion name="docente_id" label="Docente que entra" :opciones="$docentes" vacio="Elige un docente" required />
            @else
                <div class="alerta">No hay otro docente activo.</div>
            @endif
            <x-campo.texto name="fecha" label="Primer día del docente que entra" type="date" :value="$fecha" required
                           hint="El docente actual termina el día anterior. No se sobrescribe: el historial conserva a los dos y sus notas." />
            <x-campo.texto name="motivo" label="Motivo de la salida" maxlength="100" required placeholder="Ej.: licencia, retiro voluntario, cambio de sección" />

            <x-form-acciones guardar="Registrar relevo" :cancelar="$volver" />
        </form>
    </div>
</x-layouts.app>
