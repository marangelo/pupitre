/*
 * Módulo Cobros: interacciones de Conceptos y tarifas, Actividades, Estado de cuenta y Pagos.
 * Cada parte sale sin hacer nada si su marcado no está en la página.
 */
import { $, $$, money, haptic } from '../ui.js';

/* Centavos para no arrastrar errores de coma flotante: '1,234.5' → 123450. */
const centavos = (v) => {
    const n = Number(String(v ?? '').replace(/[,\s]/g, ''));
    return Number.isFinite(n) ? Math.round(n * 100) : 0;
};
const aTexto = (c) => (c / 100).toFixed(2);

/* Selects y fechas de filtro que recargan la pantalla al cambiar (sin botón "Ver"). */
function initAutoenvio() {
    $$('form[data-cobros-autoenvio]').forEach((form) => {
        form.addEventListener('change', (e) => {
            if (e.target.matches('select, input[data-fecha-valor]')) form.requestSubmit();
        });
    });
}

/* Precio de actividad: muestra Grado o Sección según el alcance elegido. */
function initAlcance() {
    $$('[data-cobros-alcance]').forEach((root) => {
        const pintar = () => {
            const elegido = $('input[name="alcance"]:checked', root)?.value ?? 'general';
            $$('input[name="alcance"]', root).forEach((r) => r.closest('.seg-btn')?.classList.toggle('on', r.checked));
            $$('[data-alcance-campo]', root).forEach((campo) => {
                campo.hidden = campo.dataset.alcanceCampo !== elegido;
            });
        };
        root.addEventListener('change', (e) => {
            if (e.target.name === 'alcance') pintar();
        });
        pintar();
    });
}

/* Generar cargos de actividad: "Marcar todos" y cuántos van elegidos. */
function initParticipantes() {
    const form = $('[data-cobros-participantes]');
    if (!form) return;
    const todos = $('[data-marcar-todos]', form);
    const conteo = $('[data-conteo]', form);
    const casillas = () => $$('input[name="matriculas[]"]', form);
    const pintar = () => {
        const n = casillas().filter((c) => c.checked).length;
        if (conteo) conteo.textContent = `${n} ${n === 1 ? 'elegido' : 'elegidos'}`;
        if (todos) {
            todos.checked = n > 0 && n === casillas().length;
            todos.indeterminate = n > 0 && n < casillas().length;
        }
    };
    todos?.addEventListener('change', () => {
        casillas().forEach((c) => (c.checked = todos.checked));
        pintar();
    });
    form.addEventListener('change', (e) => {
        if (e.target.name === 'matriculas[]') pintar();
    });
    pintar();
}

/* Diálogo "Ajustar" de cada cargo (descuento / anular). */
function initDialogos() {
    document.addEventListener('click', (e) => {
        const abrir = e.target.closest('[data-cobros-abrir]');
        if (abrir) {
            document.getElementById(abrir.dataset.cobrosAbrir)?.showModal();
            return;
        }
        const cerrar = e.target.closest('[data-cobros-cerrar]');
        if (cerrar) {
            cerrar.closest('dialog')?.close();
            return;
        }
        // Clic en el fondo del diálogo: cerrar.
        if (e.target.matches?.('dialog.cobros-dialogo')) e.target.close();
    });
    // Volvió con errores de validación: reabre el diálogo de ese cargo.
    $('dialog[data-abrir-al-cargar]')?.showModal();
}

function initImprimir() {
    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-cobros-imprimir]')) window.print();
    });
}

/* Registrar pago: reparto del monto entre los cargos y resumen en vivo. */
function initPago() {
    const form = $('[data-cobros-pago]');
    if (!form) return;
    const monto = $('[data-cobros-monto]', form);
    const metodo = $('[data-cobros-metodo]', form);
    const referencia = $('[data-cobros-referencia]', form);
    const inputs = $$('[data-cobros-aplicar]', form);
    const aplicadoEl = $('[data-cobros-aplicado]', form);
    const totalEl = $('[data-cobros-total]', form);
    const difEl = $('[data-cobros-diferencia]', form);

    const resumen = () => {
        const total = centavos(monto?.value);
        const aplicado = inputs.reduce((s, i) => s + centavos(i.value), 0);
        aplicadoEl.textContent = money(aplicado / 100);
        totalEl.textContent = money(total / 100);
        const dif = total - aplicado;
        difEl.classList.toggle('is-ok', total > 0 && dif === 0);
        difEl.classList.toggle('is-mal', dif !== 0 && (aplicado > 0 || total > 0));
        difEl.textContent =
            total === 0 && aplicado === 0 ? '' : dif === 0 ? 'Cuadra' : dif > 0 ? `Falta aplicar ${money(dif / 100)}` : `Sobran ${money(-dif / 100)}`;
        inputs.forEach((i) => i.setAttribute('aria-invalid', String(centavos(i.value) > centavos(i.dataset.saldo))));
    };

    // Del más antiguo al más reciente (la lista ya viene en ese orden).
    const repartir = () => {
        let resto = centavos(monto?.value);
        inputs.forEach((i) => {
            const usar = Math.min(resto, centavos(i.dataset.saldo));
            i.value = usar > 0 ? aTexto(usar) : '';
            resto -= Math.max(0, usar);
        });
        haptic();
        resumen();
    };

    $('[data-cobros-repartir]', form)?.addEventListener('click', repartir);
    form.addEventListener('click', (e) => {
        const b = e.target.closest('[data-cobros-todo]');
        if (!b) return;
        const input = $(`#ap-${b.dataset.cobrosTodo}`, form);
        input.value = aTexto(centavos(input.dataset.saldo));
        // Si aún no hay monto, el monto es la suma de lo aplicado.
        if (!centavos(monto.value)) monto.value = aTexto(inputs.reduce((s, i) => s + centavos(i.value), 0));
        haptic();
        resumen();
    });
    form.addEventListener('input', (e) => {
        if (e.target.matches('[data-cobros-aplicar], [data-cobros-monto]')) resumen();
    });
    // Escribió el monto y aún no ha repartido nada: sugiere el reparto.
    monto?.addEventListener('change', () => {
        if (inputs.every((i) => !centavos(i.value))) repartir();
    });
    metodo?.addEventListener('change', () => {
        if (referencia) referencia.hidden = metodo.value === 'efectivo';
    });
    resumen();
}

initAutoenvio();
initAlcance();
initParticipantes();
initDialogos();
initImprimir();
initPago();
