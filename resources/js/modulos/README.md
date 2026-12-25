# JS por módulo

`resources/js/app.js` carga todos los `*.js` de esta carpeta. Cada archivo:

- importa lo que necesite de `../ui.js` (toast, swal, postJson…);
- **no hace nada si su marcado no está en la página** (`if (!document.querySelector('[data-notas]')) return;` dentro de una función, o un selector que no encuentre nada).
