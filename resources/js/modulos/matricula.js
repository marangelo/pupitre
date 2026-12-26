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

// Docentes por sección: marcar materias (o el "Asignar" de una fila) y elegir el profesor en la ventana.
document.querySelectorAll('form[data-asig-lote]').forEach((form) => {
    const todas = form.querySelector('[data-asig-todas]');
    const casillas = [...form.querySelectorAll('[data-asig-materia]')];
    const cuenta = form.querySelector('[data-asig-cuenta]');
    const varias = form.querySelector('[data-asig-varias]');
    const solo = form.querySelector('[data-asig-solo]');
    const sub = form.querySelector('#asig-elegir .modal-sub');
    const total = casillas.length;

    const contar = () => {
        const n = casillas.filter((c) => c.checked).length;
        if (cuenta) cuenta.textContent = n === 0 ? `Seleccionar todas (${total} sin profesor)` : n === 1 ? '1 materia seleccionada' : `${n} materias seleccionadas`;
        if (varias) {
            varias.disabled = n === 0;
            varias.textContent = n ? `Asignar profesor (${n})` : 'Asignar profesor';
        }
        if (todas) {
            todas.checked = n === total && total > 0;
            todas.indeterminate = n > 0 && n < total;
        }
    };
    todas?.addEventListener('change', () => {
        casillas.forEach((c) => (c.checked = todas.checked));
        contar();
    });
    form.addEventListener('change', (e) => e.target.matches('[data-asig-materia]') && contar());

    form.addEventListener('click', (e) => {
        const una = e.target.closest('[data-asig-una]');
        if (una) {
            solo.value = una.dataset.asigUna; // solo esta materia, sin tocar lo marcado
            if (sub) sub.textContent = una.dataset.materia;
        } else if (e.target.closest('[data-asig-varias]')) {
            solo.value = '';
            const nombres = casillas.filter((c) => c.checked).map((c) => c.dataset.nombre);
            if (sub) sub.textContent = nombres.length === 1 ? nombres[0] : `${nombres.length} materias: ${nombres.slice(0, 3).join(', ')}${nombres.length > 3 ? '…' : ''}`;
        } else {
            return;
        }
        const q = form.querySelector('[data-asig-q]');
        if (q) {
            q.value = '';
            form.querySelectorAll('.asig-docentes li').forEach((li) => (li.hidden = false));
        }
    });
    form.querySelector('[data-asig-q]')?.addEventListener('input', (e) => {
        const t = e.target.value.trim().toLowerCase();
        form.querySelectorAll('.asig-docentes [data-nombre]').forEach((b) => (b.closest('li').hidden = !b.dataset.nombre.toLowerCase().includes(t)));
    });
    form.querySelector('[data-asig-q]')?.addEventListener('keydown', (e) => e.key === 'Enter' && e.preventDefault());
    contar();
});
// Cambiar profesor (relevo): la fila trae la ruta, la materia y la fecha sugerida.
document.querySelectorAll('form[data-asig-relevo-form]').forEach((form) => {
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-asig-relevo]');
        if (!b) return;
        form.action = b.dataset.accion;
        form.querySelector('[data-ar-accion]').value = b.dataset.accion;
        form.querySelector('[data-ar-titulo]').value = b.dataset.materia;
        form.closest('dialog').querySelector('.modal-sub').textContent = b.dataset.materia;
        const sel = form.elements.docente_id;
        sel.value = '';
        [...sel.options].forEach((o) => (o.disabled = o.value !== '' && o.value === b.dataset.actual));
        form.elements.motivo.value = '';
        const fecha = form.querySelector('input[name="fecha"]');
        if (fecha) {
            fecha.value = b.dataset.sugerida;
            fecha.dispatchEvent(new Event('change', { bubbles: true }));
        }
        form.querySelectorAll('.field-error').forEach((n) => n.remove());
    });
});

// Cerrar asignación o guía: la fila trae la ruta, el título y el último día sugerido.
document.querySelectorAll('form[data-asig-cerrar-form]').forEach((form) => {
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-asig-cerrar]');
        if (!b) return;
        form.action = b.dataset.accion;
        form.querySelector('[data-ac-accion]').value = b.dataset.accion;
        form.querySelector('[data-ac-titulo]').value = b.dataset.titulo;
        form.closest('dialog').querySelector('.modal-sub').textContent = b.dataset.titulo;
        form.querySelector('[data-ac-texto]').textContent = `Termina sin reemplazo: desde el día siguiente ${b.dataset.que.toLowerCase()} queda sin profesor. Si alguien lo reemplaza, usa «Cambiar».`;
        form.elements.motivo_fin.value = '';
        const fecha = form.querySelector('input[name="fecha_fin"]');
        if (fecha) {
            fecha.value = b.dataset.sugerida;
            fecha.dispatchEvent(new Event('change', { bubbles: true }));
        }
        form.querySelectorAll('.field-error').forEach((n) => n.remove());
    });
});