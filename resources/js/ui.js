/*
 * ACM — utilidades y componentes de interfaz (heredados del Cotizador, sin dependencias
 * salvo SweetAlert2, que se descarga bajo demanda).
 *
 * Las páginas importan lo que necesitan:
 *   import { toast, postJson, crearCalendario } from './ui.js';
 */

export const $ = (sel, root = document) => root.querySelector(sel);
export const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

export const CSRF = $('meta[name="csrf-token"]')?.content;
const CURRENCY = $('meta[name="currency"]')?.content ?? '$';
export const money = (n) =>
    CURRENCY + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
export const escapar = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

/* POST con JSON y CSRF. Devuelve { res, data }. */
export async function postJson(url, body) {
    const res = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': CSRF,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });
    return { res, data: await res.json() };
}

/* ---------- SweetAlert2 (todas las alertas, avisos y confirmaciones) ---------- */
// Se carga bajo demanda: la primera alerta lo descarga; las páginas sin alertas no lo cargan.
export async function swal() {
    const [{ default: Swal }] = await Promise.all([import('sweetalert2'), import('sweetalert2/dist/sweetalert2.min.css')]);
    return Swal.mixin({
        buttonsStyling: false,
        reverseButtons: true,
        iconColor: 'var(--color-azul)', // sigue al tema
        customClass: {
            popup: 'swal-acm',
            confirmButton: 'swal-confirmar',
            cancelButton: 'swal-cancelar',
            actions: 'swal-acciones',
        },
    });
}

/* ---------- Avisos: todos con SweetAlert2 ----------
 * toast(mensaje, icono): aviso breve arriba a la derecha (no bloquea).
 * icono: 'error' (no se guardó / sin conexión), 'warning' (revisa algo), 'success', 'info'.
 */
export const COLOR_ICONO = {
    error: 'var(--color-danger)',
    warning: 'var(--color-warn)',
    success: 'var(--color-ok)',
    info: 'var(--color-azul)',
    question: 'var(--color-azul)',
};
export async function toast(message, icono = 'info') {
    if (!message) return;
    const Swal = await swal();
    Swal.fire({
        // Con un <dialog> modal abierto, dentro de él (si no, queda detrás del modal).
        target: document.querySelector('dialog[open]') ?? 'body',
        toast: true,
        position: 'top-end',
        icon: icono,
        iconColor: COLOR_ICONO[icono] ?? COLOR_ICONO.info,
        title: message,
        showConfirmButton: false,
        timer: icono === 'error' ? 4500 : 3000,
        timerProgressBar: true,
        customClass: { popup: 'swal-toast' },
        didOpen: (el) => {
            el.addEventListener('mouseenter', Swal.stopTimer);
            el.addEventListener('mouseleave', Swal.resumeTimer);
        },
    });
}

/* Háptica breve solo en momentos con significado (límite alcanzado, error). */
export const haptic = () => navigator.vibrate?.(12);

/* ---------- Borde de desplazamiento de la barra superior ---------- */
export function initScrollEdge() {
    const bar = $('[data-scroll-edge]');
    if (!bar) return;
    let ticking = false;
    const update = () => {
        bar.classList.toggle('is-scrolled', window.scrollY > 72); // cuando el título grande ya no se ve
        ticking = false;
    };
    addEventListener(
        'scroll',
        () => {
            if (!ticking) requestAnimationFrame(update), (ticking = true);
        },
        { passive: true },
    );
    update();
}

/* ---------- Shell: menú lateral (cajón en < lg, colapsable en lg+) ---------- */
export function initShell() {
    const shell = $('#appShell');
    // Puede haber varios botones: el de la barra superior y "Menú" de la barra inferior (teléfono).
    const toggles = $$('[data-side-toggle]');
    if (!shell || !toggles.length) return;
    const desktop = matchMedia('(min-width: 1024px)');
    const cerrar = () => {
        shell.classList.remove('side-open');
        sync();
    };
    function sync() {
        const abierto = desktop.matches ? !shell.classList.contains('side-collapsed') : shell.classList.contains('side-open');
        toggles.forEach((t) => t.setAttribute('aria-expanded', String(abierto)));
    }
    const alternar = () => {
        if (desktop.matches) {
            const colapsado = shell.classList.toggle('side-collapsed');
            try {
                localStorage.setItem('acmSideCollapsed', colapsado ? '1' : '0');
            } catch {}
        } else {
            shell.classList.toggle('side-open');
        }
        sync();
    };
    toggles.forEach((t) => t.addEventListener('click', alternar));
    $('[data-side-close]')?.addEventListener('click', cerrar);
    addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && shell.classList.contains('side-open')) cerrar();
    });
    desktop.addEventListener('change', cerrar);
    sync();
}

/* ---------- Listado genérico (buscador + filtros + paginación con fetch) ----------
 * <div data-listado data-endpoint="/ruta">
 *   input[name=q] · [data-clear] · [data-filtro="valor"] · select[name=per]
 *   <div data-results> … [data-page="n"] … [data-contadores data-todos="3" …] </div>
 * </div>
 * Params: q, f, per, page. Emite 'listado:render' ({detail: {root}}) tras cada render.
 * Con data-listado-lazy el primer render también se pide por fetch.
 */
export function initListado() {
    $$('[data-listado]').forEach((root) => {
        const results = $('[data-results]', root);
        const input = $('input[name="q"]', root);
        const clear = $('[data-clear]', root);
        const per = $('select[name="per"]', root);
        const filtros = $$('[data-filtro]', root);
        if (!results || !root.dataset.endpoint) return;

        // Dentro de un modal (data-listado-sin-url) no se lee ni se toca la URL de la página.
        const sinUrl = 'listadoSinUrl' in root.dataset;
        const url0 = sinUrl ? new URLSearchParams() : new URL(location.href).searchParams;
        const defF = filtros[0]?.dataset.filtro ?? '';
        const defPer = per ? (per.querySelector('option[selected]') ?? per.options[0])?.value : '';
        const state = {
            q: input?.value.trim() || url0.get('q') || '',
            f: url0.get('f') || filtros.find((b) => b.classList.contains('on'))?.dataset.filtro || defF,
            per: url0.get('per') || per?.value || '',
            page: Math.max(1, Number(url0.get('page')) || 1),
            o: url0.get('o') || '', // columna ordenada (encabezados [data-orden])
            d: url0.get('d') === 'desc' ? 'desc' : 'asc',
        };
        let controller;
        let timer;
        const set = (u, k, v) => (v !== '' && v != null ? u.searchParams.set(k, v) : u.searchParams.delete(k));

        const pintarControles = () => {
            if (input && input.value.trim() !== state.q) input.value = state.q;
            if (clear) clear.hidden = state.q === '';
            if (per && state.per) per.value = state.per;
            filtros.forEach((b) => {
                const on = b.dataset.filtro === state.f;
                b.classList.toggle('on', on);
                b.setAttribute('aria-pressed', String(on));
            });
        };

        const contadores = () => {
            const c = $('[data-contadores]', results);
            if (!c) return;
            Object.entries(c.dataset).forEach(([k, v]) => {
                $$(`[data-seg-n="${k}"]`, root).forEach((el) => (el.textContent = Number(v).toLocaleString('en-US')));
            });
        };

        async function run({ pushUrl = true } = {}) {
            controller?.abort();
            const mio = (controller = new AbortController());
            const url = new URL(root.dataset.endpoint, location.origin);
            set(url, 'q', state.q);
            set(url, 'f', state.f);
            set(url, 'per', state.per);
            set(url, 'page', state.page);
            set(url, 'o', state.o);
            set(url, 'd', state.o ? state.d : '');

            if (pushUrl && !sinUrl) {
                const page = new URL(location.href);
                set(page, 'q', state.q);
                set(page, 'f', state.f !== defF ? state.f : '');
                set(page, 'per', state.per && state.per !== defPer ? state.per : '');
                set(page, 'page', state.page > 1 ? state.page : '');
                set(page, 'o', state.o);
                set(page, 'd', state.o && state.d === 'desc' ? 'desc' : '');
                history.replaceState(null, '', page);
            }

            results.setAttribute('aria-busy', 'true');
            try {
                const res = await fetch(url, {
                    signal: mio.signal,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                results.innerHTML = await res.text();
                contadores();
                document.dispatchEvent(new CustomEvent('listado:render', { detail: { root } }));
            } catch (e) {
                if (e.name !== 'AbortError') toast('No se pudo cargar. Revisa tu conexión.', 'error');
            } finally {
                if (controller === mio) results.setAttribute('aria-busy', 'false');
            }
        }

        input?.addEventListener('input', () => {
            state.q = input.value.trim();
            state.page = 1;
            if (clear) clear.hidden = input.value === '';
            clearTimeout(timer);
            timer = setTimeout(run, 250); // evita una consulta por cada tecla
        });
        input?.closest('form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(timer);
            run();
        });
        clear?.addEventListener('pointerdown', (e) => {
            e.preventDefault(); // conserva el foco en el campo
            input.value = '';
            state.q = '';
            state.page = 1;
            clear.hidden = true;
            run();
        });
        filtros.forEach((b) =>
            b.addEventListener('click', () => {
                if (state.f === b.dataset.filtro) return;
                state.f = b.dataset.filtro;
                state.page = 1;
                pintarControles();
                run();
            }),
        );
        per?.addEventListener('change', () => {
            state.per = per.value;
            state.page = 1;
            run();
        });
        root.addEventListener('click', (e) => {
            // Encabezado ordenable: el servidor ordena TODO el listado, no solo la página.
            const th = e.target.closest('[data-orden]');
            if (th && root.contains(th)) {
                e.preventDefault();
                e.stopPropagation();
                const campo = th.dataset.orden;
                state.d = state.o === campo && state.d === 'asc' ? 'desc' : 'asc';
                state.o = campo;
                state.page = 1;
                run();
                return;
            }
            const p = e.target.closest('[data-page]');
            if (!p || !root.contains(p) || p.disabled) return;
            e.preventDefault();
            state.page = Math.max(1, Number(p.dataset.page) || 1);
            run();
            root.scrollIntoView({ block: 'start', behavior: 'smooth' });
        });

        pintarControles();
        // data-listado-manual: no carga sola; quien la abre llama root.listado.cargar() (p. ej. al abrir un modal).
        root.listado = { cargar: () => run({ pushUrl: false }) };
        if ('listadoLazy' in root.dataset && !('listadoManual' in root.dataset)) run({ pushUrl: false });
    });
}

/* ---------- Orden por columnas fuera de los listados ----------
 * <x-th-orden> pone [data-orden] en el encabezado. Dentro de [data-listado] lo
 * maneja initListado (servidor). Aquí, el resto:
 *  - tabla con data-orden-local: reordena las filas del tbody en el navegador
 *    (número si la celda empieza con uno —C$1,234.50, 12 CJA—; si no, texto);
 *  - si no: recarga la página con ?o=campo&d=asc|desc (sin page).
 */
const valorCelda = (td) => {
    const t = (td?.dataset.v ?? td?.textContent ?? '').replace(/\s+/g, ' ').trim();
    const m = t.replace(/,/g, '').match(/^[^\d-]{0,4}(-?\d+(?:\.\d+)?)/);
    return m ? Number(m[1]) : t;
};
export function ordenarTablas() {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-orden]');
        if (!btn || btn.closest('[data-listado]')) return;
        const th = btn.closest('th');
        const table = btn.closest('table');
        const desc = th.getAttribute('aria-sort') === 'ascending';

        if (!table.hasAttribute('data-orden-local')) {
            const url = new URL(location.href);
            url.searchParams.set('o', btn.dataset.orden);
            url.searchParams.set('d', desc ? 'desc' : 'asc');
            url.searchParams.delete('page');
            location.assign(url);
            return;
        }

        const col = [...th.parentElement.children].indexOf(th);
        $$('thead th[aria-sort]', table).forEach((x) => x.setAttribute('aria-sort', 'none'));
        th.setAttribute('aria-sort', desc ? 'descending' : 'ascending');
        const tbody = table.tBodies[0];
        const filas = [...tbody.rows];
        const vacios = (v) => v === '' || v === '—';
        filas.sort((a, b) => {
            const [x, y] = [valorCelda(a.cells[col]), valorCelda(b.cells[col])];
            if (vacios(x) !== vacios(y)) return vacios(x) ? 1 : -1; // vacíos siempre al final
            const r = typeof x === 'number' && typeof y === 'number'
                ? x - y
                : String(x).localeCompare(String(y), 'es', { numeric: true, sensitivity: 'base' });
            return desc ? -r : r;
        });
        tbody.append(...filas);
    });
}

/*
 * Panel inferior (bottom sheet) reutilizable sobre un <dialog>: abre y cierra
 * por el mismo camino, se arrastra hacia abajo para cerrar (1:1 con el dedo,
 * decide por distancia o velocidad), se cierra con Cancelar, tocando fuera o Escape.
 */
export function hoja(sheet) {
    const panel = $('[data-sheet-panel]', sheet);
    let trigger = null;
    let cerrando = false;

    function abrir(desde) {
        trigger = desde;
        cerrando = false;
        panel.style.transform = '';
        sheet.showModal();
        requestAnimationFrame(() => sheet.classList.add('is-open'));
    }

    function cerrar() {
        if (!sheet.open || cerrando) return;
        cerrando = true;
        sheet.classList.remove('is-open', 'is-dragging');
        panel.style.transform = '';
        const fin = () => {
            if (cerrando) sheet.close();
            cerrando = false;
            trigger?.focus({ preventScroll: true });
        };
        panel.addEventListener('transitionend', fin, { once: true });
        setTimeout(fin, 450); // por si no hay transición (movimiento reducido)
    }

    $('[data-sheet-cerrar]', sheet)?.addEventListener('click', cerrar);
    sheet.addEventListener('click', (e) => e.target === sheet && cerrar()); // tocar fuera
    sheet.addEventListener('cancel', (e) => {
        e.preventDefault(); // Escape: cerrar con animación
        cerrar();
    });

    let inicio = null;
    sheet.querySelectorAll('[data-sheet-grab]').forEach((zona) => {
        zona.addEventListener('pointerdown', (e) => {
            inicio = { y: e.clientY, ultY: e.clientY, ultT: e.timeStamp, vel: 0 };
            zona.setPointerCapture(e.pointerId);
            sheet.classList.add('is-dragging');
        });
        zona.addEventListener('pointermove', (e) => {
            if (!inicio) return;
            const dy = e.clientY - inicio.y;
            const dt = e.timeStamp - inicio.ultT || 1;
            inicio.vel = (e.clientY - inicio.ultY) / dt; // px/ms
            inicio.ultY = e.clientY;
            inicio.ultT = e.timeStamp;
            // Hacia arriba resiste (borde suave); hacia abajo sigue al dedo.
            panel.style.transform = `translateY(${dy > 0 ? dy : dy / 6}px)`;
        });
        const soltar = (e) => {
            if (!inicio) return;
            const dy = e.clientY - inicio.y;
            const vel = inicio.vel;
            inicio = null;
            sheet.classList.remove('is-dragging');
            if (dy > 120 || vel > 0.5) cerrar();
            else panel.style.transform = ''; // vuelve a su lugar desde donde quedó
        };
        zona.addEventListener('pointerup', soltar);
        zona.addEventListener('pointercancel', soltar);
    });

    return { abrir, cerrar };
}

/* ---------- Fechas y calendario en panel inferior (x-calendario) ---------- */
const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
// Fechas locales sin hora (evita desfases de zona horaria con new Date('YYYY-MM-DD')).
export const aFecha = (iso) => {
    const [y, m, d] = iso.split('-').map(Number);
    return new Date(y, m - 1, d);
};
export const aIso = (f) => `${f.getFullYear()}-${String(f.getMonth() + 1).padStart(2, '0')}-${String(f.getDate()).padStart(2, '0')}`;
export const fechaLarga = (f) => `${DIAS[f.getDay()]} ${f.getDate()} de ${MESES[f.getMonth()]} de ${f.getFullYear()}`;
export const sumarDias = (f, n) => new Date(f.getFullYear(), f.getMonth(), f.getDate() + n);

/*
 * Calendario reutilizable en panel inferior (componente x-calendario).
 * opciones: min/max (Date o null = sin límite), hoy, rapidos(hoy) → [[texto, Date]],
 * alElegir(iso) → Promise<boolean> (true cierra el panel), alQuitar() opcional.
 */
export function crearCalendario(sheet, { min = null, max = null, hoy, rapidos = () => [], alElegir, alQuitar = null }) {
    const h = hoja(sheet);
    const grid = $('[data-cal-grid]', sheet);
    let elegida = null;
    let vista = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
    let lim = { min, max };

    const enRango = (f) => (!lim.min || f >= lim.min) && (!lim.max || f <= lim.max);
    const mes = (f) => new Date(f.getFullYear(), f.getMonth(), 1);

    function dibujar() {
        $('[data-cal-elegida]', sheet).textContent = elegida ? fechaLarga(elegida) : 'Elige un día';
        $('[data-cal-titulo]', sheet).textContent = `${MESES[vista.getMonth()]} ${vista.getFullYear()}`;
        $('[data-cal-mes="-1"]', sheet).disabled = !!lim.min && vista <= mes(lim.min);
        $('[data-cal-mes="1"]', sheet).disabled = !!lim.max && vista >= mes(lim.max);

        // Semana de lunes a domingo.
        const encabezado = ['L', 'M', 'M', 'J', 'V', 'S', 'D']
            .map((d) => `<span class="text-label-2 pb-1 text-[12px] font-bold" aria-hidden="true">${d}</span>`)
            .join('');
        const huecos = (vista.getDay() + 6) % 7;
        const diasMes = new Date(vista.getFullYear(), vista.getMonth() + 1, 0).getDate();
        let celdas = '<span></span>'.repeat(huecos);
        for (let d = 1; d <= diasMes; d++) {
            const f = new Date(vista.getFullYear(), vista.getMonth(), d);
            const iso = aIso(f);
            const sel = elegida && iso === aIso(elegida);
            const esHoy = iso === aIso(hoy);
            celdas += `<button type="button" data-dia="${iso}" ${enRango(f) ? '' : 'disabled'} aria-pressed="${!!sel}"
                aria-label="${fechaLarga(f)}${esHoy ? ', hoy' : ''}"
                class="cal-dia pressable mx-auto grid size-11 place-items-center rounded-full text-[17px] font-semibold
                       ${!enRango(f) ? 'text-label-3 font-normal' : sel ? 'bg-azul-fondo text-white' : esHoy ? 'text-azul ring-oro ring-2' : 'text-ink'}">${d}</button>`;
        }
        grid.innerHTML = encabezado + celdas;

        $('[data-cal-rapidos]', sheet).innerHTML = rapidos(hoy)
            .filter(([, f]) => enRango(f))
            .map(([t, f]) => {
                const sel = elegida && aIso(f) === aIso(elegida);
                return `<button type="button" data-dia="${aIso(f)}" aria-pressed="${!!sel}"
                    class="pressable rounded-full px-4 py-2 text-[14px] font-bold ${sel ? 'bg-azul-fondo text-white' : 'bg-mist text-azul'}">${t}</button>`;
            })
            .join('');
    }

    sheet.querySelectorAll('[data-cal-mes]').forEach((b) =>
        b.addEventListener('click', () => {
            vista = new Date(vista.getFullYear(), vista.getMonth() + Number(b.dataset.calMes), 1);
            dibujar();
        }),
    );
    sheet.addEventListener('click', async (e) => {
        const dia = e.target.closest('[data-dia]');
        if (!dia || dia.disabled) return;
        const iso = dia.dataset.dia;
        sheet.querySelectorAll('[data-dia]').forEach((b) => (b.disabled = true));
        const ok = await alElegir(iso);
        if (ok) {
            elegida = aFecha(iso);
            h.cerrar();
        }
        dibujar();
    });
    $('[data-cal-quitar]', sheet)?.addEventListener('click', () => {
        alQuitar?.();
        h.cerrar();
    });

    return {
        /** Abre el panel con la fecha actual (iso o vacío) y, si se indica, otros límites. */
        abrir(trigger, iso, limites = {}) {
            lim = { min, max, ...limites };
            elegida = iso ? aFecha(iso) : null;
            vista = mes(elegida ?? (lim.max && hoy > lim.max ? lim.max : hoy));
            if (limites.titulo) $('[data-cal-eyebrow]', sheet).textContent = limites.titulo;
            dibujar();
            h.abrir(trigger);
            $('[aria-pressed="true"]', grid)?.focus({ preventScroll: true });
        },
    };
}

/* Filtros Desde / Hasta en un <form data-filtro-form data-hoy="Y-m-d"> con botones [data-filtro-fecha="desde|hasta"]. Al elegir, se envía. */
export function initFiltroFechas() {
    const sheet = $('[data-filtro-sheet]');
    const form = $('[data-filtro-form]');
    if (!sheet || !form) return;
    const hoy = aFecha(form.dataset.hoy);
    const input = (campo) => $(`input[name="${campo}"]`, form);
    let campo = 'desde';

    const cal = crearCalendario(sheet, {
        max: hoy,
        hoy,
        rapidos: (h) =>
            campo === 'desde'
                ? [['Hoy', h], ['Hace 7 días', sumarDias(h, -7)], ['Inicio de mes', new Date(h.getFullYear(), h.getMonth(), 1)]]
                : [['Hoy', h], ['Ayer', sumarDias(h, -1)]],
        alElegir: async (iso) => {
            input(campo).value = iso;
            form.requestSubmit();
            return true;
        },
        alQuitar: () => {
            input(campo).value = '';
            form.requestSubmit();
        },
    });

    form.addEventListener('click', (e) => {
        const b = e.target.closest('[data-filtro-fecha]');
        if (!b) return;
        campo = b.dataset.filtroFecha;
        // Desde no puede pasar de Hasta, ni Hasta ser antes de Desde.
        const otro = input(campo === 'desde' ? 'hasta' : 'desde').value;
        const limites = campo === 'desde' ? { max: otro ? aFecha(otro) : hoy } : { min: otro ? aFecha(otro) : null };
        cal.abrir(b, input(campo).value, { ...limites, titulo: campo === 'desde' ? 'Creados desde' : 'Creados hasta' });
    });
}

/* Confirmaciones con SweetAlert2 (en lugar de confirm() del navegador):
 * <form data-swal-confirm="¿Eliminar el registro?" data-swal-texto="…" data-swal-boton="Sí, eliminar" [data-swal-peligro]>
 */
export function initConfirmaciones() {
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest?.('form[data-swal-confirm]');
        if (!form || form.dataset.confirmado) return;
        e.preventDefault();
        const quien = e.submitter; // p. ej. <button name="codigo" value="03164" form="…">
        const d = form.dataset;
        const Swal = await swal();
        const r = await Swal.fire({
            target: document.querySelector('dialog[open]') ?? 'body',
            icon: 'warning',
            iconColor: COLOR_ICONO.warning,
            title: d.swalConfirm,
            text: d.swalTexto || undefined,
            showCancelButton: true,
            confirmButtonText: d.swalBoton || 'Sí, continuar',
            cancelButtonText: 'Cancelar',
            focusCancel: true,
            customClass: {
                popup: 'swal-acm',
                confirmButton: 'swalPeligro' in d ? 'swal-confirmar swal-peligro' : 'swal-confirmar',
                cancelButton: 'swal-cancelar',
                actions: 'swal-acciones',
            },
        });
        if (!r.isConfirmed) return;
        form.dataset.confirmado = '1';
        // requestSubmit conserva el name/value del botón (form.submit() lo perdería).
        quien ? form.requestSubmit(quien) : form.requestSubmit();
    });
}

/* ---------- Menú de la cuenta (arriba a la derecha) ---------- */
/** Abre/cierra el menú de la cuenta. Escape o tocar fuera lo cierran; flechas recorren las opciones. */
export function initMenuUsuario() {
    const raiz = $('[data-menu-usuario]');
    if (!raiz) return;
    const boton = $('[data-usr-boton]', raiz);
    const menu = $('[data-usr-menu]', raiz);
    const items = () => $$('[role^="menuitem"]', menu);
    let abierto = false;

    function abrir(enfocar = false) {
        abierto = true;
        menu.hidden = false;
        boton.setAttribute('aria-expanded', 'true');
        requestAnimationFrame(() => menu.classList.add('is-open'));
        if (enfocar) items()[0]?.focus();
    }
    function cerrar(devolver = false) {
        if (!abierto) return;
        abierto = false;
        boton.setAttribute('aria-expanded', 'false');
        menu.classList.remove('is-open');
        const ocultar = () => !abierto && (menu.hidden = true);
        menu.addEventListener('transitionend', ocultar, { once: true });
        setTimeout(ocultar, 280);
        if (devolver) boton.focus();
    }

    boton.addEventListener('click', () => (abierto ? cerrar() : abrir()));
    boton.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            abrir(true);
        }
    });
    menu.addEventListener('keydown', (e) => {
        const lista = items();
        const i = lista.indexOf(document.activeElement);
        if (e.key === 'Escape') {
            e.preventDefault();
            cerrar(true);
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            lista[(i + (e.key === 'ArrowDown' ? 1 : -1) + lista.length) % lista.length]?.focus();
        } else if (e.key === 'Tab') {
            cerrar();
        }
    });
    document.addEventListener('pointerdown', (e) => abierto && !raiz.contains(e.target) && cerrar());
    addEventListener('keydown', (e) => e.key === 'Escape' && abierto && cerrar(true));
}

/* ---------- Tema: sistema, claro u oscuro ---------- */
/** Botón sol/luna [data-tema-alternar] y opciones [data-tema-op] del menú de la cuenta. Se guarda en este navegador. */
export function initTema() {
    const ops = $$('[data-tema-op]');
    const botones = $$('[data-tema-alternar]');
    if (!ops.length && !botones.length) return;
    const esOscuro = () => document.documentElement.dataset.tema === 'oscuro';
    const elegir = (tema) => {
        try {
            localStorage.setItem('acmTema', tema);
        } catch {}
        window.acmAplicarTema?.(tema);
    };
    const marcar = () => {
        let actual = null;
        try {
            actual = localStorage.getItem('acmTema');
        } catch {}
        if (actual !== 'claro' && actual !== 'oscuro') actual = 'sistema';
        ops.forEach((b) => b.setAttribute('aria-checked', String(b.dataset.temaOp === actual)));
        const texto = `Cambiar a modo ${esOscuro() ? 'claro' : 'oscuro'}`;
        botones.forEach((b) => {
            b.setAttribute('aria-label', texto);
            b.title = texto;
        });
    };
    ops.forEach((b) => b.addEventListener('click', () => elegir(b.dataset.temaOp)));
    botones.forEach((b) => b.addEventListener('click', () => elegir(esOscuro() ? 'claro' : 'oscuro')));
    addEventListener('acm:tema', marcar); // lo avisa <x-tema>: aquí, en otra pestaña o al cambiar el equipo
    marcar();
}

/* ---------- Ventanas modales (<x-modal>) ---------- */
/** [data-modal-abrir="id"] abre; [data-modal-cerrar], tocar fuera o Escape cierran (con animación). */
export function initModales() {
    const cerrar = (dlg) => {
        if (!dlg?.open || dlg.classList.contains('is-closing')) return;
        dlg.classList.add('is-closing');
        const fin = () => {
            dlg.classList.remove('is-closing');
            dlg.close();
        };
        dlg.addEventListener('animationend', fin, { once: true });
        setTimeout(fin, 260); // por si no hay animación (movimiento reducido)
    };
    const abrir = (dlg) => {
        if (!dlg || dlg.open) return;
        dlg.showModal();
        $('[autofocus], input:not([type=hidden]), select', dlg)?.focus();
    };
    document.addEventListener('click', (e) => {
        const a = e.target.closest('[data-modal-abrir]');
        if (a) {
            const dlg = document.getElementById(a.dataset.modalAbrir);
            if (dlg && a.matches('a[href]')) e.preventDefault(); // el enlace queda para quien no tiene JS
            return abrir(dlg);
        }
        if (e.target.closest('[data-modal-cerrar]')) return cerrar(e.target.closest('dialog.modal'));
        if (e.target.matches?.('dialog.modal')) cerrar(e.target); // tocar el fondo
    });
    document.addEventListener('cancel', (e) => {
        if (e.target.matches?.('dialog.modal')) {
            e.preventDefault();
            cerrar(e.target);
        }
    }, true);
    $$('dialog.modal[data-abrir-al-cargar]').forEach(abrir);
}

/* ---------- Contraseñas: botón de ojo (<x-campo.clave>) ---------- */
/** Muestra u oculta la contraseña; el cursor se queda donde estaba. */
export function initClaves() {
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-clave-ver]');
        if (!b) return;
        const input = document.getElementById(b.getAttribute('aria-controls'));
        if (!input) return;
        const ver = input.type === 'password';
        const { selectionStart: ini, selectionEnd: fin } = input;
        input.type = ver ? 'text' : 'password';
        b.setAttribute('aria-pressed', String(ver));
        const texto = ver ? 'Ocultar contraseña' : 'Mostrar contraseña';
        b.setAttribute('aria-label', texto);
        b.title = texto;
        input.focus({ preventScroll: true });
        try {
            input.setSelectionRange(ini, fin);
        } catch {}
    });
    // Al enviar, vuelve a ocultarlas (que el navegador no guarde la vista en texto).
    document.addEventListener('submit', (e) => {
        e.target.querySelectorAll?.('input.clave-input[type="text"]').forEach((i) => (i.type = 'password'));
    }, true);
}
