<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Models\Usuario;
use App\Support\Orden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use PDOException;

/**
 * Cuentas de acceso (solo administrador).
 *
 * Reglas (docs/reglas-de-negocio.md, Permisos):
 *  - los usuarios se desactivan, no se borran;
 *  - el administrador restablece las contraseñas: pone una clave temporal y la
 *    persona la cambia al entrar (no hay "Olvidé mi contraseña");
 *  - nadie se desactiva ni se quita el rol de administrador a sí mismo.
 */
class UsuarioController extends Controller
{
    private const POR_PAGINA = [10, 25, 50];

    private const FILTROS = ['todos', 'activos', 'inactivos'];

    // Campo del encabezado => columna real (nunca llega a SQL lo que manda el usuario).
    private const ORDENES = ['nombre' => 'nombre', 'acceso' => 'ultimo_acceso', 'creado' => 'creado_en'];

    public function index(Request $request)
    {
        return view('usuarios.index', ['listado' => $this->listado($request)]);
    }

    /** Fragmento HTML de resultados (se carga con fetch). */
    public function buscar(Request $request)
    {
        return view('usuarios._resultados', $this->listado($request));
    }

    public function create()
    {
        return view('usuarios.form', ['usuario' => new Usuario, 'roles' => Rol::asignablesDesdeUsuarios(), 'elegidos' => []]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        $clave = Usuario::claveTemporal();
        $usuario = DB::transaction(function () use ($datos, $clave) {
            $usuario = Usuario::create([
                'nombre' => $datos['nombre'],
                'correo' => $datos['correo'],
                'contrasena_hash' => $clave,
                'debe_cambiar_contrasena' => true,
            ]);
            $usuario->sincronizarRoles($datos['roles']);

            return $usuario;
        });

        return redirect()->route('usuarios.index')->with('clave_temporal', [
            'titulo' => 'Usuario creado',
            'nombre' => $usuario->nombre,
            'correo' => $usuario->correo,
            'clave' => $clave,
        ]);
    }

    public function edit(Usuario $usuario)
    {
        return view('usuarios.form', [
            'usuario' => $usuario,
            'roles' => Rol::asignablesDesdeUsuarios(),
            'elegidos' => array_map(fn (Rol $r) => $r->value, $usuario->listaRoles()),
        ]);
    }

    public function update(Request $request, Usuario $usuario)
    {
        $datos = $this->validar($request, $usuario);

        if ($usuario->is($request->user()) && ! in_array(Rol::Administrador, $datos['roles'], true)) {
            return back()->withInput()->withErrors(['roles' => 'No puedes quitarte el rol de administrador.']);
        }

        DB::transaction(function () use ($usuario, $datos) {
            $usuario->update(['nombre' => $datos['nombre'], 'correo' => $datos['correo']]);

            // Docente y encargado no se manejan aquí: se conservan si ya los tenía.
            $fijos = array_values(array_filter($usuario->listaRoles(), fn (Rol $r) => ! in_array($r, Rol::asignablesDesdeUsuarios(), true)));
            $usuario->sincronizarRoles([...$fijos, ...$datos['roles']]);
        });

        return redirect()->route('usuarios.index')->with('ok', "Se guardaron los cambios de {$usuario->nombre}.");
    }

    /** Clave temporal nueva; la persona la cambia al entrar. */
    public function restablecer(Request $request, Usuario $usuario)
    {
        if ($usuario->is($request->user())) {
            return back()->with('aviso', 'Para tu propia cuenta usa "Cambiar contraseña".');
        }

        $clave = $usuario->restablecerContrasena();

        return back()->with('clave_temporal', [
            'titulo' => 'Contraseña restablecida',
            'nombre' => $usuario->nombre,
            'correo' => $usuario->correo,
            'clave' => $clave,
        ]);
    }

    /** Activa o desactiva (nunca borra). */
    public function estado(Request $request, Usuario $usuario)
    {
        $activo = $request->boolean('activo');

        if (! $activo && $usuario->is($request->user())) {
            return back()->with('aviso', 'No puedes desactivar tu propia cuenta.');
        }

        $usuario->forceFill(['activo' => $activo])->save();

        return back()->with('ok', $activo ? "Se activó a {$usuario->nombre}." : "Se desactivó a {$usuario->nombre}. Ya no puede iniciar sesión.");
    }

    /** @return array{nombre:string, correo:string, roles:list<Rol>} */
    private function validar(Request $request, ?Usuario $usuario = null): array
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'correo' => ['required', 'string', 'email', 'max:150', Rule::unique('usuarios', 'correo')->ignore($usuario?->id)],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [Rule::in(array_map(fn (Rol $r) => $r->value, Rol::asignablesDesdeUsuarios()))],
        ], [
            'roles.required' => 'Elige al menos un rol.',
            'correo.unique' => 'Ya hay un usuario con ese correo.',
        ]);

        return [
            'nombre' => trim($datos['nombre']),
            'correo' => mb_strtolower(trim($datos['correo'])),
            'roles' => array_map(fn (string $r) => Rol::from($r), $datos['roles']),
        ];
    }

    /** @return array<string, mixed> */
    private function listado(Request $request): array
    {
        $q = trim((string) $request->query('q', ''));
        $f = (string) $request->query('f', 'todos');
        $f = in_array($f, self::FILTROS, true) ? $f : 'todos';
        $per = (int) $request->query('per', self::POR_PAGINA[0]);
        $per = in_array($per, self::POR_PAGINA, true) ? $per : self::POR_PAGINA[0];
        $orden = Orden::desde($request, array_keys(self::ORDENES));

        $datos = ['q' => $q, 'f' => $f, 'per' => $per, 'orden' => $orden, 'usuarios' => null, 'contadores' => null, 'error' => false, 'yo' => $request->user()];

        try {
            $base = Usuario::query()->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('nombre', 'like', '%'.$q.'%')
                ->orWhere('correo', 'like', '%'.$q.'%')));

            $datos['contadores'] = [
                'todos' => (clone $base)->count(),
                'activos' => (clone $base)->where('activo', true)->count(),
                'inactivos' => (clone $base)->where('activo', false)->count(),
            ];

            $datos['usuarios'] = $base
                ->with('roles')
                ->when($f === 'activos', fn (Builder $b) => $b->where('activo', true))
                ->when($f === 'inactivos', fn (Builder $b) => $b->where('activo', false))
                ->orderBy($orden ? self::ORDENES[$orden->campo] : 'nombre', $orden?->dir() ?? 'asc')
                ->orderBy('id')
                ->paginate($per)
                ->withQueryString();
        } catch (QueryException|PDOException $e) {
            Log::error('Usuarios: '.$e->getMessage());
            $datos['error'] = true;
        }

        return $datos;
    }
}
