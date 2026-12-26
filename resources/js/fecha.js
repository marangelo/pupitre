/*
 * Selector de fechas del sistema: reemplaza a <input type="date"> (componente <x-campo.fecha>).
 *
 * - Escritorio: se escribe dd/mm/aaaa (las barras se ponen solas) o se elige en un panel anclado al campo.
 * - Teléfono (puntero táctil): el campo abre una hoja inferior que se puede arrastrar para cerrar.
 * - Vistas: días → meses → años (tocar el título), para llegar rápido a una fecha de nacimiento.
 * - Teclado: flechas (día/semana), Inicio/Fin (semana), RePág/AvPág (mes; con Mayús, año), Intro, Escape.
 * - El valor real va en un input oculto (Y-m-d) que dispara `input` y `change`, como el input nativo.
 * Un solo panel para toda la página; se crea al primer uso.
 */
import { aFecha, aIso, fechaLarga, haptic } from './ui.js';

const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
const MESES_CORTO = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const SEMANA = ['L', 'M', 'M', 'J', 'V', 'S', 'D'];
const SEMANA_LARGA = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];

const tactil = matchMedia('(pointer: coarse)');
const mayus = (t) => t.charAt(0).toUpperCase() + t.slice(1);
const mismoDia = (a, b) => a && b && aIso(a) === aIso(b);
const hoyLocal = () => {
    const h = new Date();
    return new Date(h.getFullYear(), h.getMonth(), h.getDate());
};

/** dd/mm/aaaa → Date (null si no es una fecha real). */
function leer(texto) {
    const m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(texto.trim());
    if (!m) return null;
    const f = new Date(+m[3], +m[2] - 1, +m[1]);
    return f.getDate() === +m[1] && f.getMonth() === +m[2] - 1 ? f : null;
}
const escribir = (f) => (f ? `${String(f.getDate()).padStart(2, '0')}/${String(f.getMonth() + 1).padStart(2, '0')}/${f.getFullYear()}` : '');

/** Pone las barras mientras se escribe: 25122026 → 25/12/2026. */
function enmascarar(texto) {
    const d = texto.replace(/\D/g, '').slice(0, 8);
    return [d.slice(0, 2), d.slice(2, 4), d.slice(4)].filter(Boolean).join('/');
}

/* ---------------- Campo ---------------- */

class CampoFecha {
    constructor(raiz) {
        this.raiz = raiz;
        this.texto = raiz.querySelector('[data-fecha-texto]');
        this.valor = raiz.querySelector('[data-fecha-valor]');
        this.boton = raiz.querySelector('[data-fecha-abrir]');
        this.control = raiz.querySelector('.fecha-control');
        this.min = this.valor.dataset.min ? aFecha(this.valor.dataset.min) : null;
        this.max = this.valor.dataset.max ? aFecha(this.valor.dataset.max) : null;
        this.opcional = 'fechaOpcional' in this.valor.dataset || this.valor.hasAttribute('data-opcional');
        this.etiqueta = this.valor.dataset.etiqueta || 'Fecha';

        this.ajustarModo();
        tactil.addEventListener('change', () => this.ajustarModo());

        this.boton.addEventListener('click', () => selector.alternar(this));
        // En teléfono el campo es de solo lectura: tocarlo abre la hoja.
        this.texto.addEventListener('click', () => tactil.matches && selector.abrir(this));
        this.texto.addEventListener('input', () => this.alEscribir());
        this.texto.addEventListener('blur', () => this.validar(true));
        this.texto.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown' || (e.altKey && e.key === 'ArrowDown')) {
                e.preventDefault();
                selector.abrir(this, true);
            } else if (e.key === 'Escape' && selector.campo === this) {
                selector.cerrar();
            }
        });
        // Si otro script cambia el valor (y dispara change), el texto lo sigue.
        this.valor.addEventListener('change', () => {
            const t = escribir(this.fecha());
            if (this.texto.value !== t) this.texto.value = t;
        });
        // Si el formulario se reinicia, el texto vuelve al valor original.
        this.valor.form?.addEventListener('reset', () => setTimeout(() => (this.texto.value = escribir(this.fecha())), 0));
    }

    ajustarModo() {
        this.texto.readOnly = tactil.matches;
        this.texto.inputMode = tactil.matches ? 'none' : 'numeric';
    }

    fecha() {
        return this.valor.value ? aFecha(this.valor.value) : null;
    }

    enRango(f) {
        return (!this.min || f >= this.min) && (!this.max || f <= this.max);
    }

    /** Fija la fecha (o la quita con null) y avisa como un input nativo. */
    poner(f) {
        const iso = f ? aIso(f) : '';
        this.texto.value = escribir(f);
        this.texto.setCustomValidity('');
        this.texto.removeAttribute('aria-invalid');
        if (this.valor.value === iso) return;
        this.valor.value = iso;
        this.valor.dispatchEvent(new Event('input', { bubbles: true }));
        this.valor.dispatchEvent(new Event('change', { bubbles: true }));
    }

    alEscribir() {
        const antes = this.texto.value;
        const pos = this.texto.selectionStart;
        const nuevo = enmascarar(antes);
        if (nuevo !== antes) {
            this.texto.value = nuevo;
            const corr = pos + (nuevo.length - antes.length);
            this.texto.setSelectionRange(corr, corr);
        }
        if (nuevo.length === 10 || nuevo === '') this.validar(false);
        if (selector.campo === this) selector.verFecha(leer(nuevo));
    }

    /** Revisa lo escrito. Con `final` (al salir del campo) marca los textos incompletos. */
    validar(final) {
        const t = this.texto.value.trim();
        if (t === '') {
            this.poner(null);
            return;
        }
        const f = leer(t);
        let error = '';
        if (!f) error = t.length < 10 && !final ? '' : 'Escribe una fecha válida: dd/mm/aaaa.';
        else if (this.min && f < this.min) error = `La fecha no puede ser antes del ${escribir(this.min)}.`;
        else if (this.max && f > this.max) error = `La fecha no puede ser después del ${escribir(this.max)}.`;

        this.texto.setCustomValidity(error);
        if (error) {
            this.texto.setAttribute('aria-invalid', 'true');
            if (final) this.texto.reportValidity();
        } else if (f) {
            this.poner(f);
        }
    }
}

/* ---------------- Panel (uno por página) ---------------- */

const selector = {
    el: null,
    velo: null,
    campo: null,
    vista: 'dias',
    mes: null, // primer día del mes visible
    foco: null, // día con el foco del teclado
    anioBase: 0, // primer año de la página de años

    crear() {
        if (this.el) return;
        this.velo = Object.assign(document.createElement('div'), { className: 'dp-velo' });
        this.el = document.createElement('div');
        this.el.className = 'dp';
        this.el.setAttribute('role', 'dialog');
        this.el.setAttribute('aria-modal', 'false');
        this.el.hidden = true;
        this.el.innerHTML = `
            <div class="dp-agarre" data-dp-agarre aria-hidden="true"><span></span></div>
            <div class="dp-cab" data-dp-agarre>
                <p class="dp-etiqueta" data-dp-etiqueta></p>
                <p class="dp-elegida" data-dp-elegida></p>
            </div>
            <div class="dp-nav">
                <button type="button" class="dp-flecha pressable" data-dp-paso="-1" aria-label="Anterior">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <button type="button" class="dp-titulo pressable" data-dp-titulo aria-live="polite"></button>
                <button type="button" class="dp-flecha pressable" data-dp-paso="1" aria-label="Siguiente">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </div>
            <div class="dp-cuerpo" data-dp-cuerpo></div>
            <div class="dp-pie">
                <button type="button" class="dp-accion pressable" data-dp-hoy>Hoy</button>
                <button type="button" class="dp-accion dp-borrar pressable" data-dp-borrar>Borrar</button>
                <button type="button" class="dp-accion dp-cancelar pressable" data-dp-cancelar>Cancelar</button>
            </div>`;
        document.body.append(this.velo, this.el);

        this.el.addEventListener('click', (e) => this.alTocar(e));
        this.el.addEventListener('keydown', (e) => this.alTeclear(e));
        this.velo.addEventListener('click', () => this.cerrar());
        document.addEventListener('pointerdown', (e) => {
            if (!this.campo || tactil.matches) return;
            if (!this.el.contains(e.target) && !this.campo.control.contains(e.target)) this.cerrar(false);
        });
        addEventListener('resize', () => this.campo && this.ubicar());
        addEventListener('scroll', () => this.campo && !tactil.matches && this.ubicar(), true);
        this.arrastre();
    },

    alternar(campo) {
        this.campo === campo ? this.cerrar() : this.abrir(campo, true);
    },

    abrir(campo, enfocar = true) {
        this.crear();
        if (this.campo && this.campo !== campo) this.cerrar(false);
        this.campo = campo;
        const f = campo.fecha() ?? leer(campo.texto.value);
        const base = f ?? (campo.max && hoyLocal() > campo.max ? campo.max : campo.min && hoyLocal() < campo.min ? campo.min : hoyLocal());
        this.foco = base;
        this.mes = new Date(base.getFullYear(), base.getMonth(), 1);
        this.vista = 'dias';

        const hoja = tactil.matches;
        this.el.classList.toggle('dp-hoja', hoja);
        this.el.setAttribute('aria-modal', String(hoja));
        this.el.setAttribute('aria-label', `Calendario: ${campo.etiqueta}`);
        this.el.querySelector('[data-dp-etiqueta]').textContent = campo.etiqueta;
        this.el.querySelector('[data-dp-borrar]').hidden = !campo.opcional;
        this.el.querySelector('[data-dp-hoy]').hidden = !campo.enRango(hoyLocal());
        this.el.querySelector('[data-dp-cancelar]').hidden = !hoja;
        campo.boton.setAttribute('aria-expanded', 'true');

        this.dibujar();
        this.el.style.transform = '';
        this.el.hidden = false;
        this.velo.hidden = !hoja;
        this.ubicar();
        if (hoja) document.documentElement.classList.add('dp-bloqueo');
        requestAnimationFrame(() => {
            this.el.classList.add('is-open');
            this.velo.classList.add('is-open');
        });
        if (enfocar || hoja) this.enfocarDia();
    },

    /** Cierra el panel. Con `devolver`, el foco vuelve al campo (Escape, elegir). */
    cerrar(devolver = true) {
        if (!this.campo) return;
        const campo = this.campo;
        this.campo = null;
        campo.boton.setAttribute('aria-expanded', 'false');
        this.el.classList.remove('is-open', 'is-arrastre');
        this.velo.classList.remove('is-open');
        this.el.style.transform = '';
        document.documentElement.classList.remove('dp-bloqueo');
        const ocultar = () => {
            if (!this.campo) {
                this.el.hidden = true;
                this.velo.hidden = true;
            }
        };
        this.el.addEventListener('transitionend', ocultar, { once: true });
        setTimeout(ocultar, 320); // por si no hay transición (movimiento reducido)
        if (devolver) (tactil.matches ? campo.boton : campo.texto).focus({ preventScroll: true });
    },

    /** Panel anclado al campo: debajo, o arriba si no cabe. La animación nace del campo. */
    ubicar() {
        if (!this.campo || tactil.matches) {
            Object.assign(this.el.style, { top: '', left: '' });
            return;
        }
        const r = this.campo.control.getBoundingClientRect();
        const ancho = this.el.offsetWidth || 320;
        const alto = this.el.offsetHeight || 380;
        // Arriba no cuenta la barra superior fija (el panel no debe quedar debajo de ella).
        const techo = (document.querySelector('.topbar')?.getBoundingClientRect().bottom ?? 0) + 8;
        const espacioAbajo = innerHeight - r.bottom - 8;
        const espacioArriba = r.top - techo;
        const abajo = espacioAbajo >= alto + 6 || espacioAbajo >= espacioArriba;
        const left = Math.max(8, Math.min(r.left, innerWidth - ancho - 8));
        const top = abajo ? Math.min(r.bottom + 6, innerHeight - alto - 8) : Math.max(techo, r.top - alto - 6);
        Object.assign(this.el.style, { top: `${top}px`, left: `${left}px` });
        this.el.style.transformOrigin = `${Math.min(Math.max(r.left - left + 24, 0), ancho)}px ${abajo ? 'top' : 'bottom'}`;
    },

    /** Si se escribe una fecha completa con el panel abierto, el calendario la muestra. */
    verFecha(f) {
        if (!f || !this.campo) return;
        this.foco = f;
        this.mes = new Date(f.getFullYear(), f.getMonth(), 1);
        this.vista = 'dias';
        this.dibujar();
    },

    dibujar() {
        const c = this.campo;
        const elegida = c.fecha();
        this.el.querySelector('[data-dp-elegida]').textContent = elegida ? mayus(fechaLarga(elegida)) : 'Elige un día';
        const titulo = this.el.querySelector('[data-dp-titulo]');
        const cuerpo = this.el.querySelector('[data-dp-cuerpo]');
        const [ant, sig] = this.el.querySelectorAll('[data-dp-paso]');
        const y = this.mes.getFullYear();

        if (this.vista === 'dias') {
            titulo.textContent = `${mayus(MESES[this.mes.getMonth()])} ${y}`;
            titulo.setAttribute('aria-label', `${mayus(MESES[this.mes.getMonth()])} de ${y}. Elegir mes y año`);
            ant.setAttribute('aria-label', 'Mes anterior');
            sig.setAttribute('aria-label', 'Mes siguiente');
            ant.disabled = !!c.min && this.mes <= new Date(c.min.getFullYear(), c.min.getMonth(), 1);
            sig.disabled = !!c.max && this.mes >= new Date(c.max.getFullYear(), c.max.getMonth(), 1);

            const hoy = hoyLocal();
            const huecos = (this.mes.getDay() + 6) % 7;
            const dias = new Date(y, this.mes.getMonth() + 1, 0).getDate();
            let html = `<div class="dp-semana" aria-hidden="true">${SEMANA.map((d) => `<span>${d}</span>`).join('')}</div><div class="dp-dias" role="grid" aria-label="${MESES[this.mes.getMonth()]} ${y}">`;
            html += '<span></span>'.repeat(huecos);
            for (let d = 1; d <= dias; d++) {
                const f = new Date(y, this.mes.getMonth(), d);
                const ok = c.enRango(f);
                const sel = mismoDia(f, elegida);
                const clases = ['dp-dia', 'pressable', sel && 'is-sel', mismoDia(f, hoy) && 'is-hoy'].filter(Boolean).join(' ');
                html += `<button type="button" class="${clases}" data-dp-dia="${aIso(f)}" tabindex="${mismoDia(f, this.foco) ? 0 : -1}"
                    ${ok ? '' : 'disabled'} aria-pressed="${sel}" aria-label="${SEMANA_LARGA[(f.getDay() + 6) % 7]} ${d} de ${MESES[f.getMonth()]} de ${y}${mismoDia(f, hoy) ? ', hoy' : ''}">${d}</button>`;
            }
            cuerpo.innerHTML = `${html}</div>`;
        } else if (this.vista === 'meses') {
            titulo.textContent = String(y);
            titulo.setAttribute('aria-label', `Año ${y}. Elegir año`);
            ant.setAttribute('aria-label', 'Año anterior');
            sig.setAttribute('aria-label', 'Año siguiente');
            ant.disabled = !!c.min && y <= c.min.getFullYear();
            sig.disabled = !!c.max && y >= c.max.getFullYear();
            cuerpo.innerHTML = `<div class="dp-rejilla">${MESES_CORTO.map((m, i) => {
                const ini = new Date(y, i, 1);
                const fin = new Date(y, i + 1, 0);
                const ok = (!c.max || ini <= c.max) && (!c.min || fin >= c.min);
                const sel = elegida && elegida.getFullYear() === y && elegida.getMonth() === i;
                return `<button type="button" class="dp-celda pressable ${sel ? 'is-sel' : ''}" data-dp-mes="${i}" ${ok ? '' : 'disabled'} aria-label="${MESES[i]} de ${y}">${mayus(m)}</button>`;
            }).join('')}</div>`;
        } else {
            titulo.textContent = `${this.anioBase} – ${this.anioBase + 11}`;
            titulo.setAttribute('aria-label', `Años ${this.anioBase} a ${this.anioBase + 11}`);
            ant.setAttribute('aria-label', 'Años anteriores');
            sig.setAttribute('aria-label', 'Años siguientes');
            ant.disabled = !!c.min && this.anioBase <= c.min.getFullYear();
            sig.disabled = !!c.max && this.anioBase + 11 >= c.max.getFullYear();
            let html = '<div class="dp-rejilla">';
            for (let a = this.anioBase; a < this.anioBase + 12; a++) {
                const ok = (!c.min || a >= c.min.getFullYear()) && (!c.max || a <= c.max.getFullYear());
                const sel = elegida && elegida.getFullYear() === a;
                html += `<button type="button" class="dp-celda pressable ${sel ? 'is-sel' : ''} ${a === hoyLocal().getFullYear() ? 'is-hoy' : ''}" data-dp-anio="${a}" ${ok ? '' : 'disabled'}>${a}</button>`;
            }
            cuerpo.innerHTML = `${html}</div>`;
        }
        if (!tactil.matches) this.ubicar();
    },

    enfocarDia() {
        requestAnimationFrame(() => {
            const b = this.el.querySelector('[data-dp-dia][tabindex="0"]:not([disabled])') ?? this.el.querySelector('[data-dp-dia]:not([disabled]), .dp-celda:not([disabled])');
            b?.focus({ preventScroll: true });
        });
    },

    elegir(f) {
        if (!this.campo || !this.campo.enRango(f)) return;
        haptic();
        this.campo.poner(f);
        this.cerrar();
    },

    alTocar(e) {
        const b = e.target.closest('button');
        if (!b || b.disabled || !this.campo) return;
        if (b.dataset.dpDia) return this.elegir(aFecha(b.dataset.dpDia));
        if (b.hasAttribute('data-dp-hoy')) return this.elegir(hoyLocal());
        if (b.hasAttribute('data-dp-cancelar')) return this.cerrar();
        if (b.hasAttribute('data-dp-borrar')) {
            this.campo.poner(null);
            return this.cerrar();
        }
        if (b.hasAttribute('data-dp-titulo')) {
            if (this.vista === 'dias') this.vista = 'meses';
            else if (this.vista === 'meses') {
                this.vista = 'anios';
                this.anioBase = this.mes.getFullYear() - (this.mes.getFullYear() % 12);
            } else this.vista = 'dias';
            this.dibujar();
            return this.el.querySelector('.dp-celda.is-sel, .dp-celda:not([disabled]), [data-dp-dia][tabindex="0"]')?.focus({ preventScroll: true });
        }
        if (b.dataset.dpMes !== undefined) {
            this.mes = new Date(this.mes.getFullYear(), +b.dataset.dpMes, 1);
            this.foco = this.ajustarFoco(new Date(this.mes.getFullYear(), this.mes.getMonth(), Math.min(this.foco.getDate(), 28)));
            this.vista = 'dias';
            this.dibujar();
            return this.enfocarDia();
        }
        if (b.dataset.dpAnio) {
            this.mes = new Date(+b.dataset.dpAnio, this.mes.getMonth(), 1);
            this.vista = 'meses';
            this.dibujar();
            return this.el.querySelector('.dp-celda:not([disabled])')?.focus({ preventScroll: true });
        }
        if (b.dataset.dpPaso) {
            const n = +b.dataset.dpPaso;
            if (this.vista === 'dias') {
                this.mes = new Date(this.mes.getFullYear(), this.mes.getMonth() + n, 1);
                this.foco = this.ajustarFoco(new Date(this.mes.getFullYear(), this.mes.getMonth(), Math.min(this.foco.getDate(), 28)));
            } else if (this.vista === 'meses') this.mes = new Date(this.mes.getFullYear() + n, this.mes.getMonth(), 1);
            else this.anioBase += 12 * n;
            this.dibujar();
        }
    },

    ajustarFoco(f) {
        const c = this.campo;
        if (c.min && f < c.min) return c.min;
        if (c.max && f > c.max) return c.max;
        return f;
    },

    alTeclear(e) {
        if (e.key === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            return this.cerrar();
        }
        if (e.key === 'Tab' && !tactil.matches) {
            // El panel no atrapa el foco en escritorio: al salir con Tab se cierra.
            setTimeout(() => this.campo && !this.el.contains(document.activeElement) && this.cerrar(false), 0);
            return;
        }
        const dia = e.target.closest('[data-dp-dia]');
        if (!dia) return;
        const f = aFecha(dia.dataset.dpDia);
        const mover = {
            ArrowLeft: () => new Date(f.getFullYear(), f.getMonth(), f.getDate() - 1),
            ArrowRight: () => new Date(f.getFullYear(), f.getMonth(), f.getDate() + 1),
            ArrowUp: () => new Date(f.getFullYear(), f.getMonth(), f.getDate() - 7),
            ArrowDown: () => new Date(f.getFullYear(), f.getMonth(), f.getDate() + 7),
            Home: () => new Date(f.getFullYear(), f.getMonth(), f.getDate() - ((f.getDay() + 6) % 7)),
            End: () => new Date(f.getFullYear(), f.getMonth(), f.getDate() + (6 - ((f.getDay() + 6) % 7))),
            PageUp: () => new Date(f.getFullYear() - (e.shiftKey ? 1 : 0), f.getMonth() - (e.shiftKey ? 0 : 1), Math.min(f.getDate(), 28)),
            PageDown: () => new Date(f.getFullYear() + (e.shiftKey ? 1 : 0), f.getMonth() + (e.shiftKey ? 0 : 1), Math.min(f.getDate(), 28)),
        }[e.key];
        if (!mover) return;
        e.preventDefault();
        this.foco = this.ajustarFoco(mover());
        this.mes = new Date(this.foco.getFullYear(), this.foco.getMonth(), 1);
        this.dibujar();
        this.enfocarDia();
    },

    /** Hoja del teléfono: se arrastra hacia abajo para cerrar (con la velocidad del dedo). */
    arrastre() {
        let ini = null;
        this.el.querySelectorAll('[data-dp-agarre]').forEach((zona) => {
            zona.addEventListener('pointerdown', (e) => {
                if (!tactil.matches) return;
                ini = { y: e.clientY, ultY: e.clientY, ultT: e.timeStamp, vel: 0 };
                zona.setPointerCapture(e.pointerId);
                this.el.classList.add('is-arrastre');
            });
            zona.addEventListener('pointermove', (e) => {
                if (!ini) return;
                const dy = e.clientY - ini.y;
                ini.vel = (e.clientY - ini.ultY) / (e.timeStamp - ini.ultT || 1);
                ini.ultY = e.clientY;
                ini.ultT = e.timeStamp;
                this.el.style.transform = `translateY(${dy > 0 ? dy : dy / 6}px)`; // hacia arriba resiste
            });
            const soltar = (e) => {
                if (!ini) return;
                const dy = e.clientY - ini.y;
                const vel = ini.vel;
                ini = null;
                this.el.classList.remove('is-arrastre');
                if (dy > 110 || vel > 0.5) this.cerrar();
                else this.el.style.transform = '';
            };
            zona.addEventListener('pointerup', soltar);
            zona.addEventListener('pointercancel', soltar);
        });
    },
};

/** Activa los campos de fecha de la página (y los que lleguen después por fetch). */
export function initFechas(raiz = document) {
    raiz.querySelectorAll('[data-fecha]:not([data-fecha-listo])').forEach((el) => {
        el.setAttribute('data-fecha-listo', '');
        new CampoFecha(el);
    });
}

// Contenido que llega por fetch (listados, paneles): se activa solo.
new MutationObserver((cambios) => {
    for (const c of cambios) for (const n of c.addedNodes) if (n.nodeType === 1 && (n.matches?.('[data-fecha]') || n.querySelector?.('[data-fecha]'))) initFechas(n.parentNode ?? document);
}).observe(document.documentElement, { childList: true, subtree: true });
