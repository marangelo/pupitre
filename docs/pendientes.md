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
- [ ] ¿Agregar al script los 19 `CHECK`, ahora que MySQL 8.4 sí los aplica? La aplicación debe validarlos igual
- [x] Tablas de Laravel: el login usa `usuarios`; sesión y caché en archivos; sin `users`, `jobs` ni `password_reset_tokens`. Solo se agrega `migraciones`
- [x] Contraseña olvidada: la restablece el administrador (sin enlace por correo)
- [ ] Cuando haya más de un servidor, o muchos padres en línea: pasar sesión y caché de archivos a Redis o a tablas propias
- [ ] ¿Los padres ven las notas al cerrar el corte o de inmediato? (Recomendado: al cerrar)
- [ ] ¿Los padres ven también pagos y saldos?
- [ ] ¿El docente guía puede ver todas las notas de su sección?
- [ ] ¿Se cobra mora por atraso?
- [ ] ¿Con cuántas clases reprobadas se repite el año?
- [ ] ¿Mensualidades generadas al matricular o mes a mes? (Recomendado: al matricular)
- [ ] ¿Agregar `actividad_participantes`, para saber quién va y con qué papel (abanderado, banda, escolta)?
- [ ] ¿Hay más de una jornada? Hoy no cabe un "Sexto A" en la mañana y otro en la tarde

## Supuestos por confirmar

- La asistencia la ingresa el docente guía, un registro por alumno y corte.
- Desempeño Personal y Ciudadano se califica con 70/30, como las demás clases.
- El 70/30 es igual para todas las clases.
- Las materias son las mismas en los dos semestres.
