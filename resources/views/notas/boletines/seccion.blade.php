@php($etiqueta = $seccion->grado->nombre.' '.$seccion->nombre)
<x-layouts.app :title="'Boletines de '.$etiqueta" :sub="'Año '.$seccion->periodo->nombre.' · '.count($boletines).' '.(count($boletines) === 1 ? 'alumno' : 'alumnos').' · un boletín por página al imprimir'" section="boletines">
    <x-slot:actions>
        <a href="{{ route('boletines.index', ['periodo' => $seccion->periodo_id, 'seccion' => $seccion->id]) }}" class="btn btn-line pressable">← Boletines</a>
        @if ($boletines)
            <button type="button" class="btn btn-solid pressable" data-imprimir>Imprimir todos</button>
        @endif
    </x-slot:actions>

    @if (! $boletines)
        <div class="card empty">
            <strong>No hay alumnos activos ni finalizados en {{ $etiqueta }}</strong>
            Los boletines salen de las matrículas activas o finalizadas de la sección.
        </div>
    @else
        <div class="boletines">
            @foreach ($boletines as $boletin)
                @include('notas.boletines._boletin', ['boletin' => $boletin])
            @endforeach
        </div>
    @endif
</x-layouts.app>
