@php($nuevo = ! $docente->exists)
@php($volver = $nuevo ? route('docentes.index') : route('docentes.show', $docente))
<x-layouts.app :title="$nuevo ? 'Nuevo docente' : 'Editar docente'" :sub="$nuevo ? 'Luego se le asignan secciones y materias en Docentes por sección' : $docente->nombres.' '.$docente->apellidos" section="docentes">
    <a href="{{ $volver }}" class="volver pressable">← Volver</a>

    <section class="card card-pad">
        <form method="POST" action="{{ $nuevo ? route('docentes.store') : route('docentes.update', $docente) }}" enctype="multipart/form-data" class="persona-form" novalidate>
            @csrf
            @unless ($nuevo) @method('PUT') @endunless

            <x-foto-sel :nombre="($docente->nombres ?? '').' '.($docente->apellidos ?? '')" :foto="$docente->foto_ruta ? route('docentes.foto', $docente) : null" />

            <div class="persona-campos">
                <div class="form-grid-2">
                    <x-campo.texto name="nombres" label="Nombres" :value="$docente->nombres" maxlength="100" required autocomplete="off" :autofocus="$nuevo && ! $errors->any()" />
                    <x-campo.texto name="apellidos" label="Apellidos" :value="$docente->apellidos" maxlength="100" required autocomplete="off" />
                </div>
                <div class="persona-fila-4">
                    <div class="form-grid-2">
                        <x-campo.texto name="documento" label="Cédula" :value="$docente->documento" maxlength="30" required autocomplete="off" />
                        <x-campo.texto name="especialidad" label="Especialidad" :value="$docente->especialidad" maxlength="100" autocomplete="off" hint="Opcional. Título o especialidad." />
                    </div>
                    <div class="form-grid-2">
                        <x-campo.fecha name="fecha_nacimiento" label="Fecha de nacimiento" :value="$docente->fecha_nacimiento" hint="Opcional." />
                        <x-campo.seleccion name="sexo" label="Sexo" :opciones="$sexos" :value="$docente->sexo" vacio="Sin indicar" />
                    </div>
                </div>

                <div class="persona-seccion">
                    <h3>Contacto</h3>
                    <div class="persona-fila-3">
                        <x-campo.texto name="telefono" type="tel" label="Teléfono" :value="$docente->telefono" maxlength="20" inputmode="tel" autocomplete="off" />
                        <x-campo.texto name="correo" type="email" label="Correo" :value="$docente->correo" maxlength="150" inputmode="email" autocomplete="off" hint="Con él iniciará sesión si se le crea una cuenta." />
                        <x-campo.texto name="direccion" label="Dirección" :value="$docente->direccion" maxlength="255" autocomplete="off" />
                    </div>
                </div>

                <div class="persona-seccion">
                    <h3>Emergencia y colegio</h3>
                    <div class="persona-fila-3">
                        <x-campo.texto name="contacto_emergencia" label="Contacto de emergencia" :value="$docente->contacto_emergencia" maxlength="150" autocomplete="off" hint="A quién llamar." />
                        <x-campo.texto name="telefono_emergencia" type="tel" label="Teléfono de emergencia" :value="$docente->telefono_emergencia" maxlength="20" inputmode="tel" autocomplete="off" />
                        <x-campo.fecha name="fecha_ingreso" label="Fecha de ingreso" :value="$docente->fecha_ingreso" hint="Cuándo empezó en el colegio." />
                    </div>
                    @if ($docente->fecha_salida)
                        <p class="field-hint mt-2">Salida registrada el {{ $docente->fecha_salida->format('d/m/Y') }}. Para cambiarla, reincorpóralo desde su ficha.</p>
                    @endif
                </div>

                <x-form-acciones :guardar="$nuevo ? 'Registrar docente' : 'Guardar cambios'" :cancelar="$volver" />
            </div>
        </form>
    </section>
</x-layouts.app>