@php
    $quien = $encargado ? $encargado->nombres.' '.$encargado->apellidos : $alumno->nombres.' '.$alumno->apellidos;
    $totalSaldo = $cargos->sum(fn ($c) => (float) $c->saldo);
    $alumnosFamilia = $cargos->pluck('alumno')->unique()->values();
@endphp
<x-layouts.app title="Registrar pago" :sub="($encargado ? 'Familia de ' : '').$quien" section="pagos">
    <a href="{{ route('pagos.create') }}" class="cobros-volver no-print" data-modal-abrir="pago-buscar">← Elegir a otra persona</a>

    @include('cobros._avisos')
    @include('cobros.pagos._agregar')

    @if ($cargos->isEmpty())
        <div class="card">
            <div class="empty">
                <strong>No hay cargos pendientes</strong>
                {{ $quien }} y su familia no deben nada.{{ $porAgregar ? ' Si va a pagar algo de arriba, agrégalo primero.' : '' }}
                <a href="{{ $encargado ? route('cuentas.encargado', $encargado) : route('cuentas.alumno', $alumno) }}" class="text-azul font-semibold">Ver estado de cuenta</a>
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('pagos.store') }}" class="grid gap-4" novalidate data-cobros-pago>
            @csrf

            <section class="card card-pad" aria-labelledby="t-recibo">
                <h2 id="t-recibo" class="cobros-h2 mb-3">Recibo</h2>
                <div class="form-grid-2">
                    <x-campo.seleccion name="encargado_id" label="Quién paga" :opciones="$encargados->mapWithKeys(fn ($e) => [$e->id => $e->nombres.' '.$e->apellidos])->all()"
                                       :value="$encargado?->id ?? $encargados->first()?->id" vacio="No registrado" />
                    <x-campo.fecha name="fecha_pago" label="Fecha del pago" :value="$hoy" :max="$hoy" required />
                    <x-campo.seleccion name="metodo" label="Método" :opciones="$metodos" value="efectivo" required data-cobros-metodo />
                    <div data-cobros-referencia @if (old('metodo', 'efectivo') === 'efectivo') hidden @endif>
                        <x-campo.texto name="referencia" label="Referencia" maxlength="50" autocomplete="off" hint="Número de transferencia, depósito o tarjeta." />
                    </div>
                    <x-campo.texto name="monto" label="Monto recibido (C$)" inputmode="decimal" autocomplete="off" required data-cobros-monto
                                   hint="Puede ser un abono. Se reparte entre los cargos de abajo." />
                    <div class="field justify-end">
                        <button type="button" class="btn btn-line" data-cobros-repartir>Repartir del más antiguo al más reciente</button>
                    </div>
                </div>
            </section>

            <section class="card" aria-labelledby="t-aplicar">
                <header class="cobros-card-head">
                    <div>
                        <h2 id="t-aplicar" class="cobros-h2">Aplicar a los cargos</h2>
                        <p class="field-hint">{{ $alumnosFamilia->count() > 1 ? 'Cargos con saldo de '.$alumnosFamilia->implode(', ') : 'Cargos con saldo' }} · saldo total {{ dinero($totalSaldo) }}</p>
                    </div>
                </header>
                @error('aplicar')<p class="field-error px-4 pt-2">{{ $message }}</p>@enderror
                <ul class="cobros-aplicar" role="list">
                    @foreach ($cargos as $c)
                        @php($campo = "aplicar.{$c->id}")
                        <li class="cobros-aplicar-fila @if ($c->estado === 'vencido') is-vencido @endif">
                            <div class="min-w-0 flex-1">
                                <strong class="text-ink block">{{ $c->descripcion ?: $c->concepto }}</strong>
                                <span class="td-sub">
                                    @if ($alumnosFamilia->count() > 1){{ $c->alumno }} · @endif
                                    vence {{ \Illuminate\Support\Carbon::parse($c->fecha_vencimiento)->format('d/m/Y') }}
                                    @if ($c->estado === 'vencido') · <span class="text-danger font-semibold">vencido</span>@endif
                                </span>
                            </div>
                            <div class="cobros-aplicar-saldo">
                                <span class="td-sub">Saldo</span>
                                <button type="button" class="cobros-saldo-btn tabular" data-cobros-todo="{{ $c->id }}" title="Aplicar todo el saldo">{{ dinero($c->saldo) }}</button>
                            </div>
                            <div class="cobros-aplicar-input">
                                <label class="sr-only" for="ap-{{ $c->id }}">Aplicar a {{ $c->descripcion ?: $c->concepto }}</label>
                                <input id="ap-{{ $c->id }}" class="input cobros-monto" name="aplicar[{{ $c->id }}]" value="{{ old($campo) }}" inputmode="decimal" autocomplete="off" placeholder="0.00"
                                       data-saldo="{{ number_format((float) $c->saldo, 2, '.', '') }}" data-cobros-aplicar @error($campo) aria-invalid="true" @enderror>
                            </div>
                            @error($campo)<p class="field-error w-full">{{ $message }}</p>@enderror
                        </li>
                    @endforeach
                </ul>
                <div class="cobros-aplicar-total" aria-live="polite">
                    <span>Aplicado <strong class="tabular" data-cobros-aplicado>C$0.00</strong> de <strong class="tabular" data-cobros-total>C$0.00</strong></span>
                    <span class="cobros-diferencia" data-cobros-diferencia></span>
                </div>
            </section>

            <section class="card card-pad">
                <x-campo.area name="observaciones" label="Observaciones" rows="2" />
                <x-form-acciones guardar="Registrar pago" :cancelar="route('pagos.index')" />
            </section>
        </form>
    @endif

    @include('cobros.pagos._modal-buscar')
</x-layouts.app>
