@php($nuevo = ! $encargado->exists)
@php($volver = $alumno ? route('alumnos.show', $alumno) : ($nuevo ? route('encargados.index') : route('encargados.show', $encargado)))
<x-layouts.app :title="$nuevo ? 'Nuevo encargado' : 'Editar encargado'"
               :sub="$alumno ? 'Quedará vinculado a '.$alumno->nombres.' '.$alumno->apellidos : ($nuevo ? 'Padre, madre o tutor' : $encargado->nombres.' '.$encargado->apellidos)"
               section="encargados">
    <a href="{{ $volver }}" class="volver pressable">← Volver</a>

    <section class="card card-pad">
        <form method="POST" action="{{ $nuevo ? route('encargados.store') : route('encargados.update', $encargado) }}" class="form-grid form-ancho" novalidate>
            @csrf
            @unless ($nuevo) @method('PUT') @endunless
            @if ($alumno)<input type="hidden" name="alumno_id" value="{{ $alumno->id }}">@endif

            <div class="form-grid-2">
                <x-campo.texto name="nombres" label="Nombres" :value="$encargado->nombres" maxlength="100" required autocomplete="off" autofocus />
                <x-campo.texto name="apellidos" label="Apellidos" :value="$encargado->apellidos" maxlength="100" required autocomplete="off" />
            </div>
            <div class="form-grid-2">
                <x-campo.texto name="telefono" type="tel" label="Teléfono" :value="$encargado->telefono" maxlength="20" required inputmode="tel" autocomplete="off" />
                <x-campo.texto name="documento" label="Documento" :value="$encargado->documento" maxlength="30" autocomplete="off" hint="Cédula de identidad." />
            </div>
            <x-campo.texto name="correo" type="email" label="Correo" :value="$encargado->correo" maxlength="150" autocomplete="off" inputmode="email"
                           hint="Necesario para darle acceso en línea: con él iniciará sesión." />

            @if ($alumno)
                <h3 class="form-seccion">Vínculo con {{ $alumno->nombres }}</h3>
                @include('personas.vinculos._campos', ['parentesco' => null, 'esPrincipal' => false, 'acceso' => true])
            @endif

            <x-form-acciones :guardar="$nuevo ? ($alumno ? 'Registrar y vincular' : 'Registrar encargado') : 'Guardar cambios'" :cancelar="$volver" />
        </form>
    </section>
</x-layouts.app>
