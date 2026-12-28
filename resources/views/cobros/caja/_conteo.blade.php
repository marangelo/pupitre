{{--
    Conteo del efectivo por billetes y monedas (al abrir y al cerrar). Córdobas a la izquierda; dólares y el
    resumen de las dos monedas a la derecha. $denominaciones: config('caja.denominaciones').
    $esperado (opcional): ['NIO' => …, 'USD' => …] para mostrar la diferencia mientras se cuenta.
    $tipoCambio (opcional): para mostrar todo en córdobas. JS: initConteo() en cobros.js.
--}}
@php
    $esperado ??= null;
    $tipoCambio ??= null;
    $monedas = ['NIO' => \App\Enums\Moneda::Cordobas, 'USD' => \App\Enums\Moneda::Dolares];
@endphp
<div class="caja-conteo" data-caja-conteo @if ($tipoCambio) data-tc="{{ $tipoCambio }}" @endif>
    @foreach ($monedas as $codigo => $moneda)
        @if ($codigo === 'USD')<div class="caja-conteo-der">@endif
        <fieldset class="caja-conteo-col" data-moneda="{{ $codigo }}" data-simbolo="{{ $moneda->simbolo() }}"
                  @if ($esperado) data-esperado="{{ number_format($esperado[$codigo], 2, '.', '') }}" @endif>
            <legend class="caja-conteo-titulo">{{ $moneda->etiqueta() }}</legend>
            <div class="caja-conteo-cab" aria-hidden="true"><span>Billete / moneda</span><span>Cantidad</span><span>Subtotal</span></div>
            @foreach ($denominaciones[$codigo] as $d)
                @php
                    $clave = \App\Servicios\Cobros\Caja::clave($d);
                    $campo = "conteo.{$codigo}.{$clave}";
                    $id = 'cn-'.$codigo.'-'.str_replace('.', '_', $clave);
                    $etiqueta = $d < 1 ? number_format($d * 100).' ¢' : $moneda->simbolo().number_format($d);
                @endphp
                <div class="caja-conteo-fila">
                    <label for="{{ $id }}" class="caja-conteo-den">{{ $etiqueta }}</label>
                    <input id="{{ $id }}" class="input caja-conteo-input" name="conteo[{{ $codigo }}][{{ $clave }}]" value="{{ old($campo) }}"
                           inputmode="numeric" autocomplete="off" placeholder="0" data-den="{{ $d }}" @error($campo) aria-invalid="true" @enderror>
                    <span class="caja-conteo-sub tabular" data-sub>—</span>
                </div>
            @endforeach
            <div class="caja-conteo-total">
                <span>Total</span>
                <strong class="tabular" data-total>{{ $moneda->formato(0) }}</strong>
            </div>
            @if ($esperado)
                <div class="caja-conteo-esperado">
                    <span>Debería haber <strong class="tabular">{{ $moneda->formato($esperado[$codigo]) }}</strong></span>
                    <span class="caja-dif" data-dif aria-live="polite"></span>
                </div>
            @endif
        </fieldset>
    @endforeach
        {{-- Resumen: llena el espacio bajo los dólares y suma las dos monedas. --}}
        <div class="caja-conteo-resumen" aria-live="polite">
            <p class="caja-conteo-resumen-titulo">{{ $esperado ? 'Contado' : 'Fondo inicial' }}</p>
            <p class="caja-conteo-resumen-valor tabular"><span data-resumen="NIO">C$0.00</span> <span class="caja-y">y</span> <span data-resumen="USD">US$0.00</span></p>
            @if ($tipoCambio)
                <p class="td-sub">Todo en córdobas: <strong class="tabular" data-resumen-equiv>C$0.00</strong> · US$1 = C${{ number_format((float) $tipoCambio, 4) }}</p>
            @endif
            @if ($esperado)
                <p class="td-sub">Debería haber {{ \App\Enums\Moneda::Cordobas->formato($esperado['NIO']) }} y {{ \App\Enums\Moneda::Dolares->formato($esperado['USD']) }}</p>
            @endif
        </div>
    </div>
</div>
@error('conteo.*.*')<p class="field-error">{{ $message }}</p>@enderror
