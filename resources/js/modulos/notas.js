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

/* ---------- Planilla ----------
 * Cada evaluación tiene su ventana "Poner notas" ([data-planilla]): una casilla por alumno que se
 * guarda sola al salir. Al cerrar la ventana, si algo cambió, se recarga para ver la nota del corte.
 */
function initPlanilla() {
    const normalizar = (v) => v.trim().replace(',', '.');

    $$('[data-planilla]').forEach((root) => {
        if ('soloLectura' in root.dataset) return;
        let cambio = false;

        async function guardar(input) {
            const valor = normalizar(input.value);
            if (valor === input.dataset.valor) return; // sin cambios
            const celda = input.closest('[data-celda]');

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
                cambio = true;
                const total = $('[data-total-nota]', root);
                if (total) total.textContent = data.nota_corte ?? '—';
                pintarTotales();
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

        // Lo que lleva en cada parte (con tope 70 / 30), según lo escrito en la ventana.
        function pintarTotales() {
            $$('[data-componente][data-tope]', root).forEach((b) => {
                const suma = $$('.planilla-input', b).reduce((t, i) => t + (Number(normalizar(i.dataset.valor || '')) || 0), 0);
                const el = $('[data-total-componente]', b);
                if (el) el.textContent = String(Math.round(Math.min(suma, Number(b.dataset.tope)) * 100) / 100);
            });
        }

        root.addEventListener('change', (e) => {
            if (e.target.matches('.planilla-input')) guardar(e.target);
        });

        // Enter / flechas: alumno siguiente o anterior.
        root.addEventListener('keydown', (e) => {
            const input = e.target.closest?.('.planilla-input');
            if (!input) return;
            const abajo = e.key === 'Enter' || e.key === 'ArrowDown';
            const arriba = e.key === 'ArrowUp';
            if (!abajo && !arriba) return;
            e.preventDefault();
            const todos = $$('.planilla-input', root);
            const destino = todos[todos.indexOf(input) + (arriba ? -1 : 1)];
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

        // Al cerrar la ventana: guarda la casilla abierta y, si hubo cambios, recarga el resumen.
        const dlg = root.closest('dialog');
        dlg?.addEventListener('close', () => {
            const activo = root.querySelector('.planilla-input:focus');
            if (activo) activo.blur();
            if (cambio) setTimeout(() => location.reload(), 350);
        });
    });
}

/* ---------- Agregar / editar evaluación (una sola ventana) ---------- */
function initFormEvaluacion() {
    const form = $('form[data-ev-form]');
    if (!form) return;
    const dlg = form.closest('dialog');
    const titulo = dlg.querySelector('.modal-titulo');
    const set = (name, v) => {
        const campo = form.elements[name];
        if (campo) campo.value = v;
    };
    const limpiarErrores = () => {
        $$('.field-error', form).forEach((e) => e.remove());
        $$('[aria-invalid]', form).forEach((e) => e.removeAttribute('aria-invalid'));
        $$('.is-error', form).forEach((e) => e.classList.remove('is-error'));
    };

    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-ev-nueva], [data-ev-editar]');
        if (!b) return;
        const editar = 'evEditar' in b.dataset;
        const t = editar ? `Editar «${b.dataset.nombre}»` : 'Agregar evaluación';
        limpiarErrores();
        form.action = b.dataset.accion;
        set('_ev_accion', b.dataset.accion);
        set('_ev_titulo', t);
        set('_method', editar ? 'PUT' : 'POST');
        set('nombre', editar ? b.dataset.nombre : '');
        set('puntaje_maximo', editar ? b.dataset.puntaje : '');
        set('fecha', editar ? (b.dataset.evDia ?? '') : '');
        const radio = form.querySelector(`input[name="componente_id"][value="${b.dataset.componente}"]`);
        if (radio) radio.checked = true;
        titulo.textContent = t;
        // Al editar, lo que ya vale esta evaluación vuelve a estar disponible en su componente.
        form.dataset.propioComponente = editar ? b.dataset.componente : '';
        form.dataset.propioPuntaje = editar ? b.dataset.puntaje : '0';
        pintarQuedan();
        setTimeout(() => form.elements.nombre?.focus(), 60);
    });

    // "Quedan N pts" según la parte elegida (acumulativo 70, examen 30).
    const pista = form.querySelector('[data-ev-quedan]');
    function pintarQuedan() {
        if (!pista) return;
        const r = form.querySelector('input[name="componente_id"]:checked');
        if (!r) return;
        let quedan = Number(r.dataset.quedan);
        if (form.dataset.propioComponente === r.value) quedan += Number(form.dataset.propioPuntaje || 0);
        quedan = Math.max(0, Math.round(quedan * 100) / 100);
        pista.textContent = quedan > 0
            ? `${r.dataset.nombre}: quedan ${quedan} de ${r.dataset.tope} pts por repartir.`
            : `${r.dataset.nombre} ya tiene sus ${r.dataset.tope} pts completos.`;
        form.elements.puntaje_maximo.max = quedan;
    }
    form.addEventListener('change', (e) => {
        if (e.target.name === 'componente_id') pintarQuedan();
    });
    pintarQuedan();
}
initAutoenvio();
initImprimir();
initPlanilla();
initFormEvaluacion();
