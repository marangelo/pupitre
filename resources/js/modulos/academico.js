/*
 * Módulo Académico: filas editables (componentes de nota, niveles de escala), suma en vivo,
 * plan de estudio y selector de año. No hace nada si su marcado no está en la página.
 */

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

/* Selector de año (Secciones): cambia la página al elegir. */
function initAutoenvio() {
    $$('form[data-aca-autoenvio] select').forEach((sel) => sel.addEventListener('change', () => sel.form.requestSubmit()));
    // Año lectivo dentro de la barra de un listado: recarga la página con ?periodo= (sin búsqueda ni página).
    $$('select[data-ir-periodo]').forEach((sel) =>
        sel.addEventListener('change', () => {
            const url = new URL(location.href);
            url.search = '';
            url.searchParams.set('periodo', sel.value);
            location.assign(url);
        }),
    );
}

/* Filas que se agregan y quitan: [data-aca-filas] + <template data-aca-plantilla> con "__i__". */
function initFilas(root, alCambiar) {
    const lista = $('[data-aca-filas]', root);
    const plantilla = $('template[data-aca-plantilla]', root);
    const agregar = $('[data-aca-agregar]', root);
    if (!lista || !plantilla) return;

    let siguiente = Date.now();
    const pintarQuitar = () => {
        const filas = $$('[data-aca-fila]', lista);
        filas.forEach((f) => {
            const b = $('[data-aca-quitar]', f);
            if (b) b.hidden = filas.length <= 1;
        });
    };

    if (agregar) {
        agregar.hidden = false;
        agregar.addEventListener('click', () => {
            const html = plantilla.innerHTML.replaceAll('__i__', String(siguiente++));
            lista.insertAdjacentHTML('beforeend', html);
            const nueva = lista.lastElementChild;
            $('input:not([type=hidden])', nueva)?.focus();
            pintarQuitar();
            alCambiar?.();
        });
    }

    lista.addEventListener('click', (e) => {
        const b = e.target.closest('[data-aca-quitar]');
        if (!b) return;
        b.closest('[data-aca-fila]')?.remove();
        pintarQuitar();
        alCambiar?.();
    });
    lista.addEventListener('input', () => alCambiar?.());
    pintarQuitar();
}

/* Componentes de nota: suma de porcentajes en vivo (deben sumar 100). */
function initComponentes() {
    $$('[data-aca-componentes]').forEach((root) => {
        const salida = $('[data-aca-suma]', root);
        const pintar = () => {
            if (!salida) return;
            const suma = $$('[data-aca-porcentaje]', root).reduce((t, i) => t + (Number(i.value) || 0), 0);
            const s = Math.round(suma * 100) / 100;
            const ok = Math.abs(s - 100) < 0.001;
            salida.textContent = ok ? 'Suman 100 ✓' : `Suman ${s.toLocaleString('es')} · deben sumar 100`;
            salida.classList.toggle('is-ok', ok);
            salida.classList.toggle('is-bad', !ok);
        };
        initFilas(root, pintar);
        pintar();
    });
}

/* Niveles de escala: avisa en vivo si quedan huecos o cruces de 0 a 100. */
function initEscala() {
    $$('form[data-aca-escala]').forEach((root) => {
        const salida = $('[data-aca-cobertura]', root);
        const pintar = () => {
            if (!salida) return;
            const rangos = $$('[data-aca-fila]', root)
                .map((f) => [$('[data-aca-min]', f)?.value, $('[data-aca-max]', f)?.value])
                .filter(([a, b]) => a !== '' && b !== '')
                .map(([a, b]) => [Number(a), Number(b)])
                .sort((x, y) => x[0] - y[0]);
            let problema = '';
            if (!rangos.length) problema = 'Agrega los niveles';
            else if (rangos[0][0] > 0) problema = `Falta de 0 a ${rangos[0][0] - 1}`;
            for (let i = 1; !problema && i < rangos.length; i++) {
                if (rangos[i][0] <= rangos[i - 1][1]) problema = `Se cruzan en ${rangos[i][0]}`;
                else if (rangos[i][0] > rangos[i - 1][1] + 1) problema = `Hueco de ${rangos[i - 1][1] + 1} a ${rangos[i][0] - 1}`;
            }
            const max = rangos.length ? Math.max(...rangos.map((r) => r[1])) : 100;
            if (!problema && max < 100) problema = `Falta de ${max + 1} a 100`;
            salida.textContent = problema || 'Cubre de 0 a 100 ✓';
            salida.classList.toggle('is-ok', !problema);
            salida.classList.toggle('is-bad', !!problema);
        };
        initFilas(root, pintar);
        pintar();
    });
}

/* Plan de estudio: marcar/quitar todas y contador. */
function initPlan() {
    const form = $('form[data-aca-plan]');
    if (!form) return;
    const casillas = $$('input[type=checkbox][name="materias[]"]', form);
    const contador = $('[data-aca-plan-contador] .num');
    const pintar = () => {
        if (contador) contador.textContent = String(casillas.filter((c) => c.checked).length);
    };
    $$('[data-aca-marcar]', form).forEach((b) => {
        b.hidden = false;
        b.addEventListener('click', () => {
            casillas.forEach((c) => (c.checked = b.dataset.acaMarcar === '1'));
            pintar();
        });
    });
    form.addEventListener('change', pintar);
}

initAutoenvio();
initComponentes();
initEscala();
initPlan();

/**
 * Abrir año: estado de cada sección (sigue / cambia / sin guía / repetido), resumen arriba y al pie,
 * y los títulos de "Lo demás se copia" según lo marcado.
 */
function initAbrirAnio() {
    const form = document.querySelector('[data-abrir-anio]');
    if (!form) return;
    const filas = [...form.querySelectorAll('[data-abrir-fila]')];
    const nombre = form.querySelector('[name=nombre]');
    const plural = (n, uno, varios) => `${n} ${n === 1 ? uno : varios}`;

    const pintar = () => {
        const usados = {};
        filas.forEach((f) => {
            const v = f.querySelector('[data-abrir-guia]').value;
            if (v) usados[v] = (usados[v] || 0) + 1;
        });
        let cambian = 0;
        let vacias = 0;
        let repetidos = 0;
        filas.forEach((f) => {
            const sel = f.querySelector('[data-abrir-guia]');
            const nota = f.querySelector('[data-abrir-nota]');
            const original = f.dataset.original || '';
            let estado = 'sigue';
            let texto = original ? 'Sigue igual' : '';
            if (!sel.value) {
                estado = 'vacia';
                texto = 'Sin guía: puedes ponerlo después';
                vacias++;
            } else if (sel.value !== original) {
                estado = 'cambia';
                texto = f.dataset.antes ? `Antes: ${f.dataset.antes}` : 'Guía nuevo';
                cambian++;
            }
            if (sel.value && usados[sel.value] > 1) {
                estado = 'repetido';
                texto = 'También es guía de otra sección';
                repetidos++;
            }
            f.dataset.estado = estado;
            nota.textContent = texto;
        });

        const partes = [];
        partes.push(cambian ? plural(cambian, 'cambia', 'cambian') : 'Todos siguen igual');
        if (vacias) partes.push(plural(vacias, 'sin guía', 'sin guía'));
        if (repetidos) partes.push('hay guías repetidos');
        form.querySelector('[data-abrir-resumen]').textContent = partes.join(' · ');

        // Actividades marcadas.
        const acts = [...form.querySelectorAll('[name="actividades[]"]:checked')].map((c) => c.dataset.nombre);
        const actTitulo = form.querySelector('[data-abrir-act-titulo]');
        if (actTitulo) actTitulo.textContent = acts.length ? acts.join(', ') : 'Ninguna actividad';
        form.querySelector('[data-abrir-actividades] [aria-hidden]')?.classList.toggle('abrir-check-no', !acts.length);

        // Opciones desmarcadas: se tachan.
        form.querySelectorAll('[data-abrir-opcion]').forEach((d) => {
            const caja = d.querySelector('input[type=checkbox]');
            d.classList.toggle('abrir-item-no', !caja.checked);
            d.querySelector('[data-abrir-check]').textContent = caja.checked ? '✓' : '–';
        });

        const guias = filas.length - vacias;
        form.querySelector('[data-abrir-pie]').textContent = `Se crea ${nombre?.value.trim() || 'el año'} con ${filas.length} secciones y ${plural(guias, 'guía', 'guías')}.`;
    };

    form.addEventListener('change', pintar);
    nombre?.addEventListener('input', () => {
        const v = nombre.value.trim() || 'año nuevo';
        form.querySelectorAll('[data-abrir-nombre]').forEach((el) => (el.textContent = v));
        form.dataset.swalConfirm = `¿Abrir ${v}?`;
        pintar();
    });
    pintar();
}

initAbrirAnio();
