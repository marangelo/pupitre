@php($nuevo = ! $grado->exists)
<x-layouts.app :title="$nuevo ? 'Nuevo grado' : $grado->nombre" :sub="$nuevo ? 'Después marcarás las materias de su plan de estudio' : 'Datos del grado y su plan de estudio'" section="grados">
    <a href="{{ route('grados.index') }}" class="aca-volver pressable">← Grados y plan</a>

    <section class="card card-pad" aria-labelledby="t-datos">
        <h2 id="t-datos" class="aca-h2">Datos del grado</h2>
        <form method="POST" action="{{ $nuevo ? route('grados.store') : route('grados.update', $grado) }}" class="form-grid mt-4" novalidate>
            @csrf
            @unless ($nuevo) @method('PUT') @endunless

            <x-campo.texto name="nombre" label="Nombre" :value="$grado->nombre" maxlength="50" required :autofocus="$nuevo" hint="Ej.: Primero, Séptimo" />

            <details class="mas-opciones" @if ($errors->has('orden')) open @endif>
                <summary>Más opciones</summary>
                <x-campo.texto name="orden" label="Posición en la lista" type="number" :value="$grado->orden" min="1" inputmode="numeric"
                    hint="Sirve para promover al grado siguiente. Si la dejas vacía, un grado nuevo va al final." />
            </details>

            <x-form-acciones :guardar="$nuevo ? 'Crear grado' : 'Guardar datos'" :cancelar="route('grados.index')" />
        </form>
    </section>

    @unless ($nuevo)
        <section class="card card-pad mt-4" id="plan" aria-labelledby="t-plan">
            <div class="aca-card-head">
                <div>
                    <h2 id="t-plan" class="aca-h2">Plan de estudio</h2>
                    <p class="aca-p">Marca las materias que lleva {{ $grado->nombre }}. Solo estas se podrán asignar a docentes en sus secciones.</p>
                </div>
                @if ($materias->isNotEmpty())
                    <p class="aca-contador" data-aca-plan-contador aria-live="polite"><span class="num">{{ count(old('materias', $enPlan)) }}</span> de <span class="num">{{ $materias->count() }}</span></p>
                @endif
            </div>

            <x-supuesto class="mt-3">Las materias son las mismas en los dos semestres.</x-supuesto>

            @if ($materias->isEmpty())
                <div class="empty">
                    <strong>Aún no hay materias</strong>
                    Crea las materias en "Materias y escalas" y vuelve para armar el plan.
                    <div class="mt-3"><a href="{{ route('materias.create') }}" class="btn btn-solid btn-sm pressable">Crear materia</a></div>
                </div>
            @else
                <form method="POST" action="{{ route('grados.plan', $grado) }}" class="mt-4 grid gap-4" data-aca-plan>
                    @csrf
                    @method('PUT')
                    @foreach ($errors->get('materias') as $m)
                        <div class="alerta aca-alerta-error" role="alert">{{ $m }}</div>
                    @endforeach

                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn btn-line btn-sm pressable" data-aca-marcar="1" hidden>Marcar todas</button>
                        <button type="button" class="btn btn-line btn-sm pressable" data-aca-marcar="0" hidden>Quitar todas</button>
                    </div>

                    @php($marcadas = array_map('intval', old('materias', $enPlan)))
                    <fieldset>
                        <legend class="sr-only">Materias del plan</legend>
                        <div class="aca-plan">
                            @foreach ($materias as $m)
                                <label class="check">
                                    <input type="checkbox" name="materias[]" value="{{ $m->id }}" @checked(in_array($m->id, $marcadas, true))>
                                    <span class="min-w-0">
                                        <strong class="text-ink block text-[14px]">{{ $m->nombre }}</strong>
                                        <span class="field-hint">{{ $m->codigo }} · {{ $m->escala?->nombre }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <x-form-acciones guardar="Guardar plan" />
                </form>
            @endif
        </section>
    @endunless
</x-layouts.app>
