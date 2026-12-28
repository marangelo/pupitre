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
        if (efectivo) efectivo.hidden = metodo.value !== 'efectivo';
        vuelto();
    });

    // Efectivo: córdobas o dólares (al tipo de cambio de la caja); el vuelto siempre en córdobas.
    const efectivo = $('[data-cobros-efectivo]', form);
    const recibido = $('[data-cobros-recibido]', form);
    const vueltoEl = $('[data-cobros-vuelto]', form);
    const equivaleEl = $('[data-cobros-equivale]', form);
    const tc = Number(form.dataset.tipoCambio || 0);
    const etiquetaRecibido = recibido ? $(`label[for="${recibido.id}"]`, form) : null;
    function vuelto() {
        if (!efectivo || !recibido) return;
        const dolares = $('[data-cobros-moneda]:checked', form)?.value === 'USD';
        if (etiquetaRecibido) etiquetaRecibido.textContent = dolares ? 'Entregó (US$)' : 'Entregó (C$)';
        const total = centavos(monto?.value);
        const dado = centavos(recibido.value);
        const equivale = dolares ? Math.round(dado * tc) : dado;
        equivaleEl.textContent = dolares && dado ? `US$${aTexto(dado)} = ${money(equivale / 100)}` : '';
        const falta = dado > 0 && equivale < total;
        vueltoEl.textContent = falta ? `Faltan ${money((total - equivale) / 100)}` : money(dado > 0 ? (equivale - total) / 100 : 0);
        vueltoEl.classList.toggle('text-danger', falta);
    }
    form.addEventListener('input', (e) => {
        if (e.target.matches('[data-cobros-recibido], [data-cobros-monto]')) vuelto();
    });
    form.addEventListener('change', (e) => {
        if (e.target.matches('[data-cobros-moneda]')) vuelto();
    });
    resumen();
    vuelto();
}

/* Caja: conteo por billetes y monedas con subtotales, total y diferencia contra lo esperado. */
function initConteo() {
    $$('[data-caja-conteo]').forEach((root) => {
        const totales = {};
        const pintar = () => {
            $$('fieldset[data-moneda]', root).forEach((col) => {
                const simbolo = col.dataset.simbolo;
                const fmt = (c) => simbolo + (c / 100).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                let total = 0;
                $$('input[data-den]', col).forEach((i) => {
                    const n = Math.max(0, Math.floor(Number(i.value.replace(/[,\s]/g, '')) || 0));
                    const sub = Math.round(n * Number(i.dataset.den) * 100);
                    total += sub;
                    i.closest('.caja-conteo-fila').querySelector('[data-sub]').textContent = n ? fmt(sub) : '—';
                });
                $('[data-total]', col).textContent = fmt(total);
                totales[col.dataset.moneda] = total;
                const r = $(`[data-resumen="${col.dataset.moneda}"]`, root);
                if (r) r.textContent = fmt(total);
                const dif = $('[data-dif]', col);
                if (dif && col.dataset.esperado !== undefined) {
                    const d = total - centavos(col.dataset.esperado);
                    dif.textContent = d === 0 ? 'Cuadra' : d < 0 ? `Faltan ${fmt(-d)}` : `Sobran ${fmt(d)}`;
                    dif.classList.toggle('is-ok', d === 0);
                    dif.classList.toggle('is-mal', d !== 0);
                }
            });
            const equiv = $('[data-resumen-equiv]', root);
            if (equiv) equiv.textContent = money(((totales.NIO || 0) + Math.round((totales.USD || 0) * Number(root.dataset.tc || 0))) / 100);
        };
        root.addEventListener('input', pintar);
        pintar();
    });
}

initAutoenvio();
/**
 * Cobros del año: una sola ventana para crear y editar cualquier cobro. Muestra solo lo que aplica
 * al tipo (fecha y "obligatoria" solo en actividades) y el precio igual para todos o por grado.
 */
function initCatalogo() {
    const form = $('[data-cobro-form]');
    if (!form) return;
    const dialog = form.closest('dialog');
    const titulo = dialog ? $('.modal-titulo', dialog) : null;
    const campo = (n) => form.elements.namedItem(n);
    const marcado = (n) => $(`[name="${n}"]:checked`, form);

    function pintar() {
        const tipo = marcado('tipo');
        const valor = tipo?.value || '';
        $$('[data-solo]', form).forEach((el) => { el.hidden = !el.dataset.solo.split(' ').includes(valor); });
        $('[data-cobro-ayuda]', form).textContent = tipo?.dataset.ayuda || '';
        const modo = marcado('modo')?.value || 'todos';
        $$('[data-modo-campo]', form).forEach((el) => { el.hidden = el.dataset.modoCampo !== modo; });

        const editando = form.dataset.editando === '1';
        const avanzado = form.dataset.avanzado === '1';
        $('[data-cobro-tipos]', form).hidden = editando;
        const txt = $('[data-cobro-tipo-txt]', form);
        txt.hidden = !editando;
        txt.textContent = tipo?.dataset.etiqueta || '';
        $('[data-cobro-precio]', form).hidden = avanzado;
        $('[data-cobro-avanzado]', form).hidden = !avanzado;
    }

    function ponerFecha(iso) {
        const oculto = campo('fecha');
        const texto = oculto?.closest('[data-fecha]')?.querySelector('[data-fecha-texto]');
        if (oculto) oculto.value = iso || '';
        if (texto) texto.value = iso ? iso.split('-').reverse().join('/') : '';
    }

    // Quita los mensajes de error que dejó el servidor al abrir la ventana para otro cobro.
    function limpiarErrores() {
        $$('.field-error', form).forEach((el) => { el.hidden = true; });
        $$('[aria-invalid]', form).forEach((el) => el.removeAttribute('aria-invalid'));
        $$('.is-error', form).forEach((el) => el.classList.toggle('is-error', false));
    }

    function llenar(d) {
        limpiarErrores();
        form.action = d.accion;
        campo('_method').value = d.clave === 'nuevo' ? 'POST' : 'PUT';
        campo('_cobro').value = d.clave;
        form.dataset.editando = d.clave === 'nuevo' ? '0' : '1';
        form.dataset.avanzado = d.avanzado ? '1' : '0';
        form.dataset.autoNombre = '';
        $$('[name="tipo"]', form).forEach((r) => { r.checked = r.value === d.tipo; });
        $$('[name="modo"]', form).forEach((r) => { r.checked = r.value === (d.modo || 'todos'); });
        campo('nombre').value = d.nombre || '';
        campo('monto').value = d.monto || '';
        $$('[data-grado]', form).forEach((i) => { i.value = (d.montos || {})[i.dataset.grado] || ''; });
        const oblig = $('input[type="checkbox"][name="obligatoria"]', form);
        if (oblig) oblig.checked = !!d.obligatoria;
        ponerFecha(d.fecha);
        const detalle = $('[data-cobro-detalle]', form);
        if (detalle && d.detalle) detalle.href = d.detalle;
        if (titulo) titulo.textContent = d.clave === 'nuevo' ? 'Nuevo cobro' : `Editar «${d.nombre}»`;
        pintar();
    }

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-cobro-nuevo]')) {
            llenar({ clave: 'nuevo', accion: form.dataset.store, modo: 'todos' });
        }
        const btn = e.target.closest('[data-cobro-editar]');
        if (btn) llenar(JSON.parse(btn.dataset.cobro));
    });

    // Al elegir matrícula, papelería o mensualidad se propone el nombre (si no se escribió otro).
    form.addEventListener('change', (e) => {
        if (e.target.name === 'tipo') {
            const nombre = campo('nombre');
            const sugerido = e.target.dataset.nombre || '';
            if (nombre.value === '' || nombre.value === form.dataset.autoNombre) {
                nombre.value = sugerido;
                form.dataset.autoNombre = sugerido;
            }
        }
        pintar();
    });

    pintar();
}

initAlcance();
initCatalogo();
initParticipantes();
initDialogos();
initImprimir();
initPago();
initConteo();
