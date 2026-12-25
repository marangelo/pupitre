# AGENTS.md

Contexto para cualquier asistente de IA o persona que trabaje en este proyecto. Leer antes de cambiar algo.

## Proyecto

Sistema de control escolar para un colegio pequeño: matrícula, docentes, notas, cobros y consulta en línea para los padres. Responder y documentar en **español**.

## Estado actual

- Base de datos diseñada (DBML versión 14) e instalada en **MySQL 8.4** (Docker, base `db_acm`): 29 tablas, 49 relaciones, sin datos.
- Aplicación: **Laravel 13 + Tailwind 4**, con la interfaz base del Cotizador. Aún no tiene módulos del colegio. Cómo levantarla: `docs/desarrollo.md`.
- **Hosting no decidido**: preguntar, no asumirlo.
- **No ejecutar `php artisan migrate`** hasta decidir cómo se integran las tablas de Laravel (`users`, `sessions`…) con `usuarios` (ver `docs/pendientes.md`).
- Siguiente paso: datos iniciales. Falta información del colegio (ver `docs/pendientes.md`).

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

- El servidor es **MySQL 8.4**, pero el script sigue siendo el compatible con 5.7: **no trae los `CHECK`**. Las 19 validaciones del DBML debe aplicarlas la aplicación (lista en `docs/reglas-de-negocio.md`).
- MySQL 8.4 ya permite `WITH` y funciones de ventana (`ROW_NUMBER`, `RANK`). Las consultas de `docs/modelo-de-datos.md` no las usan y corren en ambas versiones.
- **`fecha_matricula`, `fecha_emision` y `fecha_pago` no tienen valor automático.** Enviarlas siempre.
- Un índice único permite repetidos cuando alguna columna es `NULL`.

## Al cambiar el modelo

1. Cambiar `db/colegio.dbml` y subir el número de versión en el encabezado del archivo.
2. Actualizar `db/db_colegio_mysql57.sql`. El export directo de drawDB **no funciona** en MySQL 5.7 (ver `docs/modelo-de-datos.md`).
3. Si la base ya tiene datos, escribir una migración. No borrar ni recrear tablas.
4. Actualizar los documentos afectados y este archivo.

## Seguridad

- Hay datos de menores: nada de datos reales en el repositorio, ejemplos ni herramientas en línea.
- Contraseñas solo con hash (bcrypt o Argon2). Credenciales fuera del código.
- Las fotos van en almacenamiento privado; `foto_ruta` guarda solo la ruta.

## Convenciones

- Tablas en plural, `snake_case`, en español. Claves foráneas: `<entidad>_id`.
- No inventar reglas del colegio. Si falta un dato, revisar `docs/pendientes.md` y preguntar.
