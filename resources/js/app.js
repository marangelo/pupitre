/*
 * ACM — arranque de la interfaz. Los componentes viven en ui.js.
 * Para una página nueva: crea resources/js/pages/<pagina>.js, impórtalo aquí
 * y haz que no haga nada si su marcado no está en la página.
 */
import {
    $,
    toast,
    swal,
    escapar,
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
    initMenuUsuario,
    initTema,
    initModales,
    initClaves,
} from './ui.js';
import { initFechas } from './fecha.js';

initShell();
initScrollEdge();
initListado();
ordenarTablas();
initFiltroFechas();
initConfirmaciones();
initFechas();
initMenuUsuario();
initTema();
initModales();
initClaves();

// Mensajes que vienen de la redirección (session('aviso') / session('ok')).
if (window.__aviso) toast(window.__aviso, 'warning');
if (window.__ok) toast(window.__ok, 'success');

/* Clave temporal recién creada o restablecida (Usuarios). Se ve una sola vez:
   el administrador la copia y se la entrega a la persona. */
async function mostrarClaveTemporal(d) {
    const Swal = await swal();
    const r = await Swal.fire({
        icon: 'success',
        title: d.titulo,
        html: `<b>${escapar(d.nombre)}</b><br><span class="swal-detalle">${escapar(d.correo)}</span>
               <p class="swal-detalle" style="margin-top:14px">Contraseña temporal</p>
               <p class="swal-numero" style="font-family:ui-monospace,monospace;font-size:26px;letter-spacing:.08em;user-select:all">${escapar(d.clave)}</p>
               <p class="swal-detalle">Entrégala a la persona: deberá cambiarla al entrar.<br>No se volverá a mostrar.</p>`,
        showCancelButton: true,
        confirmButtonText: 'Copiar y cerrar',
        cancelButtonText: 'Cerrar',
        allowOutsideClick: false,
    });
    if (r.isConfirmed) {
        try {
            await navigator.clipboard.writeText(d.clave);
            toast('Contraseña copiada.', 'success');
        } catch {
            toast('No se pudo copiar. Anótala antes de cerrar.', 'warning');
        }
    }
}
if (window.__claveTemporal) mostrarClaveTemporal(window.__claveTemporal);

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

/* JS propio de cada módulo: resources/js/modulos/<modulo>.js (se carga solo).
   Cada archivo debe salir sin hacer nada si su marcado no está en la página. */
import.meta.glob('./modulos/*.js', { eager: true });
