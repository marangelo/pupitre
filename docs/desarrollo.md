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

| Base | Para qué |
|---|---|
| `db_acm` | Desarrollo: la que usa la app |
| `db_acm_tests` | Solo `php artisan test`; no usarla a mano |

## Puesta en marcha

1. **Entorno.** `cp .env.example .env` y completar `DB_PASSWORD`. Base: `db_acm`.
   `DB_HOST=mysql` es el nombre del servicio dentro de Docker.
2. **Levantar.**
   ```bash
   docker compose up -d
   docker exec -it -w /app/acm cn_acm composer install
   docker exec -it -w /app/acm cn_acm php artisan key:generate   # si APP_KEY está vacía
   docker exec -it -w /app/acm cn_acm php artisan migrate
   docker exec -it -w /app/acm cn_acm php artisan acm:crear-admin  # primer administrador
   ```
   La **primera vez**, MySQL crea `db_acm` y `db_acm_tests`, ejecuta en ambas `db/db_colegio_mysql57.sql`
   (29 tablas, 49 relaciones) y deja `root` con `mysql_native_password` (`db/docker/02-root-native.sh`), para
   que entren clientes de escritorio que no soportan `caching_sha2_password`. Eso ocurre solo con el volumen vacío; para reinstalar desde cero:
   `docker compose down -v` (borra todos los datos de la base).
3. **CSS/JS.** Compilar en `public/build`:
   ```bash
   docker compose -f docker-compose.assets.yml run --rm assets
   # o con Node local: npm ci && npm run build   (npm run dev mientras se desarrolla)
   ```
4. Abrir <http://localhost:8188> e iniciar sesión con el administrador.

`migrate` solo corre las migraciones de `database/migrations/` (cambios del modelo posteriores al
script) y las registra en la tabla `migraciones`. Laravel no agrega `users`, `sessions`, `cache` ni
`jobs`: el login usa `usuarios`, y sesión y caché van a archivos (`SESSION_DRIVER=file`,
`CACHE_STORE=file`).

La imagen de la app es la de desarrollo (`kooldev/php:8.4-nginx`), que recarga el PHP al guardar.
En producción usar `kooldev/php:8.4-nginx-prod` y reiniciar el contenedor en cada despliegue.

### Alternativa: MySQL de WAMP

`database/wamp/crear-base.sql` crea `db_acm` y un usuario `acm` en el MySQL local. En ese caso:
`DB_HOST=host.docker.internal`, y ejecutar a mano `db/db_colegio_mysql57.sql` sobre la base.

## Estructura

| Dónde | Qué |
|---|---|
| `config/acm.php` | Nombre, moneda y **menú lateral** (con los roles que ven cada ítem) |
| `resources/views/components/layouts/app.blade.php` | Shell: `<x-layouts.app title sub section>` con slots `actions`, `leading`, `trailing` |
| `resources/views/components/` | `sidebar`, `paginador`, `th-orden` (encabezado ordenable), `calendario`, `band-waves` |
| `resources/css/app.css` | Paleta de marca (`@theme`) y componentes (`.card`, `.tbl`, `.kpi`, `.tag`, `.btn`…) |
| `resources/js/ui.js` | `toast`, `swal`, `postJson`, `initListado`, `ordenarTablas`, `hoja`, `crearCalendario`, `initConfirmaciones` |
| `resources/js/app.js` | Arranque de la interfaz y muestrario de la portada |
| `app/Models/Usuario.php`, `UsuarioRol.php`, `app/Enums/Rol.php` | Cuenta de acceso sobre `usuarios` / `usuario_roles` |
| `app/Http/Controllers/Auth/` | Inicio de sesión y cambio de contraseña |
| `app/Http/Middleware/` | `cuenta` (inactivo o clave temporal) y `rol:…` (permiso por rol) |
| `app/Http/Controllers/UsuarioController.php` | Pantalla Usuarios; también es el ejemplo del patrón de listado (`index` + `buscar`) |
| `app/Console/Commands/CrearAdmin.php` | `php artisan acm:crear-admin` |
| `app/Support/` | `Orden` (orden por columna seguro) y helpers `dinero()`, `fecha_larga()`, `fecha_corta()` |

## Agregar una sección

1. Ruta con nombre en `routes/web.php`.
2. Vista con `<x-layouts.app title="…" section="clave">`.
3. Ítem en `config/acm.php` → `menu` con la misma `clave` (y `roles` si no es para todos).
4. Si es solo para ciertos roles, proteger la ruta con `->middleware('rol:administrador')`.

Para un listado, copiar `usuarios/index.blade.php`, `usuarios/_resultados.blade.php` y el método
`listado()` del controlador: `initListado` ya maneja `q`, `f`, `per`, `page`, `o`, `d`.

## Pruebas

```bash
docker exec -it -w /app/acm cn_acm php artisan test
```

Corren contra **`db_acm_tests`** (MySQL 8.4), con el esquema real del script; `db_acm` no se toca.
La base la fija `phpunit.xml` (`DB_DATABASE`), y el contenedor de MySQL tiene que estar arriba.

- Si el volumen de MySQL es anterior a `db_acm_tests`, crearla una vez con:
  `docker exec cn_acm_mysql sh /docker-entrypoint-initdb.d/03-base-de-pruebas.sh`
- Al empezar, las pruebas aplican las migraciones pendientes a `db_acm_tests` (las mismas de `db_acm`).
- `tests/TestCase.php` se niega a correr si la base no termina en `_tests`.
- Cada prueba usa `DatabaseTransactions`: todo lo que escribe se deshace al terminar. Los
  `AUTO_INCREMENT` sí avanzan (quedan saltos de `id`).
- **No usar `RefreshDatabase`, `DatabaseMigrations` ni `DatabaseTruncation`**: borrarían el esquema del
  script. `tests/TestCase.php` hace fallar la prueba si alguno aparece.
- Las pruebas no deben hacer cambios de estructura (`CREATE`, `ALTER`): en MySQL confirman la
  transacción y lo hecho ya no se deshace.
- `BaseDeDatosTest` comprueba que se corre en `db_acm_tests` con las 29 tablas y 49 relaciones.
