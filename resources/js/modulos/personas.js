/*
 * Módulo Personas.
 *  - "Nuevo alumno": avisa si ya hay alguien con ese apellido o documento (regla: registrar una vez).
 *  - Vista previa de la foto elegida.
 * No hace nada si su marcado no está en la página.
 */
import { $ } from '../ui.js';

function initCoincidencias() {
    const form = $('form[data-coincidencias]');
    if (!form || !form.dataset.endpoint) return;
    const lista = $('[data-coincidencias-lista]', form);
    const campos = [...form.querySelectorAll('[data-coincidencias-campo]')];
    if (!lista || !campos.length) return;

    let timer;
    let controller;
    const buscar = async () => {
        controller?.abort();
        const mio = (controller = new AbortController());
        const url = new URL(form.dataset.endpoint, location.origin);
        url.searchParams.set('apellidos', form.elements.apellidos?.value.trim() ?? '');
        url.searchParams.set('documento', form.elements.documento?.value.trim() ?? '');
        try {
            const r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: mio.signal });
            if (r.ok) lista.innerHTML = await r.text();
        } catch {
            /* sin aviso: el servidor igual detecta el duplicado al guardar */
        }
    };
    campos.forEach((c) =>
        c.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(buscar, 350);
        }),
    );
    if (campos.some((c) => c.value.trim().length >= 3)) buscar(); // volvió con errores
}

/** Foto: vista previa al elegir, "Quitar" vuelve a las iniciales (y marca quitar_foto si ya tenía). */
function initFotoPrevia() {
    document.querySelectorAll('[data-foto]').forEach((root) => {
        const input = $('input[type="file"]', root);
        const av = $('.persona-av', root);
        const quitar = $('[data-foto-quitar]', root);
        const quitarValor = $('[data-foto-quitar-valor]', root);
        const texto = $('[data-foto-texto]', root);
        if (!input || !av) return;
        const original = av.innerHTML;
        const teniaFoto = !!av.querySelector('img');
        let url;
        const iniciales = () => {
            const form = root.closest('form');
            const n = (form?.elements.nombres?.value.trim() || '?')[0];
            const a = (form?.elements.apellidos?.value.trim() || '')[0] ?? '';
            return (n + a).toUpperCase();
        };
        input.addEventListener('change', () => {
            const f = input.files?.[0];
            if (!f || !f.type.startsWith('image/')) return;
            if (url) URL.revokeObjectURL(url);
            url = URL.createObjectURL(f);
            av.innerHTML = '';
            const img = document.createElement('img');
            img.src = url;
            img.alt = '';
            av.appendChild(img);
            if (quitar) quitar.hidden = false;
            if (quitarValor) quitarValor.value = '0';
            if (texto) texto.textContent = 'Cambiar foto';
        });
        // Sin foto, el círculo muestra las iniciales mientras se escriben nombres y apellidos.
        const form = root.closest('form');
        [form?.elements.nombres, form?.elements.apellidos].forEach((c) =>
            c?.addEventListener('input', () => {
                if (!av.querySelector('img')) av.textContent = iniciales();
            }),
        );
        quitar?.addEventListener('click', () => {
            const habiaNueva = input.files?.length;
            input.value = '';
            if (url) URL.revokeObjectURL(url);
            url = null;
            if (habiaNueva && teniaFoto) {
                av.innerHTML = original; // vuelve a la foto guardada
                return;
            }
            av.textContent = iniciales();
            if (quitarValor && teniaFoto) quitarValor.value = '1';
            quitar.hidden = true;
            if (texto) texto.textContent = 'Agregar foto';
        });
    });
}
/** Ventana "Vincular": busca mientras se escribe, se elige con un toque y aparecen los datos del vínculo. */
function initVincular() {
    const form = $('form[data-vincular]');
    if (!form) return;
    const buscar = $('[data-vincular-buscar]', form);
    const datos = $('[data-vincular-datos]', form);
    const q = $('[data-vincular-q]', form);
    const res = $('[data-vincular-resultados]', form);
    const id = $('[data-vincular-id]', form);
    const enviar = $('[data-vincular-enviar]', form);
    let timer;
    let controller;

    const pedir = async () => {
        controller?.abort();
        const mio = (controller = new AbortController());
        const url = new URL(form.dataset.endpoint, location.origin);
        url.searchParams.set('q', q.value.trim());
        url.searchParams.set('parcial', '1');
        try {
            const r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: mio.signal });
            if (r.ok) res.innerHTML = await r.text();
        } catch (e) {
            if (e.name !== 'AbortError') res.innerHTML = '<p class="field-error">No se pudo buscar. Intenta de nuevo.</p>';
        }
    };
    q.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(pedir, 250);
    });
    q.addEventListener('keydown', (e) => e.key === 'Enter' && e.preventDefault());

    const mostrar = (elegido) => {
        buscar.hidden = elegido;
        datos.hidden = !elegido;
        enviar.disabled = !elegido;
    };
    res.addEventListener('click', (e) => {
        const b = e.target.closest('[data-vincular-elegir]');
        if (!b) return;
        id.value = b.dataset.id;
        $('[data-vincular-nombre]', form).textContent = b.dataset.nombre;
        $('[data-vincular-detalle]', form).textContent = b.dataset.detalle;
        $('[data-vincular-nombre-valor]', form).value = b.dataset.nombre;
        $('[data-vincular-detalle-valor]', form).value = b.dataset.detalle;
        $('[data-vincular-av]', form).innerHTML = b.querySelector('.persona-av')?.innerHTML ?? '';
        mostrar(true);
        form.elements.parentesco?.focus();
    });
    $('[data-vincular-cambiar]', form).addEventListener('click', () => {
        id.value = '';
        mostrar(false);
        q.focus();
    });
}

/** Ventana "Editar vínculo": el botón Editar de cada fila trae la ruta y los valores en data-*. */
function initEditarVinculo() {
    const form = $('form[data-editar-vinculo-form]');
    if (!form) return;
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-editar-vinculo]');
        if (!b) return;
        form.action = b.dataset.accion;
        $('[data-ev-accion]', form).value = b.dataset.accion;
        $('[data-ev-titulo]', form).value = b.dataset.titulo;
        const sub = form.closest('dialog')?.querySelector('.modal-sub');
        if (sub) sub.textContent = b.dataset.titulo;
        form.elements.parentesco.value = b.dataset.parentesco ?? '';
        form.querySelector('input[type=checkbox][name=es_principal]').checked = b.dataset.principal === '1';
        form.querySelector('input[type=checkbox][name=acceso_en_linea]').checked = b.dataset.acceso === '1';
        form.querySelectorAll('.field-error').forEach((n) => n.remove()); // errores de un intento anterior
        requestAnimationFrame(() => form.elements.parentesco.focus());
    });
}

initCoincidencias();
initFotoPrevia();
initVincular();
initEditarVinculo();
