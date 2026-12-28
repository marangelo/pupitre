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
   (32 tablas, 57 relaciones) y deja `root` con `mysql_native_password` (`db/docker/02-root-native.sh`), para
   que entren clientes de escritorio que no soportan `caching_sha2_password`. Eso ocurre solo con el volumen vacío; para reinstalar desde cero:
   `docker compose down -v` (borra todos los datos de la base).
3. **CSS/JS.** Compilar en `public/build`:
   ```bash
   docker compose -f docker-compose.assets.yml run --rm assets
   # o con Node local: npm ci && npm run build   (npm run dev mientras se desarrolla)
   ```
4. Abrir <http://localhost:8188> e iniciar sesión con el administrador.

### Datos de demostración

Para probar con volumen (nunca en producción; se niega a correr ahí):

```bash
docker exec -u kool -w /app/acm cn_acm php artisan db:seed --class=DemoSeeder
```

Necesita que ya existan el año 2026, los grados y el plan de materias. En una base recién instalada, correr antes
`--class=CatalogoDemoSeeder`, que los crea de ejemplo (12 grados, 13 clases y las dos escalas; no son los reales del colegio).
La carga es una sola transacción: si falla, no deja datos parciales. Agrega los años 2024 y 2025, con
12–15 alumnos por sección cada año (pasan de grado, Noveno egresa y entran nuevos), 12 docentes con sus
asignaciones, 1 cajera, las notas y la asistencia de los 4 cortes, y los cobros: matrícula, papelería y
libros al inicio del año, mensualidades de enero a diciembre, y paseos, ferias y desfile, todo pagado. Deja lista en 2026 la matrícula 2027 anticipada (C$1,575), sin cobrar. Esos recibos no tienen caja (`turno_id` vacío): la caja empieza a usarse desde que se abre la primera.
Todo es inventado (correos `@ejemplo.test`, teléfonos `0000-…`). Al terminar muestra una sola vez la
clave temporal de las cuentas, que piden cambiarla al entrar. No borra ni cambia lo que ya existe en
2026, salvo que completa los precios de matrícula, papelería y mensualidad que falten, y no corre dos veces.

Para que un alumno que ya existe (por ejemplo, el hijo de una cuenta de encargado de prueba) tenga también
años anteriores con notas, asistencia y cobros inventados:

```bash
docker exec -u kool -w /app/acm cn_acm php artisan acm:demo-historial <código del alumno> --anios=2
```

Va hacia atrás desde su primera matrícula (año anterior, un grado menos) y usa las evaluaciones que
DemoSeeder dejó en esas secciones. El alumno se elige al correrlo: nunca poner datos de una persona real
en el código.

`migrate` solo corre las migraciones de `database/migrations/` (cambios del modelo posteriores al
script) y las registra en la tabla `migraciones`. Laravel no agrega `users`, `sessions`, `cache` ni
`jobs`: el login usa `usuarios`, y sesión y caché van a archivos (`SESSION_DRIVER=file`,
`CACHE_STORE=file`).

**`vendor/` vive en un volumen de Docker** (`acm_vendor`), no en la carpeta del proyecto: leer los miles
de archivos de `vendor/` a través de la carpeta compartida de Windows hacía que cada página tardara 3-6 s
(ahora ~0,2 s). Por eso, después de crear el contenedor o de cambiar `composer.lock`, correr
`composer install` **dentro** del contenedor. La carpeta `vendor/` del disco (si existe) solo le sirve al
editor para autocompletar.

La imagen de la app es la de desarrollo (`kooldev/php:8.4-nginx`), que recarga el PHP al guardar.
En producción usar `kooldev/php:8.4-nginx-prod` y reiniciar el contenedor en cada despliegue.

### Alternativa: MySQL de WAMP

`database/wamp/crear-base.sql` crea `db_acm` y un usuario `acm` en el MySQL local. En ese caso:
`DB_HOST=host.docker.internal`, y ejecutar a mano `db/db_colegio_mysql57.sql` sobre la base.

## Estructura

| Dónde | Qué |
|---|---|
| `config/acm.php` | Nombre, colegio, moneda y **menú lateral** por grupos (con los roles que ven cada ítem) |
| `resources/views/components/layouts/app.blade.php` | Shell: `<x-layouts.app title sub section>` con slots `actions`, `leading`, `trailing` |
| `resources/views/components/` | `sidebar`, `paginador`, `th-orden` (encabezado ordenable), `calendario`, `band-waves` |
| `resources/css/app.css` | Paleta de marca (`@theme`) y componentes (`.card`, `.tbl`, `.kpi`, `.tag`, `.btn`…) |
| `resources/css/oscuro.css` | **Modo oscuro**: los mismos componentes con otros valores de la paleta. `<x-tema>` lo aplica antes de pintar y se cambia con el botón sol/luna (`<x-boton-tema>`) o en el menú de la cuenta (Sistema, Claro, Oscuro); se guarda en el navegador. No afecta la impresión ni la página pública |
| `resources/js/ui.js` | `toast`, `swal`, `postJson`, `initListado`, `ordenarTablas`, `hoja`, `crearCalendario`, `initConfirmaciones` |
| `resources/js/app.js` | Arranque de la interfaz; carga `resources/js/modulos/*.js` |
| `resources/views/landing.blade.php` | Página pública del colegio (`/`); textos en `config/landing.php`. El panel está en `/panel` |
| `app/Models/Usuario.php`, `UsuarioRol.php`, `app/Enums/Rol.php` | Cuenta de acceso sobre `usuarios` / `usuario_roles` |
| `app/Http/Controllers/Auth/` | Inicio de sesión y cambio de contraseña |
| `app/Http/Middleware/` | `cuenta` (inactivo o clave temporal) y `rol:…` (permiso por rol) |
| `app/Http/Controllers/UsuarioController.php` | Pantalla Usuarios; también es el ejemplo del patrón de listado (`index` + `buscar`) |
| `app/Console/Commands/CrearAdmin.php` | `php artisan acm:crear-admin` |
| `app/Support/` | `Orden` (orden por columna seguro) y helpers `dinero()`, `fecha_larga()`, `fecha_corta()` |

## Módulos

Cada módulo vive en sus propios archivos, así varios pueden avanzar sin pisarse:

| Qué | Dónde |
|---|---|
| Rutas | `routes/modulos/<modulo>.php` (las carga `web.php` dentro de `auth` + `cuenta`), protegidas con `->middleware('rol:…')` |
| Controladores | `app/Http/Controllers/<Modulo>/` |
| Validación | Form Requests en `app/Http/Requests/<Modulo>/` (incluye las validaciones que la base no aplica, ver `reglas-de-negocio.md`) |
| Cálculos | `app/Servicios/<Modulo>/` (notas, saldos, generación de cargos), con pruebas |
| Vistas | `resources/views/<modulo>/` |
| Estilos | `resources/css/modulos/<modulo>.css` (ya importado por `app.css`) y utilidades de Tailwind |
| JS | `resources/js/modulos/<modulo>.js` (lo carga `app.js`; no debe hacer nada si su marcado no está) |
| Opciones aún no decididas | `config/<modulo>.php`, con la opción recomendada por defecto y `<x-supuesto>` en la pantalla |
| Pruebas | `tests/Feature/<Modulo>/` con `DatabaseTransactions` |

**Menú:** los ítems ya están en `config/acm.php` con su `clave`, `ruta` y `roles`. Un ítem aparece solo
cuando su ruta existe (`App\Support\Menu`), así que basta con crear la ruta con ese nombre.

**Colores:** usar siempre las variables de `app.css`, nunca un color fijo, para que la pantalla funcione en claro y
oscuro. Si la letra es blanca, el fondo es una variable `*-fondo` (`--color-azul-fondo`); para texto, bordes y barras, el color
solo (`--color-azul`). Un color nuevo se define en `app.css` (claro) y en `oscuro.css`.

### Piezas para las pantallas

| Pieza | Uso |
|---|---|
| `<x-layouts.app title sub section>` | Shell; slot `actions` para los botones del encabezado |
| `<x-campo.texto>`, `<x-campo.seleccion>`, `<x-campo.area>`, `<x-campo.casilla>` | Campos con etiqueta, ayuda y error de validación (`old()` incluido) |
| `<x-campo.fecha name label value min max required>` | Fecha con el calendario del sistema (escribir dd/mm/aaaa o elegir; hoja inferior en teléfono). Envía Y-m-d. **No usar `<input type="date">`** |
| `<x-form-acciones guardar cancelar>` | Botones al pie del formulario |
| `<x-listado-toolbar>` + `App\Support\Listado` | Listado con fetch: filtros, búsqueda, filas por página, orden (`initListado`) |
| `<x-th-orden>`, `<x-paginador>` | Encabezado ordenable y paginación del listado |
| `<x-supuesto>` | Aviso de una regla que el colegio aún no confirmó |
| `<x-marca tono="claro|oscuro">` | Escudo + logotipo ACM |
| Clases de `app.css` | `.card`, `.tbl`, `.kpi`, `.tag`, `.btn` (`btn-solid`, `btn-line`, `btn-danger`, `btn-sm`), `.form-grid-2`, `.form-seccion`, `.alerta` |

### Servicios compartidos

| Servicio | Para qué |
|---|---|
| `Servicios\Academico\PeriodoActual` | Año lectivo vigente: el que contiene la fecha; si no, el más reciente (`obtener()`, `id()`) |
| `Servicios\Notas\CalculadoraNotas` | Notas en SQL agregado: `boletinDeMatricula`, `boletinesDeSeccion`, `boletinParaFamilia` (solo cortes cerrados), `notasDeCorte` |
| `Servicios\Notas\PermisosNotas` | Asignación vigente del docente y guía (responde 403) |
| `Servicios\Cobros\Saldos` | Saldos y vencidos en SQL: `cargosDeMatricula`, `totalesPorMatricula`, `matriculasDeEncargado(..., soloConAcceso: true)`, `morosidad` |
| `Servicios\Cobros\GeneradorCargos` | Genera cargos sin duplicar, copiando el precio (`paraMatricula`, `paraSeccion`, `paraActividad`) |
| `Servicios\Cobros\RegistroPagos` | Registrar y anular recibos, con bloqueo de los cargos; exige caja abierta y guarda moneda, lo entregado y el vuelto |
| `Servicios\Cobros\Caja` | Abrir (conteo y tipo de cambio), salidas, `resumen` (efectivo que debe haber, en SQL), cerrar, `diferencia` y revisar |
| `Servicios\Matricula\Relevo`, `Reinscripcion`, `Cupos` | Relevos sin sobrescribir, continuidad en lote, cupo con bloqueo |
| `Servicios\Portal\Familia` | Hijos con acceso en línea de un encargado (lo ajeno da 404), resumen del año e historial de todos sus años |

"Ocupa cupo" = toda matrícula salvo las retiradas.

Cuidado en Blade: un `@php(...)` en línea antes de un bloque `@php … @endphp` en la misma vista rompe la compilación.

Para un listado, el ejemplo completo es Usuarios: `UsuarioController` (`index` + `buscar`),
`usuarios/index.blade.php` y `usuarios/_resultados.blade.php`.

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
- `BaseDeDatosTest` comprueba que se corre en `db_acm_tests` con las 32 tablas y 57 relaciones.
