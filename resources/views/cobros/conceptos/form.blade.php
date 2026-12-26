@php($nuevo = ! $concepto->exists)
<x-layouts.app :title="$nuevo ? 'Nuevo concepto' : 'Editar concepto'" :sub="$nuevo ? 'Algo que el colegio puede cobrar' : $concepto->nombre" section="tarifas">
    <a href="{{ route('tarifas.index') }}" class="cobros-volver no-print">← Volver a conceptos y tarifas</a>
    <div class="card card-pad">
        <form method="POST" action="{{ $nuevo ? route('conceptos.store') : route('conceptos.update', $concepto) }}" class="form-grid" novalidate>
            @csrf
            @unless ($nuevo) @method('PUT') @endunless

            <x-campo.texto name="nombre" label="Nombre" :value="$concepto->nombre" maxlength="100" required autofocus hint="Ej.: Matrícula, Papelería, Mensualidad, Transporte de paseo." />
            <x-campo.seleccion name="tipo" label="Tipo" :opciones="$tipos" :value="$concepto->tipo" vacio="Elige el tipo" required
                               hint="Matrícula y papelería se cobran una vez al año; mensualidad, una por mes; actividad, solo a quien participa." />
            @if (! $nuevo && ($enUso ?? false))
                <p class="field-hint">Este concepto ya se usa: si tiene cargos, su tipo no se puede cambiar.</p>
            @endif
            <x-campo.casilla name="activo" label="Activo" :checked="$concepto->activo ?? true" hint="Un concepto inactivo no genera cargos nuevos." />

            <x-form-acciones :guardar="$nuevo ? 'Crear concepto' : 'Guardar cambios'" :cancelar="route('tarifas.index')" />
        </form>
    </div>
</x-layouts.app>
