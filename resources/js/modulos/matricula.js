/*
 * Módulo Matrícula: selectores que recargan la página, campo "colegio de procedencia"
 * solo en traslados y marcar/desmarcar alumnos en "Pasar a continuidad".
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

// Colegio de procedencia: visible solo en un traslado (o si ya tiene valor / error).
document.querySelectorAll('form[data-mat-form]').forEach((form) => {
    const tipo = form.querySelector('[data-mat-tipo]');
    const caja = form.querySelector('[data-mat-procedencia]');
    if (!tipo || !caja) return;
    const input = caja.querySelector('input');
    const sync = () => {
        const traslado = tipo.value === 'traslado';
        caja.hidden = !traslado && !input.value && !input.matches('[aria-invalid]');
        input.required = traslado;
    };
    tipo.addEventListener('change', () => {
        sync();
        if (tipo.value === 'traslado') input.focus();
    });
    sync();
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
