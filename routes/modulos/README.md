# Rutas por módulo

`routes/web.php` carga cada `*.php` de esta carpeta **dentro** del grupo `auth` + `cuenta`
(sesión iniciada, cuenta activa y sin clave temporal). Cada archivo:

- protege sus rutas por rol: `Route::middleware('rol:administrador')->group(...)`;
- usa nombres `modulo.accion` (`alumnos.index`, `alumnos.create`…), que son los que usa
  `config/acm.php` en el menú.
