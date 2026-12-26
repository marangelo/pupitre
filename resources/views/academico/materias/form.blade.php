@php($nueva = ! $materia->exists)
<x-layouts.app :title="$nueva ? 'Nueva materia' : $materia->nombre" :sub="$nueva ? 'Una clase del boletín, con la escala de su nota cualitativa' : 'Código '.$materia->codigo" section="materias">
    <a href="{{ route('materias.index') }}" class="aca-volver pressable">← Materias y escalas</a>

    @if (! $escalas)
        <div class="card empty">
            <strong>Primero crea las escalas</strong>
            Cada materia necesita la escala con la que se obtiene su nota cualitativa.
            <div class="mt-3"><a href="{{ route('materias.index') }}" class="btn btn-solid btn-sm pressable">Ir a las escalas</a></div>
        </div>
    @else
        <div class="card card-pad">
            <form method="POST" action="{{ $nueva ? route('materias.store') : route('materias.update', $materia) }}" class="form-grid" novalidate>
                @csrf
                @unless ($nueva) @method('PUT') @endunless

                <x-campo.texto name="nombre" label="Nombre" :value="$materia->nombre" maxlength="100" required :autofocus="$nueva" hint="Como aparece en el boletín. Ej.: Lengua y Literatura" />

                <x-campo.texto name="codigo" label="Código" :value="$materia->codigo" maxlength="20" required autocapitalize="characters" hint="Corto y único. Ej.: LEN" />

                <x-campo.seleccion name="escala_id" label="Escala" :opciones="$escalas" :value="$materia->escala_id" vacio="Elige una escala" required
                    hint="Desempeño Personal y Ciudadano usa su propia escala (AF en lugar de AE)." />

                <details class="mas-opciones" @if ($errors->has('orden_boletin')) open @endif>
                    <summary>Más opciones</summary>
                    <x-campo.texto name="orden_boletin" label="Posición en el boletín" type="number" :value="$materia->orden_boletin" min="1" max="999" inputmode="numeric"
                        hint="Orden en que sale en el boletín. Si la dejas vacía, una materia nueva va al final." />
                </details>

                @if (! $nueva && $materia->grados->isNotEmpty())
                    <p class="field-hint">En el plan de: {{ $materia->grados->pluck('nombre')->join(', ', ' y ') }}.</p>
                @endif

                <x-form-acciones :guardar="$nueva ? 'Crear materia' : 'Guardar cambios'" :cancelar="route('materias.index')" />
            </form>
        </div>
    @endif
</x-layouts.app>
