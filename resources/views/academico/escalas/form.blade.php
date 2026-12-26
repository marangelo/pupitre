@php
    $nueva = ! $escala->exists;
    $filas = array_values(old('niveles', $niveles ?: [['codigo' => '', 'nombre' => '', 'minimo' => '', 'maximo' => '']]));
@endphp
<x-layouts.app :title="$nueva ? 'Nueva escala' : 'Escala '.$escala->nombre" sub="Niveles de 0 a 100, sin cruces ni huecos. Se aplican a la nota ya redondeada" section="materias">
    <a href="{{ route('materias.index') }}" class="aca-volver pressable">← Materias y escalas</a>

    <div class="card card-pad">
        <form method="POST" action="{{ $nueva ? route('escalas.store') : route('escalas.update', $escala) }}" class="grid gap-4" novalidate data-aca-escala>
            @csrf
            @unless ($nueva) @method('PUT') @endunless

            <div class="form-grid">
                <x-campo.texto name="nombre" label="Nombre de la escala" :value="$escala->nombre" maxlength="80" required :autofocus="$nueva" hint="Ej.: Escala de Calificaciones" />
            </div>

            <h2 class="form-seccion">Niveles</h2>
            @foreach ($errors->get('niveles') as $m)
                <div class="alerta aca-alerta-error" role="alert">{{ $m }}</div>
            @endforeach

            <div class="aca-niv-lista" data-aca-filas>
                @foreach ($filas as $i => $n)
                    @include('academico.escalas._nivel', ['i' => $i, 'n' => $n])
                @endforeach
            </div>
            <template data-aca-plantilla>
                @include('academico.escalas._nivel', ['i' => '__i__', 'n' => ['codigo' => '', 'nombre' => '', 'minimo' => '', 'maximo' => '']])
            </template>

            <div class="aca-comp-pie">
                <button type="button" class="btn btn-line btn-sm pressable" data-aca-agregar hidden>+ Agregar nivel</button>
                <p class="aca-suma" data-aca-cobertura aria-live="polite"></p>
            </div>

            <x-form-acciones :guardar="$nueva ? 'Crear escala' : 'Guardar escala'" :cancelar="route('materias.index')" />
        </form>
    </div>
</x-layouts.app>
