<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Orden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use PDOException;

/**
 * Ejemplo del patrón de listado del Cotizador sobre MySQL:
 * index() dibuja la primera página en el servidor y buscar() devuelve solo
 * el fragmento de resultados que pide app.js (initListado) con q, f, per, page, o, d.
 */
class UsuarioController extends Controller
{
    private const POR_PAGINA = [10, 25, 50];

    private const FILTROS = ['todos', 'verificados', 'pendientes'];

    // Campo del encabezado => columna real (nunca llega a SQL lo que manda el usuario).
    private const ORDENES = ['nombre' => 'name', 'email' => 'email', 'creado' => 'created_at'];

    public function index(Request $request)
    {
        return view('usuarios.index', ['listado' => $this->listado($request)]);
    }

    /** Fragmento HTML de resultados (se carga con fetch). */
    public function buscar(Request $request)
    {
        return view('usuarios._resultados', $this->listado($request));
    }

    public function destroy(User $usuario)
    {
        $usuario->delete();

        return back()->with('ok', "Se eliminó a {$usuario->name}.");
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

        $datos = ['q' => $q, 'f' => $f, 'per' => $per, 'orden' => $orden, 'usuarios' => null, 'contadores' => null, 'error' => false];

        try {
            $base = User::query()->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('name', 'like', '%'.$q.'%')
                ->orWhere('email', 'like', '%'.$q.'%')));

            $datos['contadores'] = [
                'todos' => (clone $base)->count(),
                'verificados' => (clone $base)->whereNotNull('email_verified_at')->count(),
                'pendientes' => (clone $base)->whereNull('email_verified_at')->count(),
            ];

            $datos['usuarios'] = $base
                ->when($f === 'verificados', fn (Builder $b) => $b->whereNotNull('email_verified_at'))
                ->when($f === 'pendientes', fn (Builder $b) => $b->whereNull('email_verified_at'))
                ->orderBy($orden ? self::ORDENES[$orden->campo] : 'created_at', $orden?->dir() ?? 'desc')
                ->orderBy('id')
                ->paginate($per)
                ->withQueryString();
        } catch (QueryException|PDOException $e) {
            Log::error('Usuarios MySQL: '.$e->getMessage());
            $datos['error'] = true;
        }

        return $datos;
    }
}
