@php($nombreSeccion = $seccion->grado->nombre.' '.$seccion->nombre)
<x-layouts.app title="Asignar docente" :sub="$materia->nombre.' · '.$nombreSeccion.' · '.$seccion->periodo->nombre" section="asignaciones">
    <x-slot:actions>
        <a href="{{ route('asignaciones.index', ['periodo' => $seccion->periodo_id, 'seccion' => $seccion->id]) }}" class="btn btn-line pressable">← Volver</a>
    </x-slot:actions>

    <div class="card card-pad">
        <form method="POST" action="{{ route('asignaciones.store') }}" class="form-grid" novalidate>
            @csrf
            <input type="hidden" name="seccion_id" value="{{ $seccion->id }}">
            <input type="hidden" name="materia_id" value="{{ $materia->id }}">
            @error('materia_id')<div class="alerta" role="alert">{{ $message }}</div>@enderror
            @error('seccion_id')<div class="alerta" role="alert">{{ $message }}</div>@enderror

            @if ($docentes)
                <x-campo.seleccion name="docente_id" label="Docente" :opciones="$docentes" vacio="Elige un docente" required />
            @else
                <div class="alerta">No hay docentes activos. Regístralos primero en Docentes.</div>
            @endif
            <div class="form-grid-2">
                <x-campo.texto name="fecha_inicio" label="Primer día" type="date" :value="$fechaInicio" required />
                <x-campo.texto name="fecha_fin" label="Último día (opcional)" type="date" hint="Vacío: sigue hasta que haya un relevo." />
            </div>

            <x-form-acciones guardar="Asignar" :cancelar="route('asignaciones.index', ['periodo' => $seccion->periodo_id, 'seccion' => $seccion->id])" />
        </form>
    </div>
</x-layouts.app>
