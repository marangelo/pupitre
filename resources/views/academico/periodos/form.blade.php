@php($nuevo = ! $periodo->exists)
<x-layouts.app :title="$nuevo ? 'Nuevo año lectivo' : 'Editar año '.$periodo->nombre" :sub="$nuevo ? 'Después crearás sus semestres, cortes y componentes de nota' : 'Nombre, fechas y nota para aprobar'" section="periodos">
    <a href="{{ $nuevo ? route('periodos.index') : route('periodos.show', $periodo) }}" class="aca-volver pressable">← Volver</a>

    <div class="card card-pad">
        <form method="POST" action="{{ $nuevo ? route('periodos.store') : route('periodos.update', $periodo) }}" class="form-grid" novalidate>
            @csrf
            @unless ($nuevo) @method('PUT') @endunless

            <x-campo.texto name="nombre" label="Año" :value="$periodo->nombre" maxlength="50" required autofocus inputmode="numeric"
                hint="Como aparecerá en boletines y listados. Ej.: 2027" />

            <div class="form-grid-2">
                <x-campo.texto name="fecha_inicio" label="Inicio del año" type="date" :value="$periodo->fecha_inicio" required />
                <x-campo.texto name="fecha_fin" label="Fin del año" type="date" :value="$periodo->fecha_fin" required />
            </div>

            <x-campo.texto name="nota_minima" label="Nota mínima para aprobar" type="number" :value="$periodo->nota_minima !== null ? rtrim(rtrim((string) $periodo->nota_minima, '0'), '.') : null"
                min="0" max="100" step="0.01" inputmode="decimal" required hint="El colegio aprueba con 60." />

            <x-form-acciones :guardar="$nuevo ? 'Crear año' : 'Guardar cambios'" :cancelar="$nuevo ? route('periodos.index') : route('periodos.show', $periodo)" />
        </form>
    </div>
</x-layouts.app>
