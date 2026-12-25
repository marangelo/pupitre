/*
 * ACM — arranque de la interfaz. Los componentes viven en ui.js.
 * Para una página nueva: crea resources/js/pages/<pagina>.js, impórtalo aquí
 * y haz que no haga nada si su marcado no está en la página.
 */
import {
    $,
    toast,
    aFecha,
    aIso,
    fechaLarga,
    sumarDias,
    crearCalendario,
    initShell,
    initScrollEdge,
    initListado,
    ordenarTablas,
    initFiltroFechas,
    initConfirmaciones,
} from './ui.js';

initShell();
initScrollEdge();
initListado();
ordenarTablas();
initFiltroFechas();
initConfirmaciones();

// Mensajes que vienen de la redirección (session('aviso') / session('ok')).
if (window.__aviso) toast(window.__aviso, 'warning');
if (window.__ok) toast(window.__ok, 'success');

/* ---------- Muestrario de la portada (resources/views/inicio.blade.php) ---------- */
function initDemo() {
    document.addEventListener('click', (e) => {
        const b = e.target.closest('[data-demo-toast]');
        if (!b) return;
        const tipo = b.dataset.demoToast;
        toast(tipo === 'error' ? 'No se pudo guardar. Intenta de nuevo.' : 'Cambios guardados.', tipo);
    });

    // La confirmación de ejemplo no envía nada: solo muestra el resultado.
    $('[data-demo-confirm]')?.addEventListener('submit', (e) => {
        e.preventDefault();
        const form = e.target;
        if (form.dataset.confirmado) {
            // Se borra después de que el evento termine de propagarse (initConfirmaciones lo lee en document).
            setTimeout(() => delete form.dataset.confirmado);
            toast('Confirmado.', 'success');
        }
    });

    const sheet = $('[data-demo-sheet]');
    const trigger = $('[data-demo-fecha]');
    if (!sheet || !trigger) return;
    const hoy = aFecha(aIso(new Date()));
    const texto = $('[data-demo-fecha-texto]', trigger);
    const cal = crearCalendario(sheet, {
        hoy,
        rapidos: (h) => [['Hoy', h], ['Mañana', sumarDias(h, 1)], ['En una semana', sumarDias(h, 7)]],
        alElegir: async (iso) => {
            trigger.dataset.fecha = iso;
            texto.textContent = fechaLarga(aFecha(iso));
            return true;
        },
        alQuitar: () => {
            trigger.dataset.fecha = '';
            texto.textContent = 'ninguna';
        },
    });
    trigger.addEventListener('click', () => cal.abrir(trigger, trigger.dataset.fecha));
}

initDemo();
