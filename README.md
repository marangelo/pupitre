# ACM

Base en Laravel 13 + Tailwind 4 (Vite) con la misma UI/UX del
[Cotizador](https://github.com/GUMADESARROLLO/cotizador): menú lateral colapsable,
barra superior, barra de pestañas en móvil, tablas con búsqueda/filtros/orden/paginación
por fetch, avisos y confirmaciones con SweetAlert2 y calendario en panel inferior.

La base de datos es el **MySQL 5.7 de WAMP** (puerto 3306). La app corre en Docker
(PHP 8.4 + Nginx), porque el PHP de WAMP llega solo a 8.1 y Laravel 13 pide 8.3 o superior.

## Puesta en marcha

1. **Base de datos.** En phpMyAdmin (o la consola de MySQL de WAMP), como root, corre
   `database/wamp/crear-base.sql`. Antes cambia la clave del usuario `acm`.
2. **Entorno.**
   ```bash
   cp .env.example .env      # y pon la clave en DB_PASSWORD
   ```
3. **Levantar la app.**
   ```bash
   docker-compose up -d
   docker exec -it cn_acm composer install
   docker exec -it cn_acm php artisan key:generate
   docker exec -it cn_acm php artisan migrate --seed
   ```
4. **CSS/JS.** Compila los assets en `public/build`:
   ```bash
   docker-compose -f docker-compose.assets.yml run --rm assets
   # o, con Node local: npm ci && npm run build   (npm run dev para desarrollo)
   ```
5. Abre <http://localhost:8188>.

> Si la app no conecta a MySQL desde Docker: revisa que WAMP esté en línea, que el
> usuario `acm` exista con host `'%'` y que el Firewall de Windows permita el puerto 3306.

## Estructura

| Dónde | Qué |
|---|---|
| `config/acm.php` | Nombre, usuario del pie del menú, moneda y **menú lateral** |
| `resources/views/components/layouts/app.blade.php` | Shell: `<x-layouts.app title sub section>` con slots `actions`, `leading`, `trailing` |
| `resources/views/components/` | `sidebar`, `paginador`, `th-orden` (encabezado ordenable), `calendario`, `band-waves` |
| `resources/css/app.css` | Paleta de marca (`@theme`) y todos los componentes (`.card`, `.tbl`, `.kpi`, `.tag`, `.btn`…) |
| `resources/js/ui.js` | `toast`, `swal`, `postJson`, `initListado`, `ordenarTablas`, `hoja`, `crearCalendario`, `initConfirmaciones` |
| `resources/js/app.js` | Arranque de la interfaz y el muestrario de la portada |
| `app/Http/Controllers/UsuarioController.php` | Ejemplo del patrón de listado (`index` + `buscar`) |
| `app/Support/` | `Orden` (orden por columna seguro) y helpers `dinero()`, `fecha_larga()`, `fecha_corta()` |

## Agregar una sección

1. Ruta con nombre en `routes/web.php`.
2. Vista con `<x-layouts.app title="…" section="clave">`.
3. Ítem en `config/acm.php` → `menu` con la misma `clave`.

Para un listado, copia `usuarios/index.blade.php`, `usuarios/_resultados.blade.php` y el
método `listado()` del controlador: el JS (`initListado`) ya maneja `q`, `f`, `per`, `page`, `o`, `d`.

## Pruebas

```bash
docker exec -it cn_acm php artisan test
```
Usan SQLite en memoria (ver `phpunit.xml`), no tocan la base de WAMP.
