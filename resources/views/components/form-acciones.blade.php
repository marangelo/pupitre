@props(['guardar' => 'Guardar', 'cancelar' => null])
{{-- Botones al pie de un formulario. $cancelar: URL a la que vuelve "Cancelar". --}}
<div class="form-actions">
    <button type="submit" class="btn btn-solid">{{ $guardar }}</button>
    @if ($cancelar)<a href="{{ $cancelar }}" class="btn btn-line">Cancelar</a>@endif
    {{ $slot }}
</div>
