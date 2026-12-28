<?php

namespace App\Models;

use App\Enums\Rol;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Cuenta de acceso (tabla usuarios del modelo del colegio, no la users de Laravel).
 *
 * @property int $id
 * @property string $nombre
 * @property string $correo
 * @property bool $activo
 * @property bool $debe_cambiar_contrasena
 * @property Carbon|null $ultimo_acceso
 * @property Carbon $creado_en
 */
class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory;

    protected $table = 'usuarios';

    // Solo existe creado_en (lo pone MySQL); no hay columna de modificación.
    const CREATED_AT = 'creado_en';

    const UPDATED_AT = null;

    // La clave está en contrasena_hash; no hay "recordarme" (sin columna de token).
    protected $authPasswordName = 'contrasena_hash';

    protected $rememberTokenName = null;

    protected $fillable = ['nombre', 'correo', 'contrasena_hash', 'activo', 'debe_cambiar_contrasena'];

    protected $hidden = ['contrasena_hash'];

    protected $attributes = [
        'activo' => true,
        'debe_cambiar_contrasena' => true,
    ];

    protected function casts(): array
    {
        return [
            // Al asignar texto plano se guarda con hash (bcrypt).
            'contrasena_hash' => 'hashed',
            'activo' => 'boolean',
            'debe_cambiar_contrasena' => 'boolean',
            'ultimo_acceso' => 'datetime',
            'creado_en' => 'datetime',
        ];
    }

    /** @return HasMany<UsuarioRol, $this> */
    public function roles(): HasMany
    {
        return $this->hasMany(UsuarioRol::class, 'usuario_id');
    }

    /** Cajas (turnos) de este usuario. @return HasMany<TurnoCaja, $this> */
    public function turnos(): HasMany
    {
        return $this->hasMany(TurnoCaja::class, 'usuario_id');
    }

    /** Expediente del docente, si la cuenta es de un docente (docente_id). @return BelongsTo<Docente, $this> */
    public function docente(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'docente_id');
    }

    /** Expediente del encargado, si la cuenta es de un padre, madre o tutor (encargado_id). @return BelongsTo<Encargado, $this> */
    public function encargado(): BelongsTo
    {
        return $this->belongsTo(Encargado::class, 'encargado_id');
    }

    /** @return list<Rol> */
    public function listaRoles(): array
    {
        return $this->roles->map(fn (UsuarioRol $r) => $r->rol)->sortBy(fn (Rol $r) => $r->etiqueta())->values()->all();
    }

    public function tieneRol(Rol|string ...$roles): bool
    {
        $tiene = $this->roles->map(fn (UsuarioRol $r) => $r->rol->value);

        foreach ($roles as $rol) {
            if ($tiene->contains($rol instanceof Rol ? $rol->value : $rol)) {
                return true;
            }
        }

        return false;
    }

    /** Deja exactamente estos roles. @param  list<Rol>  $roles */
    public function sincronizarRoles(array $roles): void
    {
        $valores = array_values(array_unique(array_map(fn (Rol $r) => $r->value, $roles)));

        $this->roles()->whereNotIn('rol', $valores)->delete();
        foreach (array_diff($valores, $this->roles()->pluck('rol')->map(fn ($r) => $r instanceof Rol ? $r->value : $r)->all()) as $valor) {
            $this->roles()->create(['rol' => $valor]);
        }

        $this->unsetRelation('roles');
    }

    /**
     * Pone una clave temporal (la que el administrador entrega a la persona)
     * y obliga a cambiarla al iniciar sesión. Devuelve la clave en texto plano.
     */
    public function restablecerContrasena(): string
    {
        $clave = self::claveTemporal();
        $this->forceFill(['contrasena_hash' => Hash::make($clave), 'debe_cambiar_contrasena' => true])->save();

        return $clave;
    }

    /** 10 caracteres sin los que se confunden al dictarlos (0/O, 1/l/I). */
    public static function claveTemporal(): string
    {
        $abc = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $clave = '';
        for ($i = 0; $i < 10; $i++) {
            $clave .= $abc[random_int(0, strlen($abc) - 1)];
        }

        return $clave;
    }

    public function iniciales(): string
    {
        $partes = preg_split('/\s+/', trim($this->nombre), -1, PREG_SPLIT_NO_EMPTY);

        return mb_strtoupper(mb_substr($partes[0] ?? 'U', 0, 1).mb_substr($partes[1] ?? '', 0, 1));
    }
}
