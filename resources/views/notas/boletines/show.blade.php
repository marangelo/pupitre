<x-layouts.app title="Boletín" :sub="$boletin->alumno.' · '.$boletin->seccion.' · Año '.$boletin->periodo" section="boletines">
    <x-slot:actions>
        <a href="{{ route('boletines.index', ['periodo' => $matricula->periodo_id, 'seccion' => $matricula->seccion_id]) }}" class="btn btn-line pressable">← Boletines</a>
        <button type="button" class="btn btn-solid pressable" data-imprimir>Imprimir</button>
    </x-slot:actions>

    @unless ($boletin->tieneNotas())
        <div class="alerta mb-3 no-print" role="note">Aún no hay notas registradas para este alumno en {{ $boletin->periodo }}.</div>
    @endunless

    <div class="boletines">
        @include('notas.boletines._boletin', ['boletin' => $boletin])
    </div>
</x-layouts.app>
