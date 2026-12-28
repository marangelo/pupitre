-- Base de datos del colegio para MySQL 5.7 y 8.4 (modelo versión 16)
-- Ejecutar sobre una base de datos vacía
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `periodos_lectivos` (
	`id` INTEGER AUTO_INCREMENT,
	`nombre` VARCHAR(50) NOT NULL UNIQUE COMMENT 'Ej.: 2027',
	`fecha_inicio` DATE NOT NULL,
	`fecha_fin` DATE NOT NULL,
	`nota_minima` DECIMAL(5,2) NOT NULL DEFAULT 60 COMMENT 'Nota para aprobar',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `grados` (
	`id` INTEGER AUTO_INCREMENT,
	`nombre` VARCHAR(50) NOT NULL UNIQUE COMMENT 'Ej.: Primero',
	`orden` INTEGER NOT NULL UNIQUE COMMENT 'Para ordenar y promover al grado siguiente',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `secciones` (
	`id` INTEGER AUTO_INCREMENT,
	`grado_id` INTEGER NOT NULL,
	`periodo_id` INTEGER NOT NULL,
	`nombre` VARCHAR(10) NOT NULL COMMENT 'Ej.: A, B',
	`cupo_maximo` INTEGER NOT NULL DEFAULT 30,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE UNIQUE INDEX `uq_secciones_grado_periodo_nombre`
ON `secciones` (`grado_id`, `periodo_id`, `nombre`);
CREATE UNIQUE INDEX `uq_secciones_id_periodo`
ON `secciones` (`id`, `periodo_id`);


CREATE TABLE IF NOT EXISTS `materias` (
	`id` INTEGER AUTO_INCREMENT,
	`codigo` VARCHAR(20) NOT NULL UNIQUE,
	`nombre` VARCHAR(100) NOT NULL,
	`escala_id` INTEGER NOT NULL COMMENT 'Escala con la que se obtiene su nota cualitativa',
	`orden_boletin` INTEGER NOT NULL COMMENT 'Posición en el boletín',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `grado_materias` (
	`grado_id` INTEGER NOT NULL,
	`materia_id` INTEGER NOT NULL,
	PRIMARY KEY(`grado_id`, `materia_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Plan de estudio: qué materias lleva cada grado';


CREATE TABLE IF NOT EXISTS `alumnos` (
	`id` INTEGER AUTO_INCREMENT,
	`codigo` VARCHAR(20) NOT NULL UNIQUE COMMENT 'Código interno del colegio',
	`documento` VARCHAR(30) UNIQUE COMMENT 'Documento de identidad o partida de nacimiento. Ayuda a no registrar dos veces al mismo alumno',
	`nombres` VARCHAR(100) NOT NULL,
	`apellidos` VARCHAR(100) NOT NULL,
	`fecha_nacimiento` DATE NOT NULL,
	`sexo` ENUM('femenino', 'masculino') NOT NULL,
	`direccion` VARCHAR(255),
	`foto_ruta` VARCHAR(255) COMMENT 'Ruta o enlace de la foto; la imagen se guarda fuera de la base',
	`activo` BOOLEAN NOT NULL DEFAULT true,
	`creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE INDEX `idx_alumnos_apellidos_nombres`
ON `alumnos` (`apellidos`, `nombres`);


CREATE TABLE IF NOT EXISTS `encargados` (
	`id` INTEGER AUTO_INCREMENT,
	`documento` VARCHAR(30) UNIQUE COMMENT 'Documento de identidad',
	`nombres` VARCHAR(100) NOT NULL,
	`apellidos` VARCHAR(100) NOT NULL,
	`telefono` VARCHAR(20) NOT NULL,
	`correo` VARCHAR(150),
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `alumno_encargados` (
	`alumno_id` INTEGER NOT NULL,
	`encargado_id` INTEGER NOT NULL,
	`parentesco` VARCHAR(30) NOT NULL COMMENT 'Ej.: madre, padre, abuelo',
	`es_principal` BOOLEAN NOT NULL DEFAULT false,
	`acceso_en_linea` BOOLEAN NOT NULL DEFAULT true COMMENT 'Si puede consultar en línea la información de este alumno',
	PRIMARY KEY(`alumno_id`, `encargado_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Permite hermanos con el mismo encargado y varios encargados por alumno';


CREATE TABLE IF NOT EXISTS `docentes` (
	`id` INTEGER AUTO_INCREMENT,
	`documento` VARCHAR(30) NOT NULL UNIQUE,
	`nombres` VARCHAR(100) NOT NULL,
	`apellidos` VARCHAR(100) NOT NULL,
	`fecha_nacimiento` DATE,
	`sexo` ENUM('femenino', 'masculino'),
	`direccion` VARCHAR(255),
	`telefono` VARCHAR(20),
	`correo` VARCHAR(150) UNIQUE,
	`foto_ruta` VARCHAR(255) COMMENT 'Ruta o enlace de la foto; la imagen se guarda fuera de la base',
	`especialidad` VARCHAR(100) COMMENT 'Título o especialidad',
	`fecha_ingreso` DATE COMMENT 'Cuándo empezó en el colegio',
	`fecha_salida` DATE COMMENT 'Vacío = sigue en el colegio',
	`contacto_emergencia` VARCHAR(150) COMMENT 'Nombre de la persona a llamar',
	`telefono_emergencia` VARCHAR(20),
	`activo` BOOLEAN NOT NULL DEFAULT true,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `matriculas` (
	`id` INTEGER AUTO_INCREMENT,
	`alumno_id` INTEGER NOT NULL,
	`seccion_id` INTEGER NOT NULL,
	`periodo_id` INTEGER NOT NULL,
	`fecha_matricula` DATE NOT NULL,
	`tipo` ENUM('nuevo', 'continuidad', 'reingreso', 'traslado') NOT NULL DEFAULT 'nuevo',
	`estado` ENUM('pendiente', 'activa', 'retirada', 'finalizada') NOT NULL DEFAULT 'pendiente',
	`colegio_procedencia` VARCHAR(150) COMMENT 'Para traslados: de qué colegio viene',
	`fecha_retiro` DATE COMMENT 'Solo si se retiró durante el año',
	`motivo_retiro` VARCHAR(150),
	`observaciones` TEXT,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registra el ingreso del alumno a una sección en un periodo';


CREATE UNIQUE INDEX `uq_matriculas_alumno_periodo`
ON `matriculas` (`alumno_id`, `periodo_id`);
CREATE INDEX `idx_matriculas_seccion`
ON `matriculas` (`seccion_id`);


CREATE TABLE IF NOT EXISTS `asignaciones` (
	`id` INTEGER AUTO_INCREMENT,
	`seccion_id` INTEGER NOT NULL,
	`materia_id` INTEGER NOT NULL,
	`docente_id` INTEGER NOT NULL,
	`fecha_inicio` DATE NOT NULL COMMENT 'Primer día en que imparte la materia',
	`fecha_fin` DATE COMMENT 'Último día en que la imparte. Vacío = docente actual',
	`motivo_fin` VARCHAR(100) COMMENT 'Ej.: retiro voluntario, licencia, cambio de sección',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historial de qué docente imparte cada materia en cada sección. Regla: un solo docente a la vez por materia y sección';


CREATE UNIQUE INDEX `uq_asignaciones_seccion_materia_fecha_inicio`
ON `asignaciones` (`seccion_id`, `materia_id`, `fecha_inicio`);
CREATE INDEX `idx_asignaciones_docente`
ON `asignaciones` (`docente_id`);


CREATE TABLE IF NOT EXISTS `seccion_guias` (
	`id` INTEGER AUTO_INCREMENT,
	`seccion_id` INTEGER NOT NULL,
	`docente_id` INTEGER NOT NULL,
	`fecha_inicio` DATE NOT NULL,
	`fecha_fin` DATE COMMENT 'Vacío = docente guía actual',
	`motivo_fin` VARCHAR(100) COMMENT 'Ej.: retiro voluntario, licencia, cambio de sección',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historial del docente guía de cada sección. Regla: un solo guía a la vez por sección';


CREATE UNIQUE INDEX `uq_seccion_guias_seccion_fecha_inicio`
ON `seccion_guias` (`seccion_id`, `fecha_inicio`);
CREATE INDEX `idx_seccion_guias_docente`
ON `seccion_guias` (`docente_id`);


CREATE TABLE IF NOT EXISTS `semestres` (
	`id` INTEGER AUTO_INCREMENT,
	`periodo_id` INTEGER NOT NULL,
	`numero` INTEGER NOT NULL COMMENT '1 o 2',
	`fecha_inicio` DATE NOT NULL,
	`fecha_fin` DATE NOT NULL,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nota del semestre = promedio de sus 2 cortes. Nota final = promedio de los 4 cortes, redondeado solo al final. Se calculan, no se guardan';


CREATE UNIQUE INDEX `uq_semestres_periodo_numero`
ON `semestres` (`periodo_id`, `numero`);


CREATE TABLE IF NOT EXISTS `cortes` (
	`id` INTEGER AUTO_INCREMENT,
	`semestre_id` INTEGER NOT NULL,
	`numero` INTEGER NOT NULL COMMENT 'De 1 a 4, como en el boletín',
	`fecha_inicio` DATE NOT NULL,
	`fecha_fin` DATE NOT NULL,
	`cerrado` BOOLEAN NOT NULL DEFAULT false COMMENT 'Si está cerrado, el docente ya no puede cambiar notas',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE UNIQUE INDEX `uq_cortes_semestre_numero`
ON `cortes` (`semestre_id`, `numero`);


CREATE TABLE IF NOT EXISTS `componentes_nota` (
	`id` INTEGER AUTO_INCREMENT,
	`periodo_id` INTEGER NOT NULL,
	`nombre` VARCHAR(50) NOT NULL COMMENT 'Ej.: Acumulativo, Examen',
	`porcentaje` DECIMAL(5,2) NOT NULL COMMENT 'Ej.: 70 y 30',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cuánto vale cada parte de la nota de un corte. Se define por año. Regla: los porcentajes de un mismo año deben sumar 100';


CREATE UNIQUE INDEX `uq_componentes_nota_periodo_nombre`
ON `componentes_nota` (`periodo_id`, `nombre`);


CREATE TABLE IF NOT EXISTS `evaluaciones` (
	`id` INTEGER AUTO_INCREMENT,
	`seccion_id` INTEGER NOT NULL,
	`materia_id` INTEGER NOT NULL,
	`corte_id` INTEGER NOT NULL,
	`componente_id` INTEGER NOT NULL COMMENT 'Indica si suma al acumulativo o al examen',
	`nombre` VARCHAR(100) NOT NULL COMMENT 'Ej.: Tarea 1, Exposición, Examen',
	`fecha` DATE,
	`puntaje_maximo` DECIMAL(5,2) NOT NULL COMMENT 'Ej.: tarea de 10 puntos',
	`creado_por` INTEGER NOT NULL COMMENT 'Usuario que la creó',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tareas, asignaciones y exámenes que crea el docente. Reglas: solo si tiene la asignación vigente de esa sección y materia; sección, corte y componente deben ser del mismo año';


CREATE UNIQUE INDEX `uq_evaluaciones_seccion_materia_corte_nombre`
ON `evaluaciones` (`seccion_id`, `materia_id`, `corte_id`, `nombre`);


CREATE TABLE IF NOT EXISTS `calificaciones` (
	`id` INTEGER AUTO_INCREMENT,
	`evaluacion_id` INTEGER NOT NULL,
	`matricula_id` INTEGER NOT NULL COMMENT 'Identifica al alumno y el año',
	`puntos` DECIMAL(5,2) NOT NULL,
	`observacion` VARCHAR(255),
	`registrado_por` INTEGER NOT NULL COMMENT 'Usuario que ingresó la nota',
	`registrado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	`modificado_por` INTEGER COMMENT 'Último usuario que la cambió',
	`modificado_en` TIMESTAMP NULL DEFAULT NULL,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Puntos de cada alumno en cada evaluación. Nota del corte = suma, por componente, de (puntos obtenidos / puntos posibles) x porcentaje. Una evaluación sin calificar cuenta como 0. Reglas: los puntos no superan el puntaje máximo; el alumno debe ser de la sección evaluada';


CREATE UNIQUE INDEX `uq_calificaciones_evaluacion_matricula`
ON `calificaciones` (`evaluacion_id`, `matricula_id`);
CREATE INDEX `idx_calificaciones_matricula`
ON `calificaciones` (`matricula_id`);


CREATE TABLE IF NOT EXISTS `escalas` (
	`id` INTEGER AUTO_INCREMENT,
	`nombre` VARCHAR(80) NOT NULL UNIQUE COMMENT 'Ej.: Escala de Calificaciones, Desempeño Personal y Ciudadano',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `escala_niveles` (
	`id` INTEGER AUTO_INCREMENT,
	`escala_id` INTEGER NOT NULL,
	`codigo` VARCHAR(5) NOT NULL COMMENT 'Ej.: AA, AS, AE, AF, AI',
	`nombre` VARCHAR(50) NOT NULL COMMENT 'Ej.: Aprendizaje Avanzado',
	`minimo` INTEGER NOT NULL,
	`maximo` INTEGER NOT NULL,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Convierte la nota cuantitativa (ya redondeada) en cualitativa. Regla: los rangos de una escala no se cruzan ni dejan huecos';


CREATE UNIQUE INDEX `uq_escala_niveles_escala_codigo`
ON `escala_niveles` (`escala_id`, `codigo`);
CREATE UNIQUE INDEX `uq_escala_niveles_escala_minimo`
ON `escala_niveles` (`escala_id`, `minimo`);


CREATE TABLE IF NOT EXISTS `asistencias_corte` (
	`id` INTEGER AUTO_INCREMENT,
	`matricula_id` INTEGER NOT NULL,
	`corte_id` INTEGER NOT NULL,
	`porcentaje_asistencia` DECIMAL(5,2) NOT NULL,
	`porcentaje_puntualidad` DECIMAL(5,2) NOT NULL,
	`inasistencias` INTEGER NOT NULL DEFAULT 0,
	`registrado_por` INTEGER NOT NULL COMMENT 'Usuario que la ingresó',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Totales por corte que el docente guía obtiene de su control físico de asistencia';


CREATE UNIQUE INDEX `uq_asistencias_corte_matricula_corte`
ON `asistencias_corte` (`matricula_id`, `corte_id`);


CREATE TABLE IF NOT EXISTS `usuarios` (
	`id` INTEGER AUTO_INCREMENT,
	`nombre` VARCHAR(150) NOT NULL,
	`correo` VARCHAR(150) NOT NULL UNIQUE COMMENT 'Con este correo inicia sesión',
	`contrasena_hash` VARCHAR(255) NOT NULL COMMENT 'Contraseña cifrada, nunca en texto normal',
	`docente_id` INTEGER UNIQUE COMMENT 'Solo si el usuario es docente',
	`encargado_id` INTEGER UNIQUE COMMENT 'Solo si el usuario es padre, madre o tutor',
	`activo` BOOLEAN NOT NULL DEFAULT true COMMENT 'Al retirarse se desactiva, no se borra. Inactivo no puede iniciar sesión',
	`debe_cambiar_contrasena` BOOLEAN NOT NULL DEFAULT true COMMENT 'La clave la puso el administrador: se cambia al iniciar sesión',
	`ultimo_acceso` TIMESTAMP NULL DEFAULT NULL COMMENT 'Último inicio de sesión. Vacío = nunca ha entrado',
	`creado_en` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS `usuario_roles` (
	`usuario_id` INTEGER NOT NULL,
	`rol` ENUM('administrador', 'docente', 'caja', 'encargado') NOT NULL,
	PRIMARY KEY(`usuario_id`, `rol`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Una persona puede tener más de un rol, ej.: administrador y docente';


CREATE TABLE IF NOT EXISTS `conceptos_cobro` (
	`id` INTEGER AUTO_INCREMENT,
	`nombre` VARCHAR(100) NOT NULL UNIQUE COMMENT 'Ej.: Matrícula, Papelería, Mensualidad, Transporte de paseo',
	`tipo` ENUM('matricula', 'papeleria', 'mensualidad', 'actividad', 'otro') NOT NULL,
	`activo` BOOLEAN NOT NULL DEFAULT true,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Catálogo de todo lo que el colegio puede cobrar';


CREATE TABLE IF NOT EXISTS `tarifas` (
	`id` INTEGER AUTO_INCREMENT,
	`concepto_id` INTEGER NOT NULL,
	`periodo_id` INTEGER NOT NULL,
	`grado_id` INTEGER NOT NULL,
	`monto` DECIMAL(10,2) NOT NULL,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Precio de matrícula, papelería y mensualidad por grado y año';


CREATE UNIQUE INDEX `uq_tarifas_concepto_periodo_grado`
ON `tarifas` (`concepto_id`, `periodo_id`, `grado_id`);


CREATE TABLE IF NOT EXISTS `actividades` (
	`id` INTEGER AUTO_INCREMENT,
	`periodo_id` INTEGER NOT NULL,
	`nombre` VARCHAR(100) NOT NULL COMMENT 'Ej.: Paseo al museo, Marchas patrias',
	`descripcion` TEXT,
	`fecha` DATE,
	`obligatoria` BOOLEAN NOT NULL DEFAULT false,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Eventos del año. Sus precios están en actividad_costos';


CREATE UNIQUE INDEX `uq_actividades_periodo_nombre`
ON `actividades` (`periodo_id`, `nombre`);


CREATE TABLE IF NOT EXISTS `actividad_costos` (
	`id` INTEGER AUTO_INCREMENT,
	`actividad_id` INTEGER NOT NULL,
	`concepto_id` INTEGER NOT NULL COMMENT 'Ej.: Uniforme de marcha, Traje de abanderado, Transporte',
	`grado_id` INTEGER COMMENT 'Precio para todo un grado. Vacío = no se limita a un grado',
	`seccion_id` INTEGER COMMENT 'Precio para una sola sección. Vacío = no se limita a una sección',
	`sexo` ENUM('femenino', 'masculino') COMMENT 'Vacío = mismo precio para niñas y niños',
	`monto` DECIMAL(10,2) NOT NULL,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Precio de cada concepto de una actividad. Se usa el más específico: sección, luego grado, luego general (ambos vacíos); en cada nivel, primero el del sexo del alumno. El cargo se genera solo a los alumnos que participan. Reglas: no repetir un precio con el mismo alcance; la sección debe ser del mismo periodo que la actividad';


CREATE UNIQUE INDEX `uq_actividad_costos_actividad_concepto_grado_seccion_sexo`
ON `actividad_costos` (`actividad_id`, `concepto_id`, `grado_id`, `seccion_id`, `sexo`);


CREATE TABLE IF NOT EXISTS `cargos` (
	`id` INTEGER AUTO_INCREMENT,
	`matricula_id` INTEGER NOT NULL COMMENT 'Identifica al alumno y el año',
	`concepto_id` INTEGER NOT NULL,
	`actividad_id` INTEGER COMMENT 'Solo si el cargo viene de una actividad',
	`mes` DATE COMMENT 'Solo para mensualidad: primer día del mes que se cobra',
	`descripcion` VARCHAR(150),
	`monto` DECIMAL(10,2) NOT NULL COMMENT 'Copia del precio al generar el cargo; no cambia si sube la tarifa',
	`descuento` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Becas o rebajas',
	`fecha_emision` DATE NOT NULL,
	`fecha_vencimiento` DATE NOT NULL,
	`anulado` BOOLEAN NOT NULL DEFAULT false,
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lo que el alumno DEBE. Saldo = monto - descuento - pagos aplicados no anulados. El saldo se calcula, no se guarda. Regla: matrícula y papelería se cobran una sola vez por matrícula';


CREATE UNIQUE INDEX `uq_cargos_matricula_concepto_mes`
ON `cargos` (`matricula_id`, `concepto_id`, `mes`);
CREATE UNIQUE INDEX `uq_cargos_matricula_concepto_actividad`
ON `cargos` (`matricula_id`, `concepto_id`, `actividad_id`);
CREATE INDEX `idx_cargos_fecha_vencimiento`
ON `cargos` (`fecha_vencimiento`);


CREATE TABLE IF NOT EXISTS `pagos` (
	`id` INTEGER AUTO_INCREMENT,
	`numero_recibo` VARCHAR(30) NOT NULL UNIQUE,
	`encargado_id` INTEGER COMMENT 'Quién pagó, si está registrado',
	`fecha_pago` DATE NOT NULL,
	`metodo` ENUM('efectivo', 'transferencia', 'deposito', 'tarjeta') NOT NULL,
	`referencia` VARCHAR(50) COMMENT 'Número de transferencia o depósito',
	`registrado_por` INTEGER NOT NULL COMMENT 'Usuario de caja que recibió el pago',
	`anulado` BOOLEAN NOT NULL DEFAULT false COMMENT 'Un recibo se anula, no se borra',
	`anulado_por` INTEGER COMMENT 'Usuario que anuló el recibo',
	`observaciones` TEXT,
	`turno_id` INTEGER COMMENT 'Caja en la que se recibió. Vacío solo en recibos anteriores a la caja',
	`moneda` ENUM('NIO', 'USD') NOT NULL DEFAULT 'NIO' COMMENT 'Moneda en que pagó. Dólares solo en efectivo',
	`monto_recibido` DECIMAL(10,2) COMMENT 'Lo que entregó, en la moneda del pago (efectivo). Vacío = el monto exacto',
	`tipo_cambio` DECIMAL(10,4) COMMENT 'C$ por US$1, copiado del turno; solo si moneda = USD',
	`vuelto` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Vuelto entregado, siempre en córdobas',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Recibo. Su total (en C$) es la suma de pago_detalles';


CREATE INDEX `idx_pagos_turno`
ON `pagos` (`turno_id`);


CREATE TABLE IF NOT EXISTS `turnos_caja` (
	`id` INTEGER AUTO_INCREMENT,
	`usuario_id` INTEGER NOT NULL COMMENT 'Cajera dueña de la caja',
	`abierto_por` INTEGER NOT NULL COMMENT 'Quien la abrió: la cajera o un administrador',
	`abierto_en` DATETIME NOT NULL,
	`tipo_cambio` DECIMAL(10,4) NOT NULL COMMENT 'C$ por US$1 para los pagos en dólares de este turno',
	`cerrado_por` INTEGER,
	`cerrado_en` DATETIME COMMENT 'Vacío = la caja está abierta',
	`esperado_cordobas` DECIMAL(12,2) COMMENT 'Al cerrar: efectivo en C$ que debía haber (se guarda: es el acta del cierre)',
	`esperado_dolares` DECIMAL(12,2) COMMENT 'Al cerrar: efectivo en US$ que debía haber',
	`observaciones` TEXT COMMENT 'Nota de la cajera al cerrar',
	`revisado_por` INTEGER COMMENT 'Administrador que revisó el cierre',
	`revisado_en` DATETIME,
	`nota_revision` VARCHAR(255),
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Apertura y cierre de caja. Regla: una sola caja abierta por usuario; sin caja abierta no se registran pagos. Fondo y contado se calculan de turno_conteos';


CREATE INDEX `idx_turnos_caja_usuario`
ON `turnos_caja` (`usuario_id`);
CREATE INDEX `idx_turnos_caja_abierto_en`
ON `turnos_caja` (`abierto_en`);


CREATE TABLE IF NOT EXISTS `turno_conteos` (
	`turno_id` INTEGER NOT NULL,
	`momento` ENUM('apertura', 'cierre') NOT NULL,
	`moneda` ENUM('NIO', 'USD') NOT NULL,
	`denominacion` DECIMAL(10,2) NOT NULL COMMENT 'Valor del billete o moneda: 1000, 500… 0.25',
	`cantidad` INTEGER NOT NULL,
	PRIMARY KEY(`turno_id`, `momento`, `moneda`, `denominacion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Conteo del efectivo por billetes y monedas al abrir (fondo) y al cerrar';


CREATE TABLE IF NOT EXISTS `caja_salidas` (
	`id` INTEGER AUTO_INCREMENT,
	`turno_id` INTEGER NOT NULL,
	`moneda` ENUM('NIO', 'USD') NOT NULL DEFAULT 'NIO',
	`monto` DECIMAL(10,2) NOT NULL,
	`motivo` VARCHAR(150) NOT NULL COMMENT 'Ej.: depósito al banco, entrega a dirección, gasto menor',
	`registrado_por` INTEGER NOT NULL,
	`registrado_en` DATETIME NOT NULL,
	`anulado` BOOLEAN NOT NULL DEFAULT false COMMENT 'Se anula, no se borra',
	PRIMARY KEY(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Efectivo que sale de la caja durante el turno. Se resta de lo esperado al cerrar';


CREATE INDEX `idx_caja_salidas_turno`
ON `caja_salidas` (`turno_id`);


CREATE TABLE IF NOT EXISTS `pago_detalles` (
	`pago_id` INTEGER NOT NULL,
	`cargo_id` INTEGER NOT NULL,
	`monto_aplicado` DECIMAL(10,2) NOT NULL,
	PRIMARY KEY(`pago_id`, `cargo_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Reparte un recibo entre uno o varios cargos. Regla: lo aplicado no debe superar el saldo del cargo';


CREATE INDEX `idx_pago_detalles_cargo`
ON `pago_detalles` (`cargo_id`);


-- Relaciones
ALTER TABLE `secciones`
ADD FOREIGN KEY(`grado_id`) REFERENCES `grados`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `secciones`
ADD FOREIGN KEY(`periodo_id`) REFERENCES `periodos_lectivos`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `seccion_guias`
ADD FOREIGN KEY(`seccion_id`) REFERENCES `secciones`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `seccion_guias`
ADD FOREIGN KEY(`docente_id`) REFERENCES `docentes`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `grado_materias`
ADD FOREIGN KEY(`grado_id`) REFERENCES `grados`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `grado_materias`
ADD FOREIGN KEY(`materia_id`) REFERENCES `materias`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `alumno_encargados`
ADD FOREIGN KEY(`alumno_id`) REFERENCES `alumnos`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `alumno_encargados`
ADD FOREIGN KEY(`encargado_id`) REFERENCES `encargados`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `matriculas`
ADD FOREIGN KEY(`alumno_id`) REFERENCES `alumnos`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `matriculas`
ADD FOREIGN KEY(`seccion_id`, `periodo_id`) REFERENCES `secciones`(`id`, `periodo_id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `asignaciones`
ADD FOREIGN KEY(`seccion_id`) REFERENCES `secciones`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `asignaciones`
ADD FOREIGN KEY(`materia_id`) REFERENCES `materias`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `asignaciones`
ADD FOREIGN KEY(`docente_id`) REFERENCES `docentes`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `tarifas`
ADD FOREIGN KEY(`concepto_id`) REFERENCES `conceptos_cobro`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `tarifas`
ADD FOREIGN KEY(`periodo_id`) REFERENCES `periodos_lectivos`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `tarifas`
ADD FOREIGN KEY(`grado_id`) REFERENCES `grados`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `actividades`
ADD FOREIGN KEY(`periodo_id`) REFERENCES `periodos_lectivos`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `actividad_costos`
ADD FOREIGN KEY(`actividad_id`) REFERENCES `actividades`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `actividad_costos`
ADD FOREIGN KEY(`concepto_id`) REFERENCES `conceptos_cobro`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `actividad_costos`
ADD FOREIGN KEY(`grado_id`) REFERENCES `grados`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `actividad_costos`
ADD FOREIGN KEY(`seccion_id`) REFERENCES `secciones`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `cargos`
ADD FOREIGN KEY(`matricula_id`) REFERENCES `matriculas`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `cargos`
ADD FOREIGN KEY(`concepto_id`) REFERENCES `conceptos_cobro`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `cargos`
ADD FOREIGN KEY(`actividad_id`) REFERENCES `actividades`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `pagos`
ADD FOREIGN KEY(`encargado_id`) REFERENCES `encargados`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `pago_detalles`
ADD FOREIGN KEY(`pago_id`) REFERENCES `pagos`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `pago_detalles`
ADD FOREIGN KEY(`cargo_id`) REFERENCES `cargos`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `pagos`
ADD FOREIGN KEY(`registrado_por`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `pagos`
ADD FOREIGN KEY(`anulado_por`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `semestres`
ADD FOREIGN KEY(`periodo_id`) REFERENCES `periodos_lectivos`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `cortes`
ADD FOREIGN KEY(`semestre_id`) REFERENCES `semestres`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `componentes_nota`
ADD FOREIGN KEY(`periodo_id`) REFERENCES `periodos_lectivos`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `evaluaciones`
ADD FOREIGN KEY(`seccion_id`) REFERENCES `secciones`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `evaluaciones`
ADD FOREIGN KEY(`materia_id`) REFERENCES `materias`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `evaluaciones`
ADD FOREIGN KEY(`corte_id`) REFERENCES `cortes`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `evaluaciones`
ADD FOREIGN KEY(`componente_id`) REFERENCES `componentes_nota`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `evaluaciones`
ADD FOREIGN KEY(`creado_por`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `calificaciones`
ADD FOREIGN KEY(`evaluacion_id`) REFERENCES `evaluaciones`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `calificaciones`
ADD FOREIGN KEY(`matricula_id`) REFERENCES `matriculas`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `calificaciones`
ADD FOREIGN KEY(`registrado_por`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `calificaciones`
ADD FOREIGN KEY(`modificado_por`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `materias`
ADD FOREIGN KEY(`escala_id`) REFERENCES `escalas`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `escala_niveles`
ADD FOREIGN KEY(`escala_id`) REFERENCES `escalas`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `asistencias_corte`
ADD FOREIGN KEY(`matricula_id`) REFERENCES `matriculas`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `asistencias_corte`
ADD FOREIGN KEY(`corte_id`) REFERENCES `cortes`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `asistencias_corte`
ADD FOREIGN KEY(`registrado_por`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `usuarios`
ADD FOREIGN KEY(`docente_id`) REFERENCES `docentes`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `usuarios`
ADD FOREIGN KEY(`encargado_id`) REFERENCES `encargados`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `usuario_roles`
ADD FOREIGN KEY(`usuario_id`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `pagos`
ADD FOREIGN KEY(`turno_id`) REFERENCES `turnos_caja`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `turnos_caja`
ADD FOREIGN KEY(`usuario_id`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `turnos_caja`
ADD FOREIGN KEY(`abierto_por`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `turnos_caja`
ADD FOREIGN KEY(`cerrado_por`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `turnos_caja`
ADD FOREIGN KEY(`revisado_por`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `turno_conteos`
ADD FOREIGN KEY(`turno_id`) REFERENCES `turnos_caja`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `caja_salidas`
ADD FOREIGN KEY(`turno_id`) REFERENCES `turnos_caja`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
ALTER TABLE `caja_salidas`
ADD FOREIGN KEY(`registrado_por`) REFERENCES `usuarios`(`id`)
ON UPDATE NO ACTION ON DELETE NO ACTION;
