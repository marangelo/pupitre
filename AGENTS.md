# AGENTS.md

Contexto para cualquier asistente de IA o persona que trabaje en este proyecto. Leer antes de cambiar algo.

## Proyecto

Sistema de control escolar para un colegio pequeño: matrícula, docentes, notas, cobros y consulta en línea para los padres. Responder y documentar en **español**.

## Estado actual

- Base de datos diseñada (DBML versión 16) e instalada en **MySQL 8.4** (Docker, base `db_acm`): 32 tablas, 57 relaciones, sin datos.
- Aplicación: **Laravel 13 + Tailwind 4** con la marca del colegio (escudo, carmesí, azul, marino, oro). Landing pública en `/` y panel en `/panel`. Módulos hechos: Académico, Personas, Matrícula y docentes por sección, Notas (asistencia, cortes, boletines), Cobros (con caja: apertura, cierre, córdobas y dólares) y Portal de familias. Cómo levantarla: `docs/desarrollo.md`.
- Lo que el colegio no ha decidido está implementado con la opción recomendada en `config/<modulo>.php` y marcado "Por confirmar" en pantalla (`<x-supuesto>`). Lista en `docs/pendientes.md`.
- **Hosting no decidido**: preguntar, no asumirlo.
- Siguiente paso: cargar los datos reales del colegio desde las pantallas (año, grados, materias, secciones, tarifas). Falta información (ver `docs/pendientes.md`).

## Dónde está cada cosa

- `db/colegio.dbml`: fuente principal del modelo.
- `db/db_colegio_mysql57.sql`: script de creación, derivado del DBML.
- `docs/reglas-de-negocio.md`: leer antes de programar notas, cobros o permisos.
- `docs/modelo-de-datos.md`: tablas, decisiones y consultas probadas.
- `docs/contexto-y-metas.md`: metas y orden de trabajo.
- `docs/pendientes.md`: lo que no está decidido.
- `docs/desarrollo.md`: Docker, estructura de la app y cómo agregar secciones.

## Reglas que no se deben romper

1. **El alumno se registra una sola vez.** Cada año se agrega una fila en `matriculas`. Notas, asistencia y cargos cuelgan de la matrícula, no del alumno.
2. **El docente se asigna a sección + materia** (`asignaciones`). Solo pone notas donde tiene una asignación vigente. Ser docente guía (`seccion_guias`) no le da permiso para poner notas de otras materias.
3. **Los relevos no se sobrescriben.** Se llena `fecha_fin` en el registro anterior y se crea otro.
4. **Promedios y saldos se calculan, no se guardan.**
5. **La nota final es el promedio de los 4 cortes, redondeado solo al final.** No promediar las notas de semestre ya redondeadas.
6. **`cargos` es lo que se debe; `pagos` es lo que se recibe.** `pago_detalles` reparte cada recibo. Se anulan, no se borran.
7. **El precio se copia al cargo.** Cambiar una tarifa no cambia los cargos existentes.
8. **Un encargado solo ve a sus hijos**, y solo si `acceso_en_linea` es verdadero. Filtrar siempre en el servidor.

## Base de datos: cuidado con esto

- El servidor es **MySQL 8.4**, pero el script sigue siendo el compatible con 5.7: **no trae los `CHECK`**. Las 26 validaciones del DBML debe aplicarlas la aplicación (lista en `docs/reglas-de-negocio.md`).
- MySQL 8.4 ya permite `WITH` y funciones de ventana (`ROW_NUMBER`, `RANK`). Las consultas de `docs/modelo-de-datos.md` no las usan y corren en ambas versiones.
- **`fecha_matricula`, `fecha_emision` y `fecha_pago` no tienen valor automático.** Enviarlas siempre.
- Un índice único permite repetidos cuando alguna columna es `NULL`.

## Consultas: ORM y rendimiento

El proyecto puede crecer bastante (varios años de matrículas, notas y pagos). Por eso:

- **Eloquent** para lo cotidiano: formularios, listados paginados, un expediente. Con `with()` para las relaciones (fuera de producción, cargarlas en un bucle lanza error: `preventLazyLoading`), `select` de las columnas necesarias y `paginate()`.
- **Consultas agregadas en SQL** para lo pesado: boletines, promedios, saldos, estado de cuenta, morosidad y reportes. Query Builder (`DB::table()`, `join`, `selectRaw`, `groupBy`) o `withSum()`/`withCount()`; nunca traer miles de filas a PHP para sumarlas. Exportaciones con `lazy()` o `chunk()`.
- Los cálculos van en clases de `app/Servicios/` (no en controladores ni vistas), con pruebas.

## Inicio de sesión y Laravel

- El login usa la tabla **`usuarios`** del modelo (`app/Models/Usuario.php`), no la `users` de Laravel. La clave está en `contrasena_hash` (bcrypt).
- No hay tablas de Laravel en `db_acm` salvo **`migraciones`**: sesión y caché van a archivos, la cola corre en `sync`. No agregar `users`, `sessions`, `cache`, `jobs` ni `password_reset_tokens`.
- No hay "Olvidé mi contraseña": el administrador la restablece con una clave temporal y la persona la cambia al entrar.
- Permisos por rol: `->middleware('rol:administrador')` en la ruta; `'roles'` en `config/acm.php` solo oculta el ítem del menú.
- Primer administrador: `php artisan acm:crear-admin`. Nunca credenciales en el seeder ni en el código.

## Al cambiar el modelo

1. Cambiar `db/colegio.dbml` y subir el número de versión en el encabezado del archivo.
2. Actualizar `db/db_colegio_mysql57.sql`. El export directo de drawDB **no funciona** en MySQL 5.7 (ver `docs/modelo-de-datos.md`).
3. Escribir una migración de Laravel en `database/migrations/` para las bases ya instaladas; que no haga nada si el cambio ya está (una base nueva lo trae del script). No borrar ni recrear tablas.
4. Actualizar los documentos afectados y este archivo.

## Pruebas

- Corren contra **`db_acm_tests`** (MySQL 8.4, el esquema real del script), no en SQLite ni en `db_acm`. `tests/TestCase.php` se niega a correr si la base no termina en `_tests`.
- Cada prueba usa **`DatabaseTransactions`**: lo que escribe se deshace al terminar.
- **Nunca `RefreshDatabase`, `DatabaseMigrations` ni `DatabaseTruncation`**: borrarían el esquema del script. `tests/TestCase.php` hace fallar la prueba si se usan.
- Al empezar, las pruebas aplican las migraciones pendientes a `db_acm_tests`.

## Seguridad

- Hay datos de menores: nada de datos reales en el repositorio, ejemplos ni herramientas en línea.
- Contraseñas solo con hash (bcrypt o Argon2). Credenciales fuera del código.
- Las fotos van en almacenamiento privado; `foto_ruta` guarda solo la ruta.

## Convenciones

- Tablas en plural, `snake_case`, en español. Claves foráneas: `<entidad>_id`.
- No inventar reglas del colegio. Si falta un dato, revisar `docs/pendientes.md` y preguntar.
