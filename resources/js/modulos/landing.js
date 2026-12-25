/*
 * Landing pública: hoja del menú (teléfono) y aparición suave al desplazar.
 * El borde del encabezado al desplazar lo hace initScrollEdge (ui.js) con [data-scroll-edge].
 * No hace nada fuera de la landing.
 */
import { $, $$ } from '../ui.js';

function initMenu() {
    const boton = $('[data-landing-menu]');
    const hoja = $('[data-landing-sheet]');
    if (!boton || !hoja) return;

    const abierto = () => hoja.classList.contains('is-open');

    // La transición es CSS sobre una clase: se puede interrumpir a medio camino y vuelve por el mismo trayecto.
    const poner = (abrir, { devolverFoco = false } = {}) => {
        hoja.classList.toggle('is-open', abrir);
        boton.setAttribute('aria-expanded', String(abrir));
        boton.setAttribute('aria-label', abrir ? 'Cerrar menú de secciones' : 'Abrir menú de secciones');
        if (abrir) {
            // Foco al primer enlace cuando se abre con teclado o lector de pantalla.
            requestAnimationFrame(() => $('a', hoja)?.focus({ preventScroll: true }));
        } else if (devolverFoco) {
            boton.focus({ preventScroll: true });
        }
    };

    boton.addEventListener('click', () => poner(!abierto()));

    // Elegir una sección cierra la hoja (el desplazamiento lo hace el ancla).
    hoja.addEventListener('click', (e) => {
        if (e.target.closest('a')) poner(false);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && abierto()) poner(false, { devolverFoco: true });
    });

    // Tocar fuera cierra.
    document.addEventListener('pointerdown', (e) => {
        if (abierto() && !hoja.contains(e.target) && !boton.contains(e.target)) poner(false);
    });

    // Si el foco sale de la hoja con Tab, se cierra.
    hoja.addEventListener('focusout', (e) => {
        if (abierto() && e.relatedTarget && !hoja.contains(e.relatedTarget) && e.relatedTarget !== boton) poner(false);
    });

    // Al pasar a escritorio la hoja ya no aplica.
    matchMedia('(min-width: 1024px)').addEventListener('change', (m) => m.matches && poner(false));
}

function initAparicion() {
    const elementos = $$('[data-reveal]');
    if (!elementos.length || !('IntersectionObserver' in window)) return;

    // Solo se ocultan si el JS corre: sin JS todo queda visible.
    document.documentElement.classList.add('l-js');

    const io = new IntersectionObserver(
        (entradas) => {
            for (const e of entradas) {
                if (!e.isIntersecting) continue;
                e.target.classList.add('is-in');
                io.unobserve(e.target);
            }
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
    );
    elementos.forEach((el) => io.observe(el));
}

function initLanding() {
    if (!document.querySelector('[data-landing]')) return;
    initMenu();
    initAparicion();
}

initLanding();
