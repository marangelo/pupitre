@php($nombreSeccion = $seccion->grado->nombre.' '.$seccion->nombre)
<x-layouts.app title="Asignar docente guía" :sub="$nombreSeccion.' · '.$seccion->periodo->nombre" section="asignaciones">
    <x-slot:actions>
        <a href="{{ route('asignaciones.index', ['periodo' => $seccion->periodo_id, 'seccion' => $seccion->id]) }}" class="btn btn-line pressable">← Volver</a>
    </x-slot:actions>

    <div class="card card-pad">
        <form method="POST" action="{{ route('asignaciones.guia.store') }}" class="form-grid" novalidate>
            @csrf
            <input type="hidden" name="seccion_id" value="{{ $seccion->id }}">
            @if ($docentes)
                <x-campo.seleccion name="docente_id" label="Docente guía" :opciones="$docentes" vacio="Elige un docente" required
                                   hint="Un solo guía a la vez. Ser guía no da permiso para poner notas de otras materias." />
            @else
                <div class="alerta">No hay docentes activos. Regístralos primero en Docentes.</div>
            @endif
            <x-campo.texto name="fecha_inicio" label="Primer día" type="date" :value="$fechaInicio" required />

            <x-form-acciones guardar="Asignar guía" :cancelar="route('asignaciones.index', ['periodo' => $seccion->periodo_id, 'seccion' => $seccion->id])" />
        </form>
    </div>
</x-layouts.app>
