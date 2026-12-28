# Modelo de datos

Versión 16: 32 tablas y 57 relaciones. El detalle de cada campo está en [`db/colegio.dbml`](../db/colegio.dbml).

![Entidades y relaciones](diagrama_colegio.png)

`matriculas` es el centro: une al alumno con su sección, sus notas, su asistencia y sus cobros.

## Tablas

| Módulo | Tabla | Guarda |
|---|---|---|
| Académico | `periodos_lectivos` | Años y nota mínima |
| | `grados` | Lista fija de grados y su orden |
| | `secciones` | Grupos de un grado en un año, con cupo |
| | `materias` | Clases, su escala y posición en el boletín |
| | `grado_materias` | Plan de estudio: materias de cada grado |
| | `docentes` | Expediente del docente |
| | `asignaciones` | Quién da qué materia en qué sección, con fechas |
| | `seccion_guias` | Docente guía de cada sección, con fechas |
| Alumnos | `alumnos` | Expediente del alumno |
| | `encargados` | Padres, madres o tutores |
| | `alumno_encargados` | Parentesco y permiso de acceso en línea |
| | `matriculas` | Ingreso de un alumno a una sección en un año |
| Notas | `semestres`, `cortes` | Divisiones del año |
| | `componentes_nota` | Peso de acumulativo y examen, por año |
| | `evaluaciones` | Tareas y exámenes creados por el docente |
| | `calificaciones` | Puntos de cada alumno en cada evaluación |
| | `escalas`, `escala_niveles` | Conversión a nota cualitativa |
| | `asistencias_corte` | Asistencia, puntualidad e inasistencias |
| Cobros | `conceptos_cobro` | Catálogo de lo que se cobra |
| | `tarifas` | Precios por grado y año |
| | `actividades` | Paseos, marchas, retiros |
| | `actividad_costos` | Precios de actividades: general, por grado, sección o sexo |
| | `cargos` | Lo que debe cada alumno |
| | `pagos` | Recibos |
| | `pago_detalles` | Cuánto de cada recibo va a cada cargo |
| | `turnos_caja` | Apertura y cierre de caja: quién, tipo de cambio, lo esperado al cerrar y la revisión |
| | `turno_conteos` | Billetes y monedas contados al abrir y al cerrar |
| | `caja_salidas` | Efectivo que sale de la caja: depósitos, entregas, gastos |
| Accesos | `usuarios`, `usuario_roles` | Cuentas, roles, clave temporal y último acceso. La app inicia sesión con esta tabla |

## Decisiones de diseño

| Decisión | Motivo |
|---|---|
| Todo lo anual cuelga de la matrícula | Conserva el historial sin duplicar al alumno |
| Las secciones se crean cada año | Sexto A de 2027 y de 2028 son grupos distintos |
| `matriculas` repite `periodo_id` | Permite exigir una matrícula por año y que la sección sea de ese año |
| Asignaciones y guías con fechas | Registran relevos a mitad de año |
| Cargos separados de pagos | Permiten abonos, saldos y recibos con varios cargos |
| Escalas en tablas | Desempeño usa AF donde las demás clases usan AE |
| Roles en tabla aparte | Una persona puede ser docente, administrador y padre |
| Foto como ruta | La base se mantiene liviana |
| El cierre de caja guarda lo esperado | Es el acta del cierre: anular un recibo después no cambia un cierre ya hecho. Fondo y contado sí se calculan del conteo |
| Recibo en córdobas, aunque paguen en dólares | Los cargos y saldos no cambian de moneda. Se guardan los dólares entregados, el tipo de cambio y el vuelto (en córdobas) |

## Cambios por versión

| Versión | Cambio |
|---|---|
| 16 | Caja: `turnos_caja`, `turno_conteos`, `caja_salidas` y en `pagos`: `turno_id`, `moneda`, `monto_recibido`, `tipo_cambio`, `vuelto`. Migración: `database/migrations/2026_12_28_100000_agregar_caja.php` |
| 15 | `usuarios.debe_cambiar_contrasena` (la clave la puso el administrador) y `usuarios.ultimo_acceso`. Migración: `database/migrations/2026_12_25_150000_agregar_acceso_a_usuarios.php` |

El diagrama (`diagrama_colegio.png`) sigue rotulado como versión 14: no muestra las tablas de caja de la v16 (`turnos_caja`, `turno_conteos`, `caja_salidas`). Regenerarlo desde el DBML.

## Del DBML a MySQL 5.7

El export de drawDB dio 59 errores en MySQL 5.7.24. `db/db_colegio_mysql57.sql` ya los corrige, y también se instala sin errores en MySQL 8.4.13 (el servidor actual, en Docker). Si se vuelve a exportar, hay que:

1. Poner nombre a todos los índices (salen como ` `` `).
2. Cambiar los tipos `SEXO`, `TIPO_INGRESO`, `ESTADO_MATRICULA`, `TIPO_CONCEPTO`, `METODO_PAGO` y `ROL_USUARIO` por `ENUM(...)`.
3. Quitar `DEFAULT current_date`.
4. Declarar `modificado_en` como `TIMESTAMP NULL DEFAULT NULL`.
5. Indicar `ENGINE=InnoDB` y `utf8mb4` en cada tabla.

## Consultas de referencia

Probadas en MySQL 5.7.24 y 8.4.13 (con `ONLY_FULL_GROUP_BY`). Los valores con `@` son parámetros.

### Notas de un alumno en un año

```sql
SELECT x.nombre, x.sem1, x.sem2, x.final, n.codigo AS nivel
FROM (
  SELECT m.id, m.nombre, m.orden_boletin, m.escala_id,
         ROUND(AVG(CASE WHEN c.semestre = 1 THEN c.nota END)) AS sem1,
         ROUND(AVG(CASE WHEN c.semestre = 2 THEN c.nota END)) AS sem2,
         ROUND(AVG(c.nota)) AS final
  FROM (
    SELECT p.materia_id, p.corte_id, p.semestre, SUM(p.valor) AS nota
    FROM (
      SELECT e.materia_id, e.corte_id, s.numero AS semestre,
             -- Puntos acumulados, con tope en lo que vale el componente (70 / 30).
             LEAST(SUM(COALESCE(q.puntos, 0)), k.porcentaje) AS valor
      FROM matriculas mt
      JOIN evaluaciones e ON e.seccion_id = mt.seccion_id
      JOIN cortes co ON co.id = e.corte_id
      JOIN semestres s ON s.id = co.semestre_id
      JOIN componentes_nota k ON k.id = e.componente_id
      LEFT JOIN calificaciones q
        ON q.evaluacion_id = e.id AND q.matricula_id = mt.id
      WHERE mt.id = @matricula_id
      GROUP BY e.materia_id, e.corte_id, s.numero, k.id, k.porcentaje
    ) p
    GROUP BY p.materia_id, p.corte_id, p.semestre
  ) c
  JOIN materias m ON m.id = c.materia_id
  GROUP BY m.id, m.nombre, m.orden_boletin, m.escala_id
) x
LEFT JOIN escala_niveles n
  ON n.escala_id = x.escala_id AND x.final BETWEEN n.minimo AND n.maximo
ORDER BY x.orden_boletin;
```

Durante el año, `final` es el promedio de los cortes que ya tienen evaluaciones.

### Saldo de cada cargo

```sql
SELECT c.id, c.fecha_vencimiento,
       c.monto - c.descuento
         - COALESCE(SUM(CASE WHEN p.anulado = 0 THEN d.monto_aplicado END), 0) AS saldo
FROM cargos c
LEFT JOIN pago_detalles d ON d.cargo_id = c.id
LEFT JOIN pagos p ON p.id = d.pago_id
WHERE c.matricula_id = @matricula_id AND c.anulado = 0
GROUP BY c.id, c.fecha_vencimiento, c.monto, c.descuento;
```

### ¿Puede este usuario poner notas aquí?

```sql
SELECT COUNT(*) > 0 AS permitido
FROM usuarios u
JOIN usuario_roles r ON r.usuario_id = u.id AND r.rol = 'docente'
JOIN asignaciones a ON a.docente_id = u.docente_id
WHERE u.id = @usuario_id AND u.activo = 1
  AND a.seccion_id = @seccion_id AND a.materia_id = @materia_id
  AND a.fecha_inicio <= CURDATE()
  AND (a.fecha_fin IS NULL OR a.fecha_fin >= CURDATE());
```

### Precio de una actividad para un alumno

```sql
SELECT ac.monto
FROM matriculas m
JOIN alumnos a ON a.id = m.alumno_id
JOIN secciones s ON s.id = m.seccion_id
JOIN actividad_costos ac
  ON (ac.seccion_id IS NULL OR ac.seccion_id = s.id)
 AND (ac.grado_id IS NULL OR ac.grado_id = s.grado_id)
 AND (ac.sexo IS NULL OR ac.sexo = a.sexo)
WHERE m.id = @matricula_id
  AND ac.actividad_id = @actividad_id AND ac.concepto_id = @concepto_id
ORDER BY ac.seccion_id IS NULL, ac.grado_id IS NULL, ac.sexo IS NULL
LIMIT 1;
```

### Hijos que puede ver un encargado, con todos sus años

```sql
SELECT al.id, al.nombres, al.apellidos, pl.nombre AS periodo,
       g.nombre AS grado, s.nombre AS seccion, m.id AS matricula_id
FROM usuarios u
JOIN usuario_roles r ON r.usuario_id = u.id AND r.rol = 'encargado'
JOIN alumno_encargados ae
  ON ae.encargado_id = u.encargado_id AND ae.acceso_en_linea = 1
JOIN alumnos al ON al.id = ae.alumno_id
JOIN matriculas m ON m.alumno_id = al.id
JOIN secciones s ON s.id = m.seccion_id
JOIN grados g ON g.id = s.grado_id
JOIN periodos_lectivos pl ON pl.id = m.periodo_id
WHERE u.id = @usuario_id AND u.activo = 1
ORDER BY al.apellidos, al.nombres, pl.fecha_inicio DESC;
```
