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
 * Abrir año: asistente de 6 pasos en un solo formulario. Cambia de panel sin ir al servidor, marca
 * el estado de cada sección en "Guías" y arma el resumen de "Revisar" con lo elegido.
 */
function initAbrirAnio() {
    const form = document.querySelector('[data-abrir-anio]');
    if (!form) return;
    const paneles = [...form.querySelectorAll('[data-wiz-panel]')];
    const total = paneles.length;
    const filas = [...form.querySelectorAll('[data-abrir-fila]')];
    const nombre = form.querySelector('[name=nombre]');
    const atras = form.querySelector('[data-wiz-atras]');
    const siguiente = form.querySelector('[data-wiz-siguiente]');
    const abrir = form.querySelector('[data-wiz-abrir]');
    const plural = (n, uno, varios) => `${n} ${n === 1 ? uno : varios}`;
    const fmt = new Intl.DateTimeFormat('es', { day: 'numeric', month: 'short', year: 'numeric' });
    const fecha = (name) => {
        const v = form.querySelector(`input[type=hidden][name="${name}"]`)?.value;
        return v ? fmt.format(new Date(`${v}T12:00:00`)) : '—';
    };
    const marcado = (name) => form.querySelector(`input[type=checkbox][name="${name}"]`)?.checked ?? false;
    const etiqueta = (name) => form.querySelector(`input[type=checkbox][name="${name}"]`)?.closest('label')?.querySelector('strong')?.textContent.trim() ?? '';
    let paso = 1;

    // ---------- Clases: una casilla por materia y "Todas" ----------
    const materiasCasillas = [...form.querySelectorAll('.wiz-materia-check')];
    const todas = form.querySelector('[data-wiz-todas]');
    const materias = () => {
        const activas = materiasCasillas.filter((c) => !c.disabled);
        const marcadas = activas.filter((c) => c.checked);
        const clases = marcadas.reduce((t, c) => t + Number(c.dataset.clases), 0);
        if (todas) {
            todas.checked = marcadas.length > 0 && marcadas.length === activas.length;
            todas.indeterminate = marcadas.length > 0 && marcadas.length < activas.length;
        }
        const estado = form.querySelector('[data-wiz-clases-estado]');
        if (estado) estado.textContent = `${marcadas.length} de ${activas.length} materias · ${plural(clases, 'clase', 'clases')}`;
        return { marcadas: marcadas.length, clases };
    };
    todas?.addEventListener('change', () => {
        materiasCasillas.forEach((c) => {
            if (!c.disabled) c.checked = todas.checked;
        });
    });

    // ---------- Guías ----------
    const guias = () => {
        const usados = {};
        filas.forEach((f) => {
            const v = f.querySelector('[data-abrir-guia]').value;
            if (v) usados[v] = (usados[v] || 0) + 1;
        });
        const r = { cambian: 0, vacias: 0, repetidos: 0, cambios: [] };
        filas.forEach((f) => {
            const sel = f.querySelector('[data-abrir-guia]');
            const original = f.dataset.original || '';
            let estado = 'sigue';
            let texto = original ? 'Sigue igual' : '';
            if (!sel.value) {
                estado = 'vacia';
                texto = 'Sin guía: puedes ponerlo después';
                r.vacias++;
            } else if (sel.value !== original) {
                estado = 'cambia';
                texto = f.dataset.antes ? `Antes: ${f.dataset.antes}` : 'Guía nuevo';
                r.cambian++;
                r.cambios.push(`${f.querySelector('label').textContent.trim()}: ${sel.selectedOptions[0].textContent.trim()}`);
            }
            if (sel.value && usados[sel.value] > 1) {
                estado = 'repetido';
                texto = 'También es guía de otra sección';
                r.repetidos++;
            }
            f.dataset.estado = estado;
            f.querySelector('[data-abrir-nota]').textContent = texto;
        });
        const partes = [r.cambian ? plural(r.cambian, 'cambia', 'cambian') : 'Todos siguen igual'];
        if (r.vacias) partes.push(`${r.vacias} sin guía`);
        if (r.repetidos) partes.push('hay guías repetidos');
        form.querySelector('[data-abrir-resumen]').textContent = partes.join(' · ');
        return r;
    };

    // ---------- Revisar ----------
    const revisar = (r) => {
        const fila = (clave, titulo, detalle, activo = true) => {
            const li = form.querySelector(`[data-revisar="${clave}"]`);
            li.querySelector('[data-revisar-titulo]').textContent = titulo;
            li.querySelector('[data-revisar-detalle]').textContent = detalle;
            li.querySelector('[data-revisar-check]').textContent = activo ? '✓' : '–';
            li.classList.toggle('abrir-item-no', !activo);
        };
        const anio = nombre.value.trim() || 'Año nuevo';
        fila('anio', `Año ${anio}`, `${fecha('cortes[1][fecha_inicio]')} al ${fecha('cortes[4][fecha_fin]')} · 2 semestres y 4 cortes`);
        const conGuia = filas.length - r.vacias;
        fila('guias', `${plural(conGuia, 'guía', 'guías')} de ${filas.length} secciones`,
            [r.cambian ? (r.cambian <= 4 ? `Cambian ${r.cambios.join(' · ')}` : plural(r.cambian, 'cambia', 'cambian')) : 'Todos siguen igual', r.vacias ? `${r.vacias} sin guía` : '', r.repetidos ? 'hay guías repetidos' : ''].filter(Boolean).join(' · '));
        const m = materias();
        const quitadas = materiasCasillas.filter((c) => !c.checked && !c.disabled).map((c) => c.closest('li').querySelector('.wiz-materia-nombre').textContent.trim());
        fila('clases', m.marcadas ? `${plural(m.clases, 'clase', 'clases')} de ${plural(m.marcadas, 'materia', 'materias')}` : 'No se copia ninguna clase',
            !m.marcadas ? 'Se asignan después en Docentes por sección'
                : quitadas.length ? `Sin copiar: ${quitadas.length <= 4 ? quitadas.join(', ') : plural(quitadas.length, 'materia', 'materias')}` : 'Todas, cada profesor con sus mismas materias',
            m.marcadas > 0);
        const pasan = (etiqueta('reinscribir').match(/\d+/) || ['0'])[0];
        fila('alumnos', marcado('reinscribir') ? `${pasan} alumnos pasan de grado` : 'No se pasa a ningún alumno',
            marcado('reinscribir') ? 'Todos pasan; el último grado egresa' : 'Se matriculan después', marcado('reinscribir'));
        const liGuias = form.querySelector('[data-revisar="guias"]');
        liGuias.classList.toggle('abrir-item-aviso', r.repetidos > 0);
        if (r.repetidos) liGuias.querySelector('[data-revisar-check]').textContent = '!';
        const acts = [...form.querySelectorAll('[name="actividades[]"]:checked')].map((c) => c.dataset.nombre);
        const actsEstado = form.querySelector('[data-wiz-acts-estado]');
        if (actsEstado) actsEstado.textContent = `${acts.length} de ${form.querySelectorAll('[name="actividades[]"]').length} se repiten`;
        const precios = marcado('copiar_precios');
        const cobros = [precios ? 'Matrícula, papelería y mensualidad' : '', ...acts].filter(Boolean);
        fila('cobros', cobros.length ? cobros.join(', ') : 'No se copia ningún cobro',
            cobros.length ? 'Con los mismos precios; las actividades con la fecha corrida un año' : 'Se ponen después en Cobros del año', cobros.length > 0);
    };

    const pintar = () => revisar(guias());

    // ---------- Pasos ----------
    const errorPaso1 = () => {
        if (!nombre.value.trim()) return { el: nombre, msg: 'Escribe el nombre del año.' };
        const valores = [1, 2, 3, 4].flatMap((n) => ['fecha_inicio', 'fecha_fin'].map((k) => form.querySelector(`input[type=hidden][name="cortes[${n}][${k}]"]`)));
        const vacio = valores.find((i) => !i.value);
        if (vacio) return { el: vacio.closest('[data-fecha]')?.querySelector('[data-fecha-texto]'), msg: `Falta la fecha: ${vacio.dataset.etiqueta || 'corte'} de un corte.` };
        for (let i = 1; i < valores.length; i++) {
            if (valores[i].value <= valores[i - 1].value && !(i % 2 === 1 && valores[i].value === valores[i - 1].value)) {
                return { el: valores[i].closest('[data-fecha]')?.querySelector('[data-fecha-texto]'), msg: 'Las fechas de los cortes deben ir en orden, sin cruzarse.' };
            }
        }
        return null;
    };
    const avisoPaso1 = (() => {
        const p = document.createElement('p');
        p.className = 'field-error mt-3';
        p.hidden = true;
        p.setAttribute('role', 'alert');
        paneles[0].appendChild(p);
        return p;
    })();

    const ir = (n, enfocar = true) => {
        n = Math.max(1, Math.min(total, n));
        if (n > 1 && paso === 1) {
            const e = errorPaso1();
            avisoPaso1.hidden = !e;
            avisoPaso1.textContent = e?.msg ?? '';
            if (e) {
                e.el?.focus();
                return;
            }
        }
        const dir = n >= paso ? 'adelante' : 'atras';
        paso = n;
        paneles.forEach((p, i) => {
            const activo = i + 1 === n;
            p.hidden = !activo;
            p.classList.remove('wiz-adelante', 'wiz-atras');
            if (activo && enfocar) {
                void p.offsetWidth;
                p.classList.add(`wiz-${dir}`);
            }
        });
        form.querySelectorAll('.wiz-paso').forEach((b) => {
            const k = Number(b.dataset.wizIr);
            b.dataset.estado = k < n ? 'hecho' : k === n ? 'actual' : 'pendiente';
            if (k === n) b.setAttribute('aria-current', 'step');
            else b.removeAttribute('aria-current');
        });
        form.querySelector('[data-wiz-barra]').style.transform = `scaleX(${(n - 1) / (total - 1)})`;
        atras.hidden = n === 1;
        siguiente.hidden = n === total;
        abrir.hidden = n !== total;
        const titulos = [...form.querySelectorAll('.wiz-paso-txt')].map((t) => t.textContent);
        form.querySelector('[data-wiz-donde]').textContent = n < total ? `Paso ${n} de ${total} · Sigue: ${titulos[n]}` : 'Todo listo para abrir';
        if (n === total) pintar();
        if (enfocar) {
            const h = paneles[n - 1].querySelector('h2');
            h.setAttribute('tabindex', '-1');
            h.focus({ preventScroll: true });
            form.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
        }
    };

    form.addEventListener('click', (e) => {
        const b = e.target.closest('[data-wiz-ir]');
        if (b) ir(Number(b.dataset.wizIr));
    });
    siguiente.addEventListener('click', () => ir(paso + 1));
    atras.addEventListener('click', () => ir(paso - 1));
    // Enter en un campo avanza; solo se envía desde "Revisar".
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('input:not([type=checkbox])') && paso < total) {
            e.preventDefault();
            ir(paso + 1);
        }
    });
    form.addEventListener('submit', (e) => {
        if (paso < total) {
            e.preventDefault();
            ir(total);
        }
    });
    form.addEventListener('change', pintar);
    nombre.addEventListener('input', () => {
        const v = nombre.value.trim() || 'año nuevo';
        form.querySelectorAll('[data-abrir-nombre]').forEach((el) => (el.textContent = v));
        avisoPaso1.hidden = true;
    });

    pintar();
    ir(Number(form.dataset.pasoInicial) || 1, false);
}

initAbrirAnio();
