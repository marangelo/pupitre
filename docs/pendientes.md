# Pendientes

## Información del colegio que falta

- [ ] Grados que existen y secciones de cada uno
- [ ] Año inicial: solo 2027, o también 2026 como historial
- [ ] Fechas del año y de los 4 cortes
- [ ] Materias de cada grado. El boletín también lista, sin notas: Economía, Sociología, Filosofía, Historia, Química, Física y Biología
- [ ] Precios de matrícula, papelería y mensualidad, y cuántos meses se cobran

## Decisiones

- [x] Tecnología de la aplicación: Laravel 13 + Tailwind 4, con la interfaz del Cotizador
- [ ] Dónde se alojará
- [x] Motor: MySQL 8.4 en Docker (antes 5.7, sin actualizaciones de seguridad desde octubre de 2023). Base `db_acm`
- [ ] ¿Agregar al script los 26 `CHECK`, ahora que MySQL 8.4 sí los aplica? La aplicación debe validarlos igual
- [x] Tablas de Laravel: el login usa `usuarios`; sesión y caché en archivos; sin `users`, `jobs` ni `password_reset_tokens`. Solo se agrega `migraciones`
- [x] Contraseña olvidada: la restablece el administrador (sin enlace por correo)
- [ ] Cuando haya más de un servidor, o muchos padres en línea: pasar sesión y caché de archivos a Redis o a tablas propias
- [ ] ¿Los padres ven las notas al cerrar el corte o de inmediato? (Recomendado: al cerrar). Hoy: al cerrar, `notas.padres_ven_al_cerrar`
- [ ] ¿Los padres ven también pagos y saldos? Hoy: sí, `portal.ver_cobros` (se apaga con `PORTAL_VER_COBROS=false`)
- [ ] ¿El docente guía puede ver todas las notas de su sección?
- [ ] ¿Se cobra mora por atraso? Hoy: no se calcula (`cobros.mora_activa`)
- [x] ¿Con cuántas clases reprobadas se repite el año? **Nadie repite:** todos pasan al grado siguiente (mandato del colegio, dic. 2026)
- [ ] ¿Mensualidades generadas al matricular o mes a mes? (Recomendado: al matricular). Hoy: al matricular, `cobros.mensualidades_al_matricular`
- [ ] ¿Agregar `actividad_participantes`, para saber quién va y con qué papel (abanderado, banda, escolta)?
- [ ] ¿Hay más de una jornada? Hoy no cabe un "Sexto A" en la mañana y otro en la tarde

- [ ] Anulaciones: `cargos` no tiene motivo, `anulado_por` ni `anulado_en`, y `pagos` no tiene `anulado_en` ni motivo. Hoy el motivo se anota en `descripcion` / `observaciones`. Propuesta: agregarlos en la versión 16 del modelo
- [ ] Caja: ¿se reciben dólares también por transferencia o tarjeta? Hoy: dólares solo en efectivo; lo demás se registra en córdobas
- [ ] Caja: ¿el administrador ve una alerta cuando el cierre no cuadra, o basta la lista «Por revisar»? Hoy: la lista
- [ ] ¿Un alumno puede tener más de un encargado principal? El modelo no lo limita
- [ ] Si cambia el correo del encargado o del docente, ¿se cambia también el de su cuenta? Hoy no
- [ ] ¿Docentes y encargados ven la foto del alumno? Hoy solo el administrador

## Supuestos por confirmar

Cada uno está en `config/<modulo>.php` y se avisa en pantalla con "Por confirmar".

- La asistencia la ingresa el docente guía, un registro por alumno y corte.
- Desempeño Personal y Ciudadano se califica con 70/30, como las demás clases.
- El 70/30 es igual para todas las clases.
- Las materias son las mismas en los dos semestres.
- El corte cerrado también bloquea la asistencia, no solo las notas (`notas.corte_cerrado_bloquea_asistencia`).
- Matrícula y papelería vencen el primer día de clases.
- Recibos numerados `R-000001` (`cobros.recibo_prefijo`, `cobros.recibo_digitos`).
- Fechas del año y de los cortes: se sugieren dividiendo el año en 4 partes (`academico.sugerir_fechas`).
- Una sola jornada por sección.
- No hay pagos en línea: se paga en caja.
