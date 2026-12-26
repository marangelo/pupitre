{{-- Avisos de la generación de cargos (p. ej. falta una tarifa). --}}
@if ($avisos = session('avisos_generacion'))
    <div class="alerta mb-4" role="status">
        <strong>Revisa:</strong>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($avisos as $a)
                <li>{{ $a }}</li>
            @endforeach
        </ul>
    </div>
@endif
