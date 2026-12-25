# Sistema de control escolar

Sistema para un colegio pequeño: matrícula, docentes, notas, cobros y consulta en línea para los padres.

**Estado (25/12/2026):** la base de datos está diseñada e instalada en MySQL 8.4 (Docker), sin datos. La aplicación es Laravel 13, con la interfaz del Cotizador; por ahora tiene inicio de sesión, roles y la pantalla Usuarios.

![Entidades y relaciones](docs/diagrama_colegio.png)

## Archivos

| Archivo | Contenido |
|---|---|
| [AGENTS.md](AGENTS.md) | Contexto y reglas para trabajar con asistentes de IA |
| [docs/desarrollo.md](docs/desarrollo.md) | Levantar la aplicación con Docker, estructura y cómo agregar secciones |
| [docs/contexto-y-metas.md](docs/contexto-y-metas.md) | Qué se construye, para quién y en qué orden |
| [docs/reglas-de-negocio.md](docs/reglas-de-negocio.md) | Cómo funciona el colegio y qué debe validar la aplicación |
| [docs/modelo-de-datos.md](docs/modelo-de-datos.md) | Tablas, decisiones de diseño y consultas probadas |
| [docs/pendientes.md](docs/pendientes.md) | Decisiones sin tomar y supuestos por confirmar |
| [db/colegio.dbml](db/colegio.dbml) | Modelo de datos, versión 15. Es la fuente principal |
| [db/db_colegio_mysql57.sql](db/db_colegio_mysql57.sql) | Script de creación; corre en MySQL 5.7 y 8.4 |

## Instalar la base de datos

Con Docker es automático: `docker compose up -d` crea `db_acm` y ejecuta el script la primera vez (ver [docs/desarrollo.md](docs/desarrollo.md)).

A mano, en otro servidor MySQL:

1. Crear una base vacía:

   ```sql
   CREATE DATABASE db_acm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Ejecutar el script:

   ```
   mysql -u USUARIO -p db_acm < db/db_colegio_mysql57.sql
   ```

   En PowerShell, `<` no funciona: usar `cmd` o importar el archivo desde el cliente gráfico.

3. Comprobar que haya **29 tablas y 49 relaciones**:

   ```sql
   SELECT
     (SELECT COUNT(*) FROM information_schema.tables
      WHERE table_schema = DATABASE()) AS tablas,
     (SELECT COUNT(*) FROM information_schema.table_constraints
      WHERE table_schema = DATABASE()
        AND constraint_type = 'FOREIGN KEY') AS relaciones;
   ```

No ejecutar el script dos veces sobre la misma base.

## Ver o editar el modelo

Importar `db/colegio.dbml` en drawDB (Archivo > Importar desde > DBML) o pegarlo en dbdiagram.io.
