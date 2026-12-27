{{-- Editar los datos de una actividad (desde su detalle). Las nuevas se crean en Cobros del año. --}}
<x-layouts.app title="Editar actividad" :sub="$actividad->nombre" section="catalogo">
    <a href="{{ route('actividades.show', $actividad) }}" class="cobros-volver no-print">← Volver</a>
    <div class="card card-pad">
        <form method="POST" action="{{ route('actividades.update', $actividad) }}" class="form-grid" novalidate>
            @csrf
            @method('PUT')

            <x-campo.seleccion name="periodo_id" label="Año lectivo" :opciones="$periodos->pluck('nombre', 'id')->all()" :value="$actividad->periodo_id" vacio="Elige el año" required />
            <x-campo.texto name="nombre" label="Nombre" :value="$actividad->nombre" maxlength="100" required hint="Ej.: Paseo al museo, Marchas patrias." />
            <x-campo.area name="descripcion" label="Descripción" :value="$actividad->descripcion" />
            <x-campo.fecha name="fecha" label="Fecha" :value="$actividad->fecha" hint="Si tiene fecha, sus cargos vencen ese día." />
            <x-campo.casilla name="obligatoria" label="Obligatoria" :checked="$actividad->obligatoria" hint="Solo informativo: los cargos se generan igual a los participantes elegidos." />

            <x-form-acciones guardar="Guardar cambios" :cancelar="route('actividades.show', $actividad)" />
        </form>
    </div>
</x-layouts.app>
