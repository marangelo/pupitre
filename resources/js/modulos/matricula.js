/*
 * Módulo Matrícula: selectores que recargan la página, buscador de la ventana "Matricular"
 * y marcar/desmarcar alumnos en "Matricular en grupo".
 * No hace nada si su marcado no está en la página.
 */

// Año / sección en la barra del listado: navega con el nuevo valor (initListado no maneja estos selectores).
document.querySelectorAll('[data-mat-recargar] select[data-mat-param]').forEach((sel) => {
    sel.addEventListener('change', () => {
        const url = new URL(sel.closest('[data-mat-recargar]').dataset.matRecargar, location.origin);
        const actual = new URL(location.href).searchParams;
        ['periodo', 'seccion', 'f', 'q'].forEach((k) => actual.get(k) && url.searchParams.set(k, actual.get(k)));
        sel.value ? url.searchParams.set(sel.dataset.matParam, sel.value) : url.searchParams.delete(sel.dataset.matParam);
        if (sel.dataset.matLimpia) url.searchParams.delete(sel.dataset.matLimpia);
        location.assign(url);
    });
});

// Formularios GET de filtros: se envían al cambiar un selector.
document.querySelectorAll('form[data-mat-autoenvio]').forEach((form) => {
    form.addEventListener('change', (e) => {
        if (e.target.dataset.matLimpia) form.querySelector(`[name="${e.target.dataset.matLimpia}"]`)?.setAttribute('disabled', '');
        form.requestSubmit();
    });
});

// Matricular: cambiar el año recarga con el mismo alumno.
document.querySelectorAll('select[data-mat-ir-periodo]').forEach((sel) => {
    sel.addEventListener('change', () => {
        const url = new URL(location.href);
        url.searchParams.set('periodo', sel.value);
        location.assign(url);
    });
});

// Ventana "Matricular": busca mientras se escribe.
document.querySelectorAll('[data-mat-buscar]').forEach((caja) => {
    const q = caja.querySelector('[data-mat-q]');
    const res = caja.querySelector('[data-mat-resultados]');
    let timer;
    let controller;
    const pedir = async () => {
        controller?.abort();
        const mio = (controller = new AbortController());
        const url = new URL(caja.dataset.endpoint, location.origin);
        url.searchParams.set('q', q.value.trim());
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
    q.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        res.querySelector('a.vincular-opcion:not([aria-disabled])')?.click(); // Enter abre el primero
    });
});

// Continuidad: contador de marcados y "marcar / desmarcar todos".
document.querySelectorAll('form[data-mat-continuidad]').forEach((form) => {
    const casillas = [...form.querySelectorAll('input[name="alumnos[]"]')];
    const n = form.querySelector('[data-mat-marcados]');
    const contar = () => n && (n.textContent = casillas.filter((c) => c.checked).length);
    form.addEventListener('change', contar);
    form.querySelector('[data-mat-todos]')?.addEventListener('click', () => {
        const marcar = casillas.some((c) => !c.checked);
        casillas.forEach((c) => (c.checked = marcar));
        contar();
    });
    contar();
});
