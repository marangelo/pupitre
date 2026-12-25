@php($nuevo = ! $actividad->exists)
<x-layouts.app :title="$nuevo ? 'Nueva actividad' : 'Editar actividad'" :sub="$nuevo ? 'Después agregas sus precios' : $actividad->nombre" section="actividades">
    <a href="{{ $nuevo ? route('actividades.index', ['periodo' => $actividad->periodo_id]) : route('actividades.show', $actividad) }}" class="cobros-volver no-print">← Volver</a>
    <div class="card card-pad">
        <form method="POST" action="{{ $nuevo ? route('actividades.store') : route('actividades.update', $actividad) }}" class="form-grid" novalidate>
            @csrf
            @unless ($nuevo) @method('PUT') @endunless

            <x-campo.seleccion name="periodo_id" label="Año lectivo" :opciones="$periodos->pluck('nombre', 'id')->all()" :value="$actividad->periodo_id" vacio="Elige el año" required />
            <x-campo.texto name="nombre" label="Nombre" :value="$actividad->nombre" maxlength="100" required hint="Ej.: Paseo al museo, Marchas patrias." />
            <x-campo.area name="descripcion" label="Descripción" :value="$actividad->descripcion" />
            <x-campo.texto name="fecha" label="Fecha" type="date" :value="$actividad->fecha" hint="Si tiene fecha, sus cargos vencen ese día." />
            <x-campo.casilla name="obligatoria" label="Obligatoria" :checked="$actividad->obligatoria" hint="Solo informativo: los cargos se generan igual a los participantes elegidos." />

            <x-form-acciones :guardar="$nuevo ? 'Crear actividad' : 'Guardar cambios'" :cancelar="$nuevo ? route('actividades.index') : route('actividades.show', $actividad)" />
        </form>
    </div>
</x-layouts.app>
