{{--
    Modo claro u oscuro. Va en el <head> y antes del CSS: pone data-tema en <html> antes de pintar, sin parpadeo.
    localStorage.acmTema: "claro", "oscuro" o "sistema" (por defecto, lo que use el equipo).
    Colores: resources/css/oscuro.css. Se cambia con <x-boton-tema> o en el menú de la cuenta (initTema en ui.js).
    La página pública no lo usa: siempre se ve con los colores de los afiches.
--}}
<meta name="theme-color" content="#1b5899">
<script>
    (function () {
        var sistema = matchMedia('(prefers-color-scheme: dark)');
        window.acmAplicarTema = function (tema) {
            var elegido = typeof tema === 'string' ? tema : null;
            try { elegido = localStorage.getItem('acmTema') || elegido; } catch (e) {}
            var oscuro = elegido === 'oscuro' || (elegido !== 'claro' && sistema.matches);
            document.documentElement.dataset.tema = oscuro ? 'oscuro' : 'claro';
            document.querySelector('meta[name="theme-color"]').content = oscuro ? '#0d2442' : '#1b5899';
            dispatchEvent(new Event('acm:tema'));
        };
        window.acmAplicarTema();
        sistema.addEventListener('change', window.acmAplicarTema);
        addEventListener('storage', window.acmAplicarTema);
    })();
</script>
