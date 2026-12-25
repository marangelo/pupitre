@php($nueva = ! $seccion->exists)
<x-layouts.app :title="$nueva ? 'Nueva sección' : 'Editar sección'" :sub="$nueva ? 'Un grupo de un grado en un año lectivo' : ($matriculados ? $matriculados.' alumnos matriculados' : 'Sin alumnos matriculados')" section="secciones">
    <a href="{{ route('secciones.index', ['periodo' => $seccion->periodo_id]) }}" class="aca-volver pressable">← Secciones</a>

    @if (! $grados)
        <div class="card empty">
            <strong>Primero crea los grados</strong>
            Cada sección pertenece a un grado.
            <div class="mt-3"><a href="{{ route('grados.create') }}" class="btn btn-solid btn-sm pressable">Crear grado</a></div>
        </div>
    @else
        <div class="card card-pad">
            <form method="POST" action="{{ $nueva ? route('secciones.store') : route('secciones.update', $seccion) }}" class="form-grid" novalidate>
                @csrf
                @unless ($nueva) @method('PUT') @endunless

                <div class="form-grid-2">
                    <x-campo.seleccion name="periodo_id" label="Año lectivo" :opciones="$periodos" :value="$seccion->periodo_id" required
                        :hint="$matriculados ? 'Con matrículas no se puede cambiar.' : null" />
                    <x-campo.seleccion name="grado_id" label="Grado" :opciones="$grados" :value="$seccion->grado_id" vacio="Elige un grado" required />
                </div>

                <div class="form-grid-2">
                    <x-campo.texto name="nombre" label="Sección" :value="$seccion->nombre" maxlength="10" required autocapitalize="characters" hint="Ej.: A, B" />
                    <x-campo.texto name="cupo_maximo" label="Cupo máximo" type="number" :value="$seccion->cupo_maximo" min="1" max="200" inputmode="numeric" required
                        :hint="$matriculados ? 'No puede ser menor que los '.$matriculados.' matriculados.' : 'No se podrá matricular por encima de este número.'" />
                </div>

                <x-supuesto>Hoy no cabe más de una jornada: no se puede tener un “Sexto A” en la mañana y otro en la tarde.</x-supuesto>

                <x-form-acciones :guardar="$nueva ? 'Crear sección' : 'Guardar cambios'" :cancelar="route('secciones.index', ['periodo' => $seccion->periodo_id])" />
            </form>
        </div>
    @endif
</x-layouts.app>
