{{-- Campos del vínculo alumno ↔ encargado. $parentesco, $esPrincipal, $acceso --}}
<x-campo.texto name="parentesco" label="Parentesco" :value="$parentesco" maxlength="30" required list="parentescos" autocomplete="off" hint="Ej.: madre, padre, abuela, tutor." />
<datalist id="parentescos">
    @foreach (['madre', 'padre', 'abuela', 'abuelo', 'tía', 'tío', 'hermana', 'hermano', 'tutora', 'tutor'] as $p)
        <option value="{{ $p }}"></option>
    @endforeach
</datalist>
<x-campo.casilla name="es_principal" label="Encargado principal" :checked="$esPrincipal" hint="La persona a quien se llama primero." />
<x-campo.casilla name="acceso_en_linea" label="Puede ver a este alumno en línea" :checked="$acceso" hint="Si tiene cuenta, verá sus notas y datos. Si no se marca, el alumno no le aparece." />
