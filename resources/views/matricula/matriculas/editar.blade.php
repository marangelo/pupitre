@use('App\Enums\EstadoMatricula')
@php
    $a = $matricula->alumno;
    $retirada = $matricula->estado === EstadoMatricula::Retirada;
@endphp
<x-layouts.app title="Editar matrícula" :sub="$a->nombres.' '.$a->apellidos.' · '.$matricula->periodo->nombre.' · '.$matricula->seccion->grado->nombre.' '.$matricula->seccion->nombre" section="matriculas">
    <x-slot:actions>
        <a href="{{ route('matriculas.show', $matricula) }}" class="btn btn-line pressable">← Volver</a>
    </x-slot:actions>

    <div class="card card-pad">
        <form method="POST" action="{{ route('matriculas.update', $matricula) }}" class="form-grid" novalidate data-mat-form>
            @csrf
            @method('PUT')

            <div class="form-grid-2">
                <x-campo.texto name="fecha_matricula" label="Fecha de matrícula" type="date" :value="$matricula->fecha_matricula" required />
                @if ($retirada)
                    <div class="field">
                        <span class="field-label">Estado</span>
                        <span>@include('matricula.matriculas._estado', ['estado' => $matricula->estado])</span>
                        <span class="field-hint">Para cambiarlo usa «Reactivar» en la matrícula.</span>
                    </div>
                @else
                    <x-campo.seleccion name="estado" label="Estado" :value="$matricula->estado" required
                                       :opciones="['pendiente' => 'Pendiente', 'activa' => 'Activa', 'finalizada' => 'Finalizada']"
                                       hint="El retiro se registra desde la matrícula, con fecha y motivo." />
                @endif
            </div>

            <x-campo.seleccion name="tipo" label="Tipo de ingreso" :value="$matricula->tipo" required data-mat-tipo
                               :opciones="collect(\App\Enums\TipoIngreso::cases())->mapWithKeys(fn ($t) => [$t->value => $t->etiqueta()])->all()" />

            <div data-mat-procedencia>
                <x-campo.texto name="colegio_procedencia" label="Colegio de procedencia" :value="$matricula->colegio_procedencia" maxlength="150" hint="Obligatorio en un traslado." />
            </div>

            <x-campo.area name="observaciones" label="Observaciones" :value="$matricula->observaciones" maxlength="2000" />

            <p class="field-hint">La sección se cambia desde la matrícula, respetando el cupo.</p>

            <x-form-acciones guardar="Guardar cambios" :cancelar="route('matriculas.show', $matricula)" />
        </form>
    </div>
</x-layouts.app>
