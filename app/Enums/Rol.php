<?php

namespace App\Enums;

/** Valores del ENUM usuario_roles.rol (db/colegio.dbml, rol_usuario). */
enum Rol: string
{
    case Administrador = 'administrador';
    case Docente = 'docente';
    case Caja = 'caja';
    case Encargado = 'encargado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Administrador => 'Administrador',
            self::Docente => 'Docente',
            self::Caja => 'Caja',
            self::Encargado => 'Encargado',
        };
    }

    /**
     * Roles que el administrador asigna desde la pantalla Usuarios.
     * Docente y encargado necesitan docente_id / encargado_id: sus cuentas se crearán
     * desde el expediente del docente o del encargado (fase 3).
     *
     * @return list<self>
     */
    public static function asignablesDesdeUsuarios(): array
    {
        return [self::Administrador, self::Caja];
    }
}
