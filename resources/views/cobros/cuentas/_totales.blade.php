{{-- Totales de cargos vigentes. $totales: monto, descuento, pagado, saldo, vencido. --}}
<div class="kpis cobros-kpis">
    <div class="kpi">
        <div class="kpi-label">Saldo</div>
        <div class="kpi-value tabular">{{ dinero($totales['saldo']) }}</div>
        <div class="kpi-sub">Lo que falta por pagar</div>
    </div>
    <div class="kpi @if ($totales['vencido'] > 0) cobros-kpi-mal @endif">
        <div class="kpi-label">Vencido</div>
        <div class="kpi-value tabular">{{ dinero($totales['vencido']) }}</div>
        <div class="kpi-sub">Saldo con fecha ya pasada</div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Pagado</div>
        <div class="kpi-value tabular">{{ dinero($totales['pagado']) }}</div>
        <div class="kpi-sub">Recibos vigentes</div>
    </div>
    <div class="kpi">
        <div class="kpi-label">Cargado</div>
        <div class="kpi-value tabular">{{ dinero($totales['monto'] - $totales['descuento']) }}</div>
        <div class="kpi-sub">{{ $totales['descuento'] > 0 ? 'Con '.dinero($totales['descuento']).' de descuento' : 'Sin descuentos' }}</div>
    </div>
</div>
