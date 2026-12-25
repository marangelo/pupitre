<x-layouts.app title="Editar precio" :sub="$actividad->nombre.' · '.$actividad->periodo->nombre" section="actividades">
    <a href="{{ route('actividades.show', $actividad) }}" class="cobros-volver no-print">← Volver a la actividad</a>
    <div class="card card-pad">
        <form method="POST" action="{{ route('actividades.costos.update', [$actividad, $costo]) }}" class="grid gap-4" novalidate>
            @csrf
            @method('PUT')
            @include('cobros.actividades._costo-campos')
            <p class="cobros-nota" role="note">Cambiar el precio no cambia los cargos ya generados.</p>
            <x-form-acciones guardar="Guardar precio" :cancelar="route('actividades.show', $actividad)" />
        </form>
    </div>
</x-layouts.app>
