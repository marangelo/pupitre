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
/** Sin foto (encargado): el círculo muestra las iniciales mientras se escriben nombres y apellidos. */
function initInicialesVivo() {
    document.querySelectorAll('[data-iniciales-vivo]').forEach((caja) => {
        const form = caja.closest('form');
        const av = caja.querySelector('.persona-av');
        if (!form || !av) return;
        const pintar = () => {
            const n = (form.elements.nombres?.value.trim() || '?')[0];
            const a = (form.elements.apellidos?.value.trim() || '')[0] ?? '';
            av.textContent = (n + a).toUpperCase();
        };
        form.elements.nombres?.addEventListener('input', pintar);
        form.elements.apellidos?.addEventListener('input', pintar);
    });
}

initCoincidencias();
initFotoPrevia();
initInicialesVivo();
