# Reglas de negocio

## Matrícula

- Un alumno tiene **una sola matrícula por año**, en una sección. La base lo impide si se repite.
- **Un solo paso: Matricular.** Se busca al alumno y la pantalla trae sus datos, su historial y la sección sugerida (el grado siguiente al de su última matrícula, por `grados.orden`; el mismo si se retiró). El alta con todos los datos se hace solo la primera vez (Registrar alumno nuevo, que vuelve a la matrícula).
- **El tipo de ingreso no se pregunta ni se muestra** (decisión del colegio, dic. 2026). La columna `tipo` se llena sola como dato interno: `nuevo` si nunca vino, `continuidad` si vino el año anterior, `reingreso` si vino antes. `traslado` y `colegio_procedencia` quedan sin uso en pantalla.
- "Matricular en grupo" pasa juntos a los alumnos de una sección del año anterior.
- **Nadie reprueba el año** (mandato del colegio, dic. 2026): todos pasan al grado siguiente, aunque tengan clases bajo la nota mínima. El boletín sigue mostrando esas clases, solo como información.
- **Abrir año** (Años lectivos → Abrir año siguiente): un asistente de 6 pasos copia el año anterior (calendario corrido un año al mismo día de la semana, componentes, secciones con cupo, las clases de las materias marcadas con el mismo docente activo en cada sección y, si se marca, los precios, los libros y las actividades elegidas) y se elige el guía de cada sección, que suele cambiar. Los alumnos pasan todos al grado siguiente y el último grado egresa. Todo en una transacción; nada del año anterior se modifica.

- **Estado inicial:** la matrícula nace **activa** (confirmado por el colegio, dic. 2026). Se puede dejar «Pendiente» (lugar reservado) desde Más opciones.
- **Cupo:** ocupan lugar las matrículas pendientes, activas y finalizadas; **la retirada libera su cupo** (confirmado por el colegio, dic. 2026).
- **Retiro:** estado `retirada`, con fecha y motivo. Anular las mensualidades que ya no correspondan.
- **Regreso en el mismo año:** se reactiva la misma matrícula y se vacía la fecha de retiro. Anotar la salida en `observaciones`.

## Docentes

- Se asignan a **sección + materia**. Un mismo docente puede dar materias distintas en grados distintos.
- Solo puede haber un docente a la vez por materia y sección, y un guía a la vez por sección.
- **Relevo:** cerrar las asignaciones con `fecha_fin` y `motivo_fin`, crear las del reemplazo y hacer lo mismo en `seccion_guias` si era guía. Las notas anteriores se conservan.
- Si deja el colegio: `fecha_salida`, `activo = 0` y desactivar su usuario.

## Notas

El año tiene **2 semestres y 4 cortes**. En cada corte el alumno **acumula hasta 100 puntos**: hasta **70 en el acumulativo** (tareas, actividades en clase, etc.) y hasta **30 en el examen** (confirmado dic. 2026). El valor de cada componente se guarda por año en `componentes_nota.porcentaje` y se usa como puntos.

| Nota | Cálculo |
|---|---|
| Corte | Suma de los puntos obtenidos en todas sus evaluaciones (máximo 100). No se escala: si faltan evaluaciones, el alumno lleva menos puntos |
| Semestre | Promedio de sus 2 cortes |
| Final | Promedio de los 4 cortes, **redondeado solo al final** |

- Redondeo: 0.5 sube.
- Una evaluación sin calificar cuenta como 0.
- Lo que valen las evaluaciones de un componente en un corte no puede pasar de su tope (acumulativo 70, examen 30): la aplicación lo valida al crear o editar.
- El docente puede registrar cada tarea o una sola evaluación "Acumulativo" de 70 puntos con el total.
- Se aprueba con **60** (`periodos_lectivos.nota_minima`).
- Con el corte cerrado, el docente no puede cambiar notas.

### Escala cualitativa

Se aplica a la nota ya redondeada.

| Rango | Clases | Desempeño Personal y Ciudadano |
|---|---|---|
| 90-100 | AA Aprendizaje Avanzado | AA Aprendizaje Avanzado |
| 76-89 | AS Aprendizaje Satisfactorio | AS Aprendizaje Satisfactorio |
| 60-75 | **AE** Aprendizaje Elemental | **AF** Aprendizaje Fundamental |
| 0-59 | AI Aprendizaje Inicial | AI Aprendizaje Inicial |

El boletín impreso dice "Menos de 59" para AI, lo que deja el 59 sin nivel. Aquí se trata como AI.

### Caso de prueba: boletín de ejemplo

Notas inventadas con el formato del boletín del colegio (no son de ningún alumno). El sistema debe dar exactamente estos resultados. Hay sumas impares a propósito, para probar el redondeo de .5, y niveles AA, AS y AE.

| Clase | C1 | C2 | Sem. I | C3 | C4 | Sem. II | Final | Nivel |
|---|---|---|---|---|---|---|---|---|
| Creciendo en Valores | 91 | 86 | 89 | 95 | 90 | 93 | 91 | AA |
| Derecho y Dignidad de la Mujer | 78 | 83 | 81 | 88 | 85 | 87 | 84 | AS |
| Educación Física | 97 | 100 | 99 | 94 | 99 | 97 | 98 | AA |
| AEP | 85 | 85 | 85 | 90 | 90 | 90 | 88 | AS |
| Geografía | 71 | 76 | 74 | 80 | 79 | 80 | 77 | AS |
| Lengua y Literatura | 88 | 79 | 84 | 84 | 81 | 83 | 83 | AS |
| Inglés | 64 | 70 | 67 | 73 | 68 | 71 | 69 | AE |
| Taller de arte y cultura | 100 | 95 | 98 | 98 | 100 | 99 | 98 | AA |
| Ciencias Naturales | 75 | 62 | 69 | 81 | 77 | 79 | 74 | AE |
| Matemática | 83 | 90 | 87 | 86 | 95 | 91 | 89 | AS |
| Biblia | 92 | 89 | 91 | 87 | 93 | 90 | 90 | AA |
| Computación | 99 | 96 | 98 | 100 | 97 | 99 | 98 | AA |
| Desempeño Per. y Ciudadano | 87 | 90 | 89 | 92 | 91 | 92 | 90 | AA |

Con notas de un boletín real, el cálculo dio los mismos resultados que el papel salvo diferencias de lectura de la foto. Esas notas no se guardan en el repositorio.

## Asistencia

Por alumno y corte se guarda el porcentaje de asistencia, el de puntualidad y el número de inasistencias. El maestro los obtiene de su control físico.

## Cobros y pagos

| Cobro | Dónde está el precio | Cargos que se generan |
|---|---|---|
| Matrícula, papelería | `tarifas`, por grado y año | Uno al año |
| Mensualidad | `tarifas`, por grado y año | Uno por mes; `mes` = primer día del mes; vence el **10 de ese mes**. Se cobran **12, de enero a diciembre**, aunque las clases terminen en noviembre (confirmado dic. 2026, `cobros.meses`, `cobros.dia_vencimiento_mensualidad`) |
| Actividades y otros cobros (libros, uniforme…) | `actividad_costos` | Uno por concepto, solo a quien participa o lo compra |

- **Cobros del año** (una sola pantalla, administrador): ahí se define qué se cobra y cuánto. Matrícula, papelería y mensualidad se guardan como concepto + `tarifas` (un precio igual para todos se guarda en cada grado). Una actividad u otro cobro se guarda como `actividades` + `actividad_costos`, con un concepto del mismo nombre (tipo actividad u otro) que se reutiliza año tras año. Los precios por sección o por sexo, y cobrar a varios alumnos a la vez, están en "más opciones" (detalle de la actividad).
- **Caja genera los cargos al cobrar:** en Registrar pago ve "¿Falta cobrar algo?" con los cobros del año que el alumno aún no tiene (matrícula, papelería y mensualidades que falten, y cada actividad u otro cobro con precio para él) y los agrega con un toque. El estado de cuenta también puede generarlos.
- **Matrícula anticipada** (confirmado dic. 2026): a fin de año, el alumno que se queda puede pagar la matrícula del año siguiente sin que ese año esté abierto. En Cobros del año se pone su precio (el del año que viene); se guarda como la actividad «Matrícula 2027 (anticipada)» del año en curso, con el concepto `cobros.concepto_anticipada` (tipo otro) y precio 0 para el último grado, que egresa. Caja la ofrece como cualquier otro cobro. Al matricular al alumno en el año siguiente, si tiene ese cargo vigente (no anulado) en el año anterior, no se le genera ni se le ofrece la matrícula; lo que deba queda en su cuenta del año anterior. Abrir año no copia ese cobro. Los alumnos **de nuevo ingreso** no la pagan por adelantado: se registran cuando lleguen y pagan su matrícula al abrirse el año (confirmado dic. 2026: son pocos). Solo se puede poner el precio mientras el año siguiente no exista.
- **La base no genera cargos**: lo hace la aplicación.
- **Precio de una actividad:** se usa el más específico, en este orden: sección, grado, general. En cada nivel, primero el que coincide con el sexo del alumno.
- **Saldo** = monto - descuento - pagos aplicados que no estén anulados.
- **Vencido:** tiene saldo y ya pasó `fecha_vencimiento`.
- Un recibo puede cubrir varios cargos, también de hermanos, y puede ser un abono.
- Recibos y cargos se anulan, no se borran.

### Caja

Confirmado dic. 2026. Lógica en `App\Servicios\Cobros\Caja`; billetes y monedas en `config/caja.php`.

- **Siempre con caja abierta:** sin caja abierta no se registra ningún pago. Cada persona que cobra (rol caja o administrador) tiene su caja, y solo una abierta a la vez. La abre la cajera, o un administrador por ella.
- **Apertura:** se cuenta el fondo por billetes y monedas, en córdobas y en dólares (`turno_conteos`, momento apertura), y se fija el **tipo de cambio** (C$ por US$1), que vale para toda la caja.
- **Pagos en dólares:** solo en efectivo. Se escribe cuántos dólares entregó (`monto_recibido`), se convierte con el tipo de cambio de la caja (copiado a `pagos.tipo_cambio`) y debe alcanzar para el total. El recibo y los cargos siempre van en córdobas.
- **Vuelto:** siempre en córdobas (`pagos.vuelto`). En córdobas, lo entregado es opcional; si se escribe, debe alcanzar.
- **Salidas de efectivo** (`caja_salidas`): depósito al banco, entrega a dirección, gasto menor, con motivo. No pueden dejar la caja en negativo. Se anulan (no se borran) mientras la caja esté abierta.
- **Efectivo que debe haber:**
  - Córdobas = fondo + recibos en efectivo en córdobas − vuelto de los pagos en dólares − salidas en córdobas.
  - Dólares = fondo + dólares recibidos − salidas en dólares.
  - No cuentan los recibos ni las salidas anulados. Transferencias, depósitos y tarjetas se informan, pero no entran al efectivo.
- **Cierre:** lo hace la cajera (o un administrador). Cuenta el efectivo por billetes y monedas (`turno_conteos`, momento cierre). Se guarda lo que debía haber (`esperado_cordobas`, `esperado_dolares`) como **acta del cierre**: es la excepción a «los saldos se calculan», porque anular un recibo después no debe cambiar un cierre ya hecho. La diferencia (faltante o sobrante) se calcula. Una caja cerrada no acepta pagos ni salidas.
- **Revisión:** un administrador marca el cierre como revisado, con una nota opcional. La cajera ve sus cajas; el administrador ve todas.
- Los recibos anteriores a la caja (historial y demo) no tienen `turno_id`.

## Permisos

- **Docente:** su usuario tiene `docente_id` y existe una asignación vigente de esa sección y materia.
- **Encargado:** su usuario tiene `encargado_id`; ve solo a los alumnos vinculados en `alumno_encargados` con `acceso_en_linea = 1`.
- Los usuarios se desactivan, no se borran. Un usuario inactivo no puede iniciar sesión, y si lo desactivan con la sesión abierta, sale.
- Se inicia sesión con el **correo**. Si falla, el mensaje no dice si el correo existe.
- **Contraseña olvidada:** el administrador la restablece. El sistema genera una clave temporal, se muestra una sola vez para entregarla, y la persona debe cambiarla al entrar (`debe_cambiar_contrasena`). Mientras no la cambie, no puede usar nada más.
- Las cuentas nuevas también empiezan con clave temporal.
- Nueva contraseña: mínimo 8 caracteres, con letras y números, distinta de la actual.
- Nadie puede desactivarse, restablecerse la clave ni quitarse el rol de administrador a sí mismo.
- Desde la pantalla Usuarios se asignan los roles **administrador** y **caja**. Las cuentas de docentes y encargados se crean desde su expediente (Personas), con `docente_id` / `encargado_id`. Si el correo ya es de una cuenta sin vincular (p. ej. un administrador que también es docente), se vincula a ella y se le agrega el rol.

## Lo que debe validar la aplicación

### Validaciones que la base no aplica

El script de creación no incluye estos `CHECK` (MySQL 5.7 los ignoraba). Aunque el servidor ya es 8.4, hoy los valida solo la aplicación.

| Tabla | Condición |
|---|---|
| `docentes` | `fecha_salida IS NULL OR fecha_ingreso IS NULL OR fecha_salida >= fecha_ingreso` |
| `matriculas` | `fecha_retiro IS NULL OR fecha_retiro >= fecha_matricula` |
| `asignaciones` | `fecha_fin IS NULL OR fecha_fin >= fecha_inicio` |
| `seccion_guias` | `fecha_fin IS NULL OR fecha_fin >= fecha_inicio` |
| `semestres` | `fecha_fin >= fecha_inicio` |
| `cortes` | `fecha_fin >= fecha_inicio` |
| `componentes_nota` | `porcentaje > 0 AND porcentaje <= 100` |
| `evaluaciones` | `puntaje_maximo > 0` |
| `calificaciones` | `puntos >= 0` |
| `escala_niveles` | `minimo >= 0 AND maximo <= 100 AND minimo <= maximo` |
| `asistencias_corte` | `porcentaje_asistencia >= 0 AND porcentaje_asistencia <= 100` |
| `asistencias_corte` | `porcentaje_puntualidad >= 0 AND porcentaje_puntualidad <= 100` |
| `asistencias_corte` | `inasistencias >= 0` |
| `tarifas` | `monto >= 0` |
| `actividad_costos` | `monto >= 0` |
| `actividad_costos` | `grado_id IS NULL OR seccion_id IS NULL` |
| `cargos` | `monto > 0` |
| `cargos` | `descuento >= 0 AND descuento <= monto` |
| `pago_detalles` | `monto_aplicado > 0` |
| `pagos` | `vuelto >= 0` |
| `pagos` | `moneda = 'NIO' OR (tipo_cambio IS NOT NULL AND tipo_cambio > 0 AND monto_recibido IS NOT NULL)` |
| `turnos_caja` | `tipo_cambio > 0` |
| `turnos_caja` | `cerrado_en IS NULL OR cerrado_en >= abierto_en` |
| `turno_conteos` | `cantidad >= 0` |
| `turno_conteos` | `denominacion > 0` |
| `caja_salidas` | `monto > 0` |

### Reglas entre tablas

| Tabla | Regla |
|---|---|
| `alumnos` | `codigo` lo genera el sistema al registrar: prefijo + correlativo de 7 dígitos (AL0000001; `config/personas.php`). No se escribe ni se edita |
| `secciones` | No superar `cupo_maximo` al matricular |
| `secciones` | Hoy una sección por grado (colegio pequeño, puede crecer: no es regla). Al crear el año se abre la de cada grado (`academico.abrir_seccion_por_grado`); límite opcional en `academico.secciones_por_grado` (null = sin límite) |
| `asignaciones` | Fechas sin cruce para la misma sección y materia; la materia debe estar en el plan del grado |
| `seccion_guias` | Fechas sin cruce para la misma sección |
| `componentes_nota` | Los porcentajes de un año suman 100 |
| `escala_niveles` | Rangos sin cruces ni huecos |
| `evaluaciones` | Sección, corte y componente del mismo año |
| `calificaciones` | Puntos no mayores que `puntaje_maximo`; el alumno pertenece a la sección; corte abierto |
| `actividad_costos` | No repetir un precio con el mismo alcance; la sección es del año de la actividad |
| `cargos` | Matrícula y papelería una sola vez por matrícula |
| `pago_detalles` | Lo aplicado no supera el saldo del cargo |
