{{--
    Regla que el colegio aún no confirmó (docs/pendientes.md). Se muestra para que nadie la tome por definitiva.
    <x-supuesto>Las mensualidades se generan al matricular.</x-supuesto>
--}}
<div {{ $attributes->merge(['class' => 'alerta']) }} role="note">
    <strong>Por confirmar:</strong> {{ $slot }}
</div>
