/*
 * Módulo Notas: planilla de calificaciones (guardado por celda), selector de evaluación en el
 * teléfono, formularios que se envían al cambiar un filtro e impresión de boletines.
 * No hace nada si su marcado no está en la página.
 */
import { $, $$, postJson, toast, haptic } from '../ui.js';

// Filtros de año/sección: se aplican al elegir (sin JS hay un botón "Ver").
function initAutoenvio() {
    $$('form[data-autoenvio]').forEach((form) => {
        form.addEventListener('change', () => form.requestSubmit());
    });
}

function initImprimir() {
    $$('[data-imprimir]').forEach((b) => b.addEventListener('click', () => window.print()));
}

/* ---------- Planilla ---------- */
function initPlanilla() {
    const root = $('[data-planilla]');
    if (!root) return;

    // Teléfono: una evaluación a la vez. Se marca la columna elegida con .col-on (el CSS oculta las demás).
    const tabs = $$('[data-eval-tab]', root);
    const elegir = (id) => {
        tabs.forEach((t) => {
            const on = t.dataset.evalTab === id;
            t.classList.toggle('on', on);
            t.setAttribute('aria-pressed', String(on));
        });
        $$('[data-col]', root).forEach((c) => c.classList.toggle('col-on', c.dataset.col === id));
    };
    tabs.forEach((t) => t.addEventListener('click', () => elegir(t.dataset.evalTab)));

    if ('soloLectura' in root.dataset) return;

    const normalizar = (v) => v.trim().replace(',', '.');

    async function guardar(input) {
        const valor = normalizar(input.value);
        if (valor === input.dataset.valor) return; // sin cambios
        const celda = input.closest('td');

        // Validación inmediata (el servidor vuelve a validar todo).
        if (valor !== '') {
            const n = Number(valor);
            const max = Number(input.dataset.max);
            if (!Number.isFinite(n) || n < 0 || n > max) {
                marcar(celda, input, 'error', n > max ? `Máximo ${input.dataset.max} puntos.` : 'Escribe un número de 0 en adelante.');
                return;
            }
        }

        marcar(celda, input, 'guardando');
        try {
            const { res, data } = await postJson(input.dataset.url, { matricula_id: Number(input.dataset.matricula), puntos: valor === '' ? null : valor });
            if (!res.ok) {
                const msg = data?.errors ? Object.values(data.errors).flat()[0] : data?.message;
                marcar(celda, input, 'error', msg || 'No se pudo guardar.');
                return;
            }
            input.dataset.valor = data.puntos ?? '';
            input.value = data.puntos ?? '';
            const nota = $(`[data-nota-corte="${input.dataset.matricula}"]`, root);
            if (nota) {
                nota.textContent = data.nota_corte ?? '—';
                nota.title = data.nota_corte_exacta != null ? `Exacta: ${Number(data.nota_corte_exacta).toFixed(2)}` : '';
            }
            marcar(celda, input, 'ok');
        } catch {
            marcar(celda, input, 'error', 'Sin conexión. La nota no se guardó.');
        }
    }

    function marcar(celda, input, estado, mensaje = '') {
        celda.classList.remove('celda-guardando', 'celda-ok', 'celda-error');
        input.removeAttribute('aria-invalid');
        input.title = '';
        clearTimeout(celda._t);
        if (estado === 'guardando') celda.classList.add('celda-guardando');
        if (estado === 'ok') {
            celda.classList.add('celda-ok');
            celda._t = setTimeout(() => celda.classList.remove('celda-ok'), 1400);
        }
        if (estado === 'error') {
            celda.classList.add('celda-error');
            input.setAttribute('aria-invalid', 'true');
            input.title = mensaje;
            haptic();
            toast(mensaje, 'error');
        }
    }

    root.addEventListener('change', (e) => {
        if (e.target.matches('.planilla-input')) guardar(e.target);
    });

    // Enter / flechas arriba-abajo: mismo examen, alumno siguiente o anterior (como en una hoja).
    root.addEventListener('keydown', (e) => {
        const input = e.target.closest?.('.planilla-input');
        if (!input) return;
        const abajo = e.key === 'Enter' || e.key === 'ArrowDown';
        const arriba = e.key === 'ArrowUp';
        if (!abajo && !arriba) return;
        e.preventDefault();
        const td = input.closest('td');
        const fila = td.parentElement;
        const col = td.dataset.col;
        const destino = (arriba ? fila.previousElementSibling : fila.nextElementSibling)?.querySelector(`[data-col="${col}"] .planilla-input`);
        if (destino) {
            destino.focus();
            destino.select();
        } else {
            input.blur(); // dispara change y guarda la última
        }
    });

    root.addEventListener('focusin', (e) => {
        if (e.target.matches('.planilla-input')) e.target.select();
    });
}

initAutoenvio();
initImprimir();
initPlanilla();
