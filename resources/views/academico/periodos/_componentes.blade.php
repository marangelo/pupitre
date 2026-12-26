{{--
    Filas de componentes de nota (componentes[i][id|nombre|porcentaje]). Lo usan el asistente y el formulario de componentes.
    academico.js agrega/quita filas y muestra la suma en vivo; sin JS, las filas vacías se ignoran.
    $filas: list<array{id?:int, nombre:string, porcentaje:mixed, usado?:bool}>
--}}
@php($filas = array_values($filas))
<div class="grid gap-3" data-aca-componentes>
    <x-supuesto>El 70/30 se toma igual para todas las clases, incluida Desempeño Personal y Ciudadano.</x-supuesto>

    @foreach ($errors->get('componentes') as $m)
        <div class="alerta aca-alerta-error" role="alert">{{ $m }}</div>
    @endforeach

    <div class="aca-comp-lista" data-aca-filas>
        @foreach ($filas as $i => $f)
            @include('academico.periodos._componente-fila', ['i' => $i, 'f' => $f])
        @endforeach
    </div>

    <template data-aca-plantilla>
        @include('academico.periodos._componente-fila', ['i' => '__i__', 'f' => ['nombre' => '', 'porcentaje' => '']])
    </template>

    <div class="aca-comp-pie">
        <button type="button" class="btn btn-line btn-sm pressable" data-aca-agregar hidden>+ Agregar componente</button>
        <p class="aca-suma" data-aca-suma aria-live="polite"></p>
    </div>
</div>
