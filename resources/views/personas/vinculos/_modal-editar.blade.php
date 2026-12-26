{{--
    Ventana "Editar vínculo", una sola por página: el botón Editar de cada fila trae en data-* la ruta y los valores
    (initEditarVinculo() en personas.js los pone en el formulario). $volver: 'alumno' o 'encargado'.
--}}
@php($conErrores = $errors->any() && old('_modal') === 'editar-vinculo')
<x-modal id="editar-vinculo" titulo="Editar vínculo" :sub="$conErrores ? old('_titulo') : ''" :abrir="$conErrores">
    <form method="POST" action="{{ $conErrores ? old('_accion') : '#' }}" class="form-grid" novalidate data-editar-vinculo-form>
        @csrf
        @method('PUT')
        <input type="hidden" name="_modal" value="editar-vinculo">
        <input type="hidden" name="_accion" value="{{ $conErrores ? old('_accion') : '' }}" data-ev-accion>
        <input type="hidden" name="_titulo" value="{{ $conErrores ? old('_titulo') : '' }}" data-ev-titulo>
        <input type="hidden" name="volver" value="{{ $volver }}">
        @include('personas.vinculos._campos', [
            'prefijo' => 'ev',
            'parentesco' => $conErrores ? old('parentesco') : null,
            'esPrincipal' => $conErrores && old('es_principal'),
            'acceso' => $conErrores && old('acceso_en_linea'),
        ])
        <div class="flex justify-end gap-2">
            <button type="button" class="btn btn-line pressable" data-modal-cerrar>Cancelar</button>
            <button type="submit" class="btn btn-solid pressable">Guardar vínculo</button>
        </div>
    </form>
</x-modal>