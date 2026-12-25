/*
 * Módulo Personas.
 *  - "Nuevo alumno": busca coincidencias mientras se escribe (regla: buscar antes de registrar).
 *  - Vista previa de la foto elegida.
 * No hace nada si su marcado no está en la página.
 */
import { $ } from '../ui.js';

function initCoincidencias() {
    const root = $('[data-coincidencias]');
    if (!root) return;
    const input = $('input[name="q"]', root);
    const lista = $('[data-coincidencias-lista]', root);
    if (!input || !lista || !root.dataset.endpoint) return;

    let timer;
    let controller;

    const buscar = async () => {
        controller?.abort();
        const mio = (controller = new AbortController());
        const url = new URL(root.dataset.endpoint, location.origin);
        url.searchParams.set('q', input.value.trim());
        lista.setAttribute('aria-busy', 'true');
        try {
            const r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: mio.signal });
            if (!r.ok) throw new Error(String(r.status));
            lista.innerHTML = await r.text();
        } catch (e) {
            if (e.name !== 'AbortError') lista.innerHTML = '<p class="field-error">No se pudo buscar. Intenta de nuevo.</p>';
        } finally {
            if (mio === controller) lista.setAttribute('aria-busy', 'false');
        }
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(buscar, 250);
    });
    input.form?.addEventListener('submit', (e) => {
        e.preventDefault();
        clearTimeout(timer);
        buscar();
    });
}

function initFotoPrevia() {
    document.querySelectorAll('[data-foto]').forEach((root) => {
        const input = $('input[type="file"]', root);
        const av = $('.persona-av', root);
        if (!input || !av) return;
        let url;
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
        });
    });
}

initCoincidencias();
initFotoPrevia();
