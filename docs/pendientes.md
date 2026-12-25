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
- [ ] Tablas de Laravel (`users`, `sessions`, `cache`, `jobs`, `password_reset_tokens`): el inicio de sesión debe usar `usuarios`; decidir qué pasa con las demás. Hasta entonces no correr `php artisan migrate`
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
