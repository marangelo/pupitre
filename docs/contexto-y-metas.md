# Contexto y metas

## El problema

Un colegio pequeño necesita controlar en un solo lugar el ingreso de alumnos, los docentes, las notas y los cobros. Hoy el boletín se llena a mano, y al revisar uno aparecieron promedios que no coinciden con sus notas y una valoración final en blanco.

## Quiénes lo usan

| Rol | Qué hace |
|---|---|
| Administrador | Matricula, crea secciones, distribuye docentes, define precios y crea usuarios |
| Docente | Ingresa notas de las materias y secciones que tiene asignadas |
| Docente guía | Además, registra la asistencia de su sección en cada corte (por confirmar) |
| Caja | Registra pagos y consulta saldos |
| Encargado | Consulta las notas actuales y anteriores de sus hijos |

Una persona puede tener varios roles con el mismo usuario.

## Metas

| # | Meta | Se cumple cuando |
|---|---|---|
| 1 | Expediente único del alumno | Quien continúa o regresa se matricula sin volver a llenar sus datos |
| 2 | Docentes con historial | Tras un relevo a mitad de año se sabe quién dio cada clase y en qué fechas |
| 3 | Notas sin cálculos a mano | El sistema reproduce el boletín del caso de prueba |
| 4 | Cobros claros | De cada alumno se sabe qué debe, qué pagó y qué está vencido |
| 5 | Precios flexibles | Una actividad puede costar distinto por grado, sección o sexo |
| 6 | Acceso por rol | Cada usuario ve y cambia solo lo que le corresponde |
| 7 | Consulta para padres | Un encargado ve las notas de todos sus hijos, de este año y los anteriores |

## Orden de trabajo propuesto

| Fase | Contenido | Estado |
|---|---|---|
| 0 | Modelo de datos e instalación en MySQL | Hecho (MySQL 8.4 en Docker) |
| 1 | Datos iniciales: año, cortes, escalas, grados, materias, secciones | Pantallas hechas; falta la información del colegio |
| 2 | Tecnología (Laravel 13); inicio de sesión y roles | Hecho: login con `usuarios`, roles, pantalla Usuarios |
| 3 | Alumnos, encargados, docentes, matrícula y asignaciones | Hecho |
| 4 | Cobros, pagos y recibos | Hecho |
| 5 | Notas, asistencia y boletín | Hecho (reproduce el formato del boletín) |
| 6 | Portal de padres | Hecho |

Cobros va antes que notas porque al matricular ya se cobra. El orden es una propuesta y se puede cambiar.

## Fuera del alcance por ahora

- Gastos del propio colegio (salarios, proveedores)
- Horarios de clase
- Asistencia diaria: solo se guarda el total por corte
- Exámenes de reparación: el colegio no los maneja en el sistema
