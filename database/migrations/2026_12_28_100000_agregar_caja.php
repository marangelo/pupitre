<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Modelo v16: caja (turnos_caja, turno_conteos, caja_salidas) y pagos en dólares
 * (pagos.turno_id, moneda, monto_recibido, tipo_cambio, vuelto).
 *
 * Una base instalada con el script v16 ya lo tiene: entonces no hace nada. Mismo SQL que
 * db/db_colegio_mysql57.sql (sin CHECK: compatible con MySQL 5.7). No borra ni recrea tablas.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pagos') || ! Schema::hasTable('usuarios')) {
            return;
        }

        if (! Schema::hasTable('turnos_caja')) {
            DB::statement(<<<'SQL'
                CREATE TABLE `turnos_caja` (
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
                    PRIMARY KEY(`id`),
                    INDEX `idx_turnos_caja_usuario` (`usuario_id`),
                    INDEX `idx_turnos_caja_abierto_en` (`abierto_en`),
                    FOREIGN KEY(`usuario_id`) REFERENCES `usuarios`(`id`),
                    FOREIGN KEY(`abierto_por`) REFERENCES `usuarios`(`id`),
                    FOREIGN KEY(`cerrado_por`) REFERENCES `usuarios`(`id`),
                    FOREIGN KEY(`revisado_por`) REFERENCES `usuarios`(`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                COMMENT='Apertura y cierre de caja. Regla: una sola caja abierta por usuario; sin caja abierta no se registran pagos. Fondo y contado se calculan de turno_conteos'
                SQL);
        }

        if (! Schema::hasTable('turno_conteos')) {
            DB::statement(<<<'SQL'
                CREATE TABLE `turno_conteos` (
                    `turno_id` INTEGER NOT NULL,
                    `momento` ENUM('apertura', 'cierre') NOT NULL,
                    `moneda` ENUM('NIO', 'USD') NOT NULL,
                    `denominacion` DECIMAL(10,2) NOT NULL COMMENT 'Valor del billete o moneda: 1000, 500… 0.25',
                    `cantidad` INTEGER NOT NULL,
                    PRIMARY KEY(`turno_id`, `momento`, `moneda`, `denominacion`),
                    FOREIGN KEY(`turno_id`) REFERENCES `turnos_caja`(`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                COMMENT='Conteo del efectivo por billetes y monedas al abrir (fondo) y al cerrar'
                SQL);
        }

        if (! Schema::hasTable('caja_salidas')) {
            DB::statement(<<<'SQL'
                CREATE TABLE `caja_salidas` (
                    `id` INTEGER AUTO_INCREMENT,
                    `turno_id` INTEGER NOT NULL,
                    `moneda` ENUM('NIO', 'USD') NOT NULL DEFAULT 'NIO',
                    `monto` DECIMAL(10,2) NOT NULL,
                    `motivo` VARCHAR(150) NOT NULL COMMENT 'Ej.: depósito al banco, entrega a dirección, gasto menor',
                    `registrado_por` INTEGER NOT NULL,
                    `registrado_en` DATETIME NOT NULL,
                    `anulado` BOOLEAN NOT NULL DEFAULT false COMMENT 'Se anula, no se borra',
                    PRIMARY KEY(`id`),
                    INDEX `idx_caja_salidas_turno` (`turno_id`),
                    FOREIGN KEY(`turno_id`) REFERENCES `turnos_caja`(`id`),
                    FOREIGN KEY(`registrado_por`) REFERENCES `usuarios`(`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                COMMENT='Efectivo que sale de la caja durante el turno. Se resta de lo esperado al cerrar'
                SQL);
        }

        $columnas = [
            'turno_id' => "ADD COLUMN `turno_id` INTEGER COMMENT 'Caja en la que se recibió. Vacío solo en recibos anteriores a la caja'",
            'moneda' => "ADD COLUMN `moneda` ENUM('NIO', 'USD') NOT NULL DEFAULT 'NIO' COMMENT 'Moneda en que pagó. Dólares solo en efectivo'",
            'monto_recibido' => "ADD COLUMN `monto_recibido` DECIMAL(10,2) COMMENT 'Lo que entregó, en la moneda del pago (efectivo). Vacío = el monto exacto'",
            'tipo_cambio' => "ADD COLUMN `tipo_cambio` DECIMAL(10,4) COMMENT 'C$ por US$1, copiado del turno; solo si moneda = USD'",
            'vuelto' => "ADD COLUMN `vuelto` DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT 'Vuelto entregado, siempre en córdobas'",
        ];
        foreach ($columnas as $columna => $sql) {
            if (! Schema::hasColumn('pagos', $columna)) {
                DB::statement("ALTER TABLE `pagos` {$sql}");
                if ($columna === 'turno_id') {
                    DB::statement('CREATE INDEX `idx_pagos_turno` ON `pagos` (`turno_id`)');
                    DB::statement('ALTER TABLE `pagos` ADD FOREIGN KEY(`turno_id`) REFERENCES `turnos_caja`(`id`)');
                }
            }
        }
        DB::statement("ALTER TABLE `pagos` COMMENT = 'Recibo. Su total (en C$) es la suma de pago_detalles'");
    }

    public function down(): void
    {
        // Sin vuelta atrás automática: quitar la caja borraría recibos ligados a ella (regla 6).
    }
};
