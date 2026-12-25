# Desarrollo

La aplicación es **Laravel 13 + Tailwind 4 (Vite)**. La interfaz se tomó del
[Cotizador](https://github.com/GUMADESARROLLO/cotizador): menú lateral colapsable, barra superior,
pestañas en móvil, tablas con búsqueda, filtros, orden y paginación sin recargar, avisos y
confirmaciones con SweetAlert2 y calendario en panel inferior.

Todo corre en Docker: la app (PHP 8.4 + Nginx) y **MySQL 8.4**. No hace falta PHP ni MySQL
instalados en Windows; el PHP de WAMP llega solo a 8.1 y Laravel 13 pide 8.3 o superior.

| Servicio | Contenedor | Desde Windows |
|---|---|---|
| App | `cn_acm` | <http://localhost:8188> |
| MySQL 8.4 | `cn_acm_mysql` | `127.0.0.1:3308` (3306 y 3307 los usa WAMP) |

## Puesta en marcha

1. **Entorno.** `cp .env.example .env` y completar `DB_PASSWORD`. Base: `db_acm`.
   `DB_HOST=mysql` es el nombre del servicio dentro de Docker.
2. **Levantar.**
   ```bash
   docker compose up -d
   docker exec -it -w /app/acm cn_acm composer install
   docker exec -it -w /app/acm cn_acm php artisan key:generate   # si APP_KEY está vacía
   ```
   La **primera vez**, MySQL crea `db_acm`, ejecuta `db/db_colegio_mysql57.sql` (29 tablas,
   49 relaciones) y deja `root` con `mysql_native_password` (`db/docker/02-root-native.sh`), para
   que entren clientes de escritorio que no soportan `caching_sha2_password`. Eso ocurre solo con el volumen vacío; para reinstalar desde cero:
   `docker compose down -v` (borra todos los datos de la base).
3. **CSS/JS.** Compilar en `public/build`:
   ```bash
   docker compose -f docker-compose.assets.yml run --rm assets
   # o con Node local: npm ci && npm run build   (npm run dev mientras se desarrolla)
   ```
4. Abrir <http://localhost:8188>.

> **No ejecutar `php artisan migrate` todavía.** Las migraciones que trae Laravel crean tablas
> en inglés (`users`, `sessions`, `cache`, `jobs`, `password_reset_tokens`) que chocan con
> `usuarios` del modelo. Está pendiente decidir cómo se integran (ver `pendientes.md`).
> Mientras tanto, conviene `SESSION_DRIVER=file` y `CACHE_STORE=file` en el `.env`.

### Alternativa: MySQL de WAMP

`database/wamp/crear-base.sql` crea `db_acm` y un usuario `acm` en el MySQL local. En ese caso:
`DB_HOST=host.docker.internal`, y ejecutar a mano `db/db_colegio_mysql57.sql` sobre la base.

## Estructura

| Dónde | Qué |
|---|---|
| `config/acm.php` | Nombre, usuario del pie del menú, moneda y **menú lateral** |
| `resources/views/components/layouts/app.blade.php` | Shell: `<x-layouts.app title sub section>` con slots `actions`, `leading`, `trailing` |
| `resources/views/components/` | `sidebar`, `paginador`, `th-orden` (encabezado ordenable), `calendario`, `band-waves` |
| `resources/css/app.css` | Paleta de marca (`@theme`) y componentes (`.card`, `.tbl`, `.kpi`, `.tag`, `.btn`…) |
| `resources/js/ui.js` | `toast`, `swal`, `postJson`, `initListado`, `ordenarTablas`, `hoja`, `crearCalendario`, `initConfirmaciones` |
| `resources/js/app.js` | Arranque de la interfaz y muestrario de la portada |
| `app/Http/Controllers/UsuarioController.php` | Ejemplo del patrón de listado (`index` + `buscar`) |
| `app/Support/` | `Orden` (orden por columna seguro) y helpers `dinero()`, `fecha_larga()`, `fecha_corta()` |

## Agregar una sección

1. Ruta con nombre en `routes/web.php`.
2. Vista con `<x-layouts.app title="…" section="clave">`.
3. Ítem en `config/acm.php` → `menu` con la misma `clave`.

Para un listado, copiar `usuarios/index.blade.php`, `usuarios/_resultados.blade.php` y el método
`listado()` del controlador: `initListado` ya maneja `q`, `f`, `per`, `page`, `o`, `d`.

## Pruebas

```bash
docker exec -it -w /app/acm cn_acm php artisan test
```

Usan SQLite en memoria (`phpunit.xml`), no tocan `db_acm`.
