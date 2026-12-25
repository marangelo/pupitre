@php($volverUrl = $volver === 'encargado' ? route('encargados.show', $encargado) : route('alumnos.show', $alumno))
<x-layouts.app title="Editar vínculo" :sub="$encargado->nombres.' '.$encargado->apellidos.' · '.$alumno->nombres.' '.$alumno->apellidos" :section="$volver === 'encargado' ? 'encargados' : 'alumnos'">
    <a href="{{ $volverUrl }}" class="volver pressable">← Volver</a>

    <section class="card card-pad">
        <form method="POST" action="{{ route('vinculos.update', [$alumno, $encargado]) }}" class="form-grid" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="volver" value="{{ $volver }}">
            @include('personas.vinculos._campos', [
                'parentesco' => $encargado->pivot->parentesco,
                'esPrincipal' => $encargado->pivot->es_principal,
                'acceso' => $encargado->pivot->acceso_en_linea,
            ])
            <x-form-acciones guardar="Guardar vínculo" :cancelar="$volverUrl" />
        </form>
    </section>
</x-layouts.app>
