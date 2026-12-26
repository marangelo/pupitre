{{-- Campos del vínculo alumno ↔ encargado. $parentesco, $esPrincipal, $acceso; $prefijo para ids únicos si hay dos formularios en la página. --}}
@php($prefijo = $prefijo ?? 'v')
<x-campo.texto name="parentesco" :id="$prefijo.'-parentesco'" label="Parentesco" :value="$parentesco" maxlength="30" required :list="$prefijo.'-parentescos'" autocomplete="off" hint="Ej.: madre, padre, abuela, tutor." />
<datalist id="{{ $prefijo }}-parentescos">
    @foreach (['madre', 'padre', 'abuela', 'abuelo', 'tía', 'tío', 'hermana', 'hermano', 'tutora', 'tutor'] as $p)
        <option value="{{ $p }}"></option>
    @endforeach
</datalist>
<x-campo.casilla name="es_principal" label="Encargado principal" :checked="$esPrincipal" hint="La persona a quien se llama primero." />
<x-campo.casilla name="acceso_en_linea" label="Puede ver a este alumno en línea" :checked="$acceso" hint="Si tiene cuenta, verá sus notas y datos. Si no se marca, el alumno no le aparece." />