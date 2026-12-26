/* Portal de familias: cambio inmediato entre hijos (pestañas) e imprimir el boletín.
   No hace nada si su marcado no está en la página. */

function initPestanasHijos() {
    const lista = document.querySelector('[data-portal-hijos]');
    if (!lista) return;
    const tabs = [...lista.querySelectorAll('[data-portal-hijo]')];
    const paneles = [...document.querySelectorAll('[data-portal-panel]')];

    const elegir = (id, enfocar = false) => {
        tabs.forEach((t) => {
            const activo = t.dataset.portalHijo === id;
            t.setAttribute('aria-selected', activo ? 'true' : 'false');
            t.tabIndex = activo ? 0 : -1;
            if (activo) {
                if (enfocar) t.focus();
                t.scrollIntoView({ block: 'nearest', inline: 'nearest' });
            }
        });
        paneles.forEach((p) => (p.hidden = p.dataset.portalPanel !== id));
        // La dirección guarda el hijo elegido (al recargar o volver se queda en él).
        const url = new URL(window.location.href);
        url.searchParams.set('hijo', id);
        history.replaceState(null, '', url);
    };

    tabs.forEach((t, i) => {
        t.addEventListener('click', (e) => {
            if (e.metaKey || e.ctrlKey || e.shiftKey) return;
            e.preventDefault();
            elegir(t.dataset.portalHijo);
        });
        t.addEventListener('keydown', (e) => {
            const paso = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
            if (e.key === 'Home' || e.key === 'End' || paso) {
                e.preventDefault();
                const j = e.key === 'Home' ? 0 : e.key === 'End' ? tabs.length - 1 : (i + paso + tabs.length) % tabs.length;
                elegir(tabs[j].dataset.portalHijo, true);
            }
        });
    });
}

function initImprimir() {
    document.querySelectorAll('[data-portal-imprimir]').forEach((b) => b.addEventListener('click', () => window.print()));
}

initPestanasHijos();
initImprimir();
