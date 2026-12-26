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

// Docentes por sección: elegir profesor por materia en una ventana; "Guardar asignaciones" guarda todas.
document.querySelectorAll('form[data-asig-lote]').forEach((form) => {
    const caja = document.querySelector('[data-asig-elegir]');
    const cuenta = form.querySelector('[data-asig-cuenta]');
    const guardar = form.querySelector('[data-asig-guardar]');
    const filas = [...form.querySelectorAll('[data-asig-fila]')];
    let materia = null;

    const poner = (fila, id, nombre) => {
        fila.querySelector('[data-asig-valor]').value = id;
        fila.querySelector('[data-asig-estado]').textContent = id ? `Por asignar: ${nombre}` : 'Sin profesor';
        fila.querySelector('[data-asig-abrir]').textContent = id ? 'Cambiar' : 'Asignar';
        fila.querySelector('[data-asig-estado]').classList.toggle('text-azul', !!id);
        fila.querySelector('[data-asig-estado]').classList.toggle('text-warn', !id);
    };
    const contar = () => {
        const n = filas.filter((f) => f.querySelector('[data-asig-valor]').value).length;
        if (cuenta) cuenta.textContent = n === 0 ? 'Toca «Asignar» en cada materia para elegir su profesor.' : n === 1 ? '1 materia por guardar.' : `${n} materias por guardar.`;
        if (guardar) {
            guardar.disabled = n === 0;
            guardar.textContent = n ? `Guardar asignaciones (${n})` : 'Guardar asignaciones';
        }
    };

    form.addEventListener('click', (e) => {
        const b = e.target.closest('[data-asig-abrir]');
        if (!b || !caja) return;
        materia = b.dataset.asigAbrir;
        const dlg = caja.closest('dialog');
        dlg.querySelector('.modal-sub').textContent = b.dataset.materia;
        const q = caja.querySelector('[data-asig-q]');
        q.value = '';
        caja.querySelectorAll('[data-asig-docente]').forEach((d) => (d.closest('li').hidden = false));
        caja.querySelector('[data-asig-todas]').checked = false;
    });
    caja?.querySelector('[data-asig-q]').addEventListener('input', (e) => {
        const t = e.target.value.trim().toLowerCase();
        caja.querySelectorAll('[data-asig-docente]').forEach((d) => (d.closest('li').hidden = !d.dataset.nombre.toLowerCase().includes(t)));
    });
    caja?.addEventListener('click', (e) => {
        const d = e.target.closest('[data-asig-docente]');
        const quitar = e.target.closest('[data-asig-quitar]');
        if (!d && !quitar) return;
        const id = d ? d.dataset.asigDocente : '';
        const nombre = d ? d.dataset.nombre : '';
        const todas = d && caja.querySelector('[data-asig-todas]').checked;
        filas.forEach((f) => {
            const vacia = !f.querySelector('[data-asig-valor]').value;
            if (f.dataset.asigFila === materia || (todas && vacia)) poner(f, id, nombre);
        });
        contar();
        caja.closest('dialog').querySelector('[data-modal-cerrar]')?.click();
    });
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
            fecha.value = b.dataset.fecha;
            fecha.dispatchEvent(new Event('change', { bubbles: true }));
        }
        form.querySelectorAll('.field-error').forEach((n) => n.remove());
    });
});
