<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Api;

use Biblioteca\Application\Administracion\ConsultarMatrizPermisos;
use Biblioteca\Application\Administracion\GuardarUsuario;
use Biblioteca\Application\Administracion\ListarUsuarios;
use Biblioteca\Application\Catalogo\BuscarMateriales;
use Biblioteca\Application\Catalogo\CambiarEstadoMaterial;
use Biblioteca\Application\Catalogo\GuardarMaterial;
use Biblioteca\Application\Catalogo\SugerirCodigo;
use Biblioteca\Application\Catalogo\VerificarCodigo;
use Biblioteca\Application\Catalogo\VerMaterial;
use Biblioteca\Application\Circulacion\ListarPrestamos;
use Biblioteca\Application\Circulacion\RegistrarDevolucion;
use Biblioteca\Application\Circulacion\RegistrarPrestamo;
use Biblioteca\Application\Circulacion\RegistrarReposicion;
use Biblioteca\Application\Circulacion\RenovarPrestamo;
use Biblioteca\Application\Configuracion\ActualizarReglasPrestamo;
use Biblioteca\Application\Configuracion\ConsultarReglasPrestamo;
use Biblioteca\Application\Consultas\ConsultarAlertas;
use Biblioteca\Application\Consultas\ConsultarHistorial;
use Biblioteca\Application\Consultas\ConsultarMisPrestamos;
use Biblioteca\Application\Consultas\GenerarReporte;
use Biblioteca\Application\Cuentas\CerrarSesion;
use Biblioteca\Application\Cuentas\IniciarSesion;
use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\AuthorizationException;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;
use Biblioteca\Presentation\Http\PhpSessionStore;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;
use Biblioteca\Presentation\View\ViewRenderer;

/**
 * Enrutador REST JSON v1 sobre los mismos Casos de Uso de Application (Clean Architecture).
 */
final class ApiRouter
{
    public function __construct(
        private readonly \PDO $pdo,
        private readonly UsuarioRepositoryInterface $usuariosRepo,
        private readonly PhpSessionStore $session,
        private readonly ClockInterface $clock,
        private readonly ViewRenderer $view,
        private readonly string $urlBase,
        private readonly IniciarSesion $iniciarSesion,
        private readonly CerrarSesion $cerrarSesion,
        private readonly BuscarMateriales $buscarMateriales,
        private readonly VerMaterial $verMaterial,
        private readonly GuardarMaterial $guardarMaterial,
        private readonly CambiarEstadoMaterial $cambiarEstadoMaterial,
        private readonly SugerirCodigo $sugerirCodigo,
        private readonly VerificarCodigo $verificarCodigo,
        private readonly ListarPrestamos $listarPrestamos,
        private readonly RegistrarPrestamo $registrarPrestamo,
        private readonly RegistrarDevolucion $registrarDevolucion,
        private readonly RenovarPrestamo $renovarPrestamo,
        private readonly RegistrarReposicion $registrarReposicion,
        private readonly ConsultarMisPrestamos $misPrestamos,
        private readonly ConsultarHistorial $historial,
        private readonly ConsultarAlertas $alertas,
        private readonly GenerarReporte $reportes,
        private readonly ConsultarReglasPrestamo $consultarReglas,
        private readonly ActualizarReglasPrestamo $actualizarReglas,
        private readonly ListarUsuarios $listarUsuarios,
        private readonly GuardarUsuario $guardarUsuario,
        private readonly ConsultarMatrizPermisos $consultarMatriz,
    ) {
    }

    public function despachar(Request $request): Response
    {
        $metodo = $request->metodo();
        $ruta = $request->pathInfo();

        try {
            if ($metodo === 'GET' && ($ruta === '/v1/health' || $ruta === '/health')) {
                $this->pdo->query('SELECT 1');
                return Response::json([
                    'estado' => 'ok',
                    'app'    => 'Sistema de Gestión Bibliotecaria I.E.P. San Juan',
                    'fecha'  => $this->clock->ahoraSql(),
                    'bd'     => 'conectada',
                ]);
            }

            if ($metodo === 'GET' && ($ruta === '/v1/openapi.json' || $ruta === '/openapi.json')) {
                return Response::json(OpenApiSpecification::construir($this->urlBase));
            }

            if ($metodo === 'GET' && ($ruta === '/v1/docs' || $ruta === '/docs' || $ruta === '/')) {
                $specUrl = $request->query('r') !== '' ? '/api/v1/openapi.json' : '/api.php/v1/openapi.json';
                return $this->view->renderizarCrudo('api/swagger', [
                    'specUrl' => $specUrl,
                ]);
            }

            if ($metodo === 'POST' && $ruta === '/v1/auth/login') {
                $body = $request->jsonBody();
                $res = $this->iniciarSesion->ejecutar(
                    (string)($body['correo'] ?? ''),
                    (string)($body['clave'] ?? ''),
                );
                if (!$res['ok'] || $res['usuario'] === null) {
                    return Response::json(['error' => $res['error'] ?? 'Credenciales inválidas.'], 401);
                }
                $this->session->establecerUsuario((int)$res['usuario']->id());
                return Response::json([
                    'usuario' => $res['usuario']->aArrayPublico(),
                    'csrf'    => $this->session->csrfToken(),
                ]);
            }

            if ($metodo === 'POST' && $ruta === '/v1/auth/logout') {
                $this->cerrarSesion->ejecutar(fn() => $this->session->destruir());
                return Response::json(['mensaje' => 'Sesión cerrada.']);
            }

            $usuario = $this->exigirAutenticacion();

            if ($metodo === 'GET' && $ruta === '/v1/auth/me') {
                $permisos = [];
                foreach (array_keys(PoliticaPermisos::PERMISOS) as $p) {
                    if (PoliticaPermisos::puede($usuario, $p)) {
                        $permisos[] = $p;
                    }
                }
                return Response::json([
                    'usuario'  => $usuario->aArrayPublico(),
                    'permisos' => $permisos,
                ]);
            }

            // --- CATÁLOGO ---
            if ($metodo === 'GET' && $ruta === '/v1/materiales') {
                $this->exigirPermiso($usuario, 'catalogo.consultar');
                $gestion = PoliticaPermisos::puede($usuario, 'catalogo.gestionar');
                [$offset, $limite, $pag] = $request->paginacion(25);
                $res = $this->buscarMateriales->ejecutar(
                    $request->query('q'),
                    $request->query('campo', 'todos'),
                    $request->query('area'),
                    $request->query('nivel'),
                    $request->query('disp') === '1',
                    $gestion && $request->query('inactivos') === '1',
                    $gestion,
                    $offset,
                    $limite,
                );
                return Response::json([
                    'total'  => $res['total'],
                    'pagina' => $pag,
                    'limite' => $limite,
                    'items'  => array_map(static fn($m): array => $m->aArray($gestion), $res['items']),
                ]);
            }

            if ($metodo === 'POST' && $ruta === '/v1/materiales') {
                $this->exigirPermiso($usuario, 'catalogo.gestionar');
                $res = $this->guardarMaterial->ejecutar(0, $request->jsonBody(), (int)$usuario->id());
                return Response::json($res, 201);
            }

            if ($metodo === 'GET' && $ruta === '/v1/materiales/codigo/sugerir') {
                $this->exigirPermiso($usuario, 'catalogo.gestionar');
                return Response::json([
                    'codigo' => $this->sugerirCodigo->ejecutar($request->query('area'), $request->query('titulo'), $request->query('anio')),
                ]);
            }

            if ($metodo === 'GET' && $ruta === '/v1/materiales/codigo/verificar') {
                $this->exigirPermiso($usuario, 'catalogo.gestionar');
                return Response::json($this->verificarCodigo->ejecutar($request->query('codigo'), (int)$request->query('id')));
            }

            if (preg_match('#^/v1/materiales/(\d+)$#', $ruta, $m)) {
                $id = (int)$m[1];
                if ($metodo === 'GET') {
                    $this->exigirPermiso($usuario, 'catalogo.consultar');
                    $gestion = PoliticaPermisos::puede($usuario, 'catalogo.gestionar');
                    $res = $this->verMaterial->ejecutar($id, $gestion);
                    return Response::json([
                        'material' => $res['datos'],
                        'fotos'    => $res['fotos'],
                    ]);
                }
                if ($metodo === 'PUT') {
                    $this->exigirPermiso($usuario, 'catalogo.gestionar');
                    $res = $this->guardarMaterial->ejecutar($id, $request->jsonBody(), (int)$usuario->id());
                    return Response::json($res);
                }
            }

            if ($metodo === 'POST' && preg_match('#^/v1/materiales/(\d+)/estado$#', $ruta, $m)) {
                $this->exigirPermiso($usuario, 'catalogo.gestionar');
                $body = $request->jsonBody();
                $this->cambiarEstadoMaterial->ejecutar(
                    (int)$m[1],
                    (string)($body['accion'] ?? ''),
                    (int)($body['cantidad'] ?? 0),
                    (string)($body['observacion'] ?? ''),
                    (int)$usuario->id(),
                );
                return Response::json(['mensaje' => 'Cambio registrado.']);
            }

            // --- CIRCULACIÓN ---
            if ($metodo === 'GET' && $ruta === '/v1/prestamos') {
                $this->exigirPermiso($usuario, 'prestamos.gestionar');
                [$offset, $limite, $pag] = $request->paginacion(30);
                $res = $this->listarPrestamos->ejecutar($request->query('filtro', 'activos'), $request->query('q'), $offset, $limite);
                return Response::json([
                    'total'  => $res['total'],
                    'pagina' => $pag,
                    'filtro' => $res['filtro'],
                    'items'  => $res['items'],
                ]);
            }

            if ($metodo === 'POST' && $ruta === '/v1/prestamos') {
                $this->exigirPermiso($usuario, 'prestamos.gestionar');
                $body = $request->jsonBody();
                $res = $this->registrarPrestamo->ejecutar(
                    (int)($body['lector_id'] ?? 0),
                    (int)($body['material_id'] ?? 0),
                    (string)($body['fecha_vencimiento'] ?? ''),
                    (string)($body['observacion'] ?? ''),
                    (int)$usuario->id(),
                    !empty($body['confirmar_advertencias']),
                );
                if ($res['guardado']) {
                    return Response::json(['prestamo_id' => $res['prestamo_id']], 201);
                }
                if ($res['requiere_confirmacion']) {
                    return Response::json([
                        'error'        => 'El préstamo requiere confirmación explícita.',
                        'advertencias' => $res['validacion']->advertencias,
                    ], 409);
                }
                return Response::json([
                    'error'   => 'No se pudo registrar el préstamo.',
                    'errores' => $res['validacion']->errores,
                ], 422);
            }

            if ($metodo === 'POST' && preg_match('#^/v1/prestamos/(\d+)/devolucion$#', $ruta, $m)) {
                $this->exigirPermiso($usuario, 'prestamos.gestionar');
                $body = $request->jsonBody();
                $res = $this->registrarDevolucion->ejecutar(
                    (int)$m[1],
                    (string)($body['resultado'] ?? ''),
                    (string)($body['observacion'] ?? ''),
                    (int)$usuario->id(),
                );
                return Response::json($res);
            }

            if ($metodo === 'POST' && preg_match('#^/v1/prestamos/(\d+)/renovacion$#', $ruta, $m)) {
                $this->exigirPermiso($usuario, 'prestamos.renovar');
                $body = $request->jsonBody();
                $this->renovarPrestamo->ejecutar(
                    (int)$m[1],
                    (string)($body['fecha_nueva'] ?? ''),
                    (string)($body['justificacion'] ?? ''),
                    (int)$usuario->id(),
                );
                return Response::json(['mensaje' => 'Préstamo renovado.']);
            }

            if ($metodo === 'POST' && preg_match('#^/v1/prestamos/(\d+)/reposicion$#', $ruta, $m)) {
                $this->exigirPermiso($usuario, 'prestamos.gestionar');
                $body = $request->jsonBody();
                $this->registrarReposicion->ejecutar((int)$m[1], (string)($body['observacion'] ?? ''), (int)$usuario->id());
                return Response::json(['mensaje' => 'Reposición registrada.']);
            }

            // --- CONSULTAS ---
            if ($metodo === 'GET' && $ruta === '/v1/mis-prestamos') {
                $this->exigirPermiso($usuario, 'historial.propio');
                [$offset, $limite] = $request->paginacion(20);
                return Response::json($this->misPrestamos->ejecutar($usuario, $offset, $limite));
            }

            if ($metodo === 'GET' && $ruta === '/v1/historial') {
                $this->exigirPermiso($usuario, 'historial.general');
                [$offset, $limite, $pag] = $request->paginacion(40);
                $res = $this->historial->ejecutar(
                    $request->query('q'),
                    $request->query('estado'),
                    $request->query('desde'),
                    $request->query('hasta'),
                    $offset,
                    $limite,
                );
                return Response::json(['total' => $res['total'], 'pagina' => $pag, 'items' => $res['items']]);
            }

            if ($metodo === 'GET' && $ruta === '/v1/alertas') {
                $this->exigirPermiso($usuario, 'alertas.ver');
                return Response::json($this->alertas->ejecutar());
            }

            if ($metodo === 'GET' && preg_match('#^/v1/reportes/([a-z]+)$#', $ruta, $m)) {
                $this->exigirPermiso($usuario, 'reportes.generar');
                $res = $this->reportes->ejecutar(
                    $m[1],
                    $request->query('desde'),
                    $request->query('hasta'),
                    (int)$request->query('mes', date('n')),
                    (int)$request->query('anio', date('Y')),
                );
                return Response::json($res['reporte']);
            }

            // --- CONFIGURACIÓN ---
            if ($ruta === '/v1/reglas') {
                $this->exigirPermiso($usuario, 'prestamos.reglas');
                if ($metodo === 'GET') {
                    $datos = $this->consultarReglas->ejecutar();
                    return Response::json([
                        'reglas' => $datos['mapa'],
                        'tipos'  => array_map(static fn($t): array => $t->aArray(), $datos['tipos']),
                    ]);
                }
                if ($metodo === 'PUT') {
                    $this->actualizarReglas->ejecutar($request->jsonBody());
                    return Response::json(['mensaje' => 'Reglas actualizadas.']);
                }
            }

            // --- ADMINISTRACIÓN ---
            if ($ruta === '/v1/usuarios') {
                $this->exigirPermiso($usuario, 'usuarios.gestionar');
                if ($metodo === 'GET') {
                    [$offset, $limite, $pag] = $request->paginacion(30);
                    $res = $this->listarUsuarios->ejecutar($request->query('q'), $request->query('rol'), $request->query('estado'), $offset, $limite);
                    return Response::json([
                        'total'  => $res['total'],
                        'pagina' => $pag,
                        'items'  => array_map(static fn(Usuario $u): array => $u->aArrayPublico(), $res['items']),
                    ]);
                }
                if ($metodo === 'POST') {
                    $res = $this->guardarUsuario->ejecutar(0, $request->jsonBody(), (int)$usuario->id());
                    return Response::json($res, 201);
                }
            }

            if ($metodo === 'GET' && $ruta === '/v1/roles') {
                $this->exigirPermiso($usuario, 'usuarios.gestionar');
                return Response::json($this->consultarMatriz->ejecutar());
            }

            return Response::json(['error' => 'Endpoint no encontrado.'], 404);
        } catch (AuthorizationException $e) {
            $status = $e->getCode() === 401 ? 401 : 403;
            return Response::json(['error' => $e->getMessage()], $status);
        } catch (NotFoundException $e) {
            return Response::json(['error' => $e->getMessage()], 404);
        } catch (ConflictException $e) {
            return Response::json(['error' => $e->getMessage()], 409);
        } catch (ValidationException $e) {
            return Response::json(['error' => $e->getMessage(), 'errores' => $e->errores()], 422);
        }
    }

    private function exigirAutenticacion(): Usuario
    {
        $uid = $this->session->usuarioId();
        if ($uid === null) {
            throw new AuthorizationException('Debe iniciar sesión para consumir este recurso.', 401);
        }
        $usuario = $this->usuariosRepo->buscarPorId($uid);
        if ($usuario === null || !$usuario->estaActivo()) {
            $this->session->limpiarSinDestruir();
            throw new AuthorizationException('Sesión inválida o cuenta inactiva.', 401);
        }
        return $usuario;
    }

    private function exigirPermiso(Usuario $usuario, string $permiso): void
    {
        if (!PoliticaPermisos::puede($usuario, $permiso)) {
            throw new AuthorizationException('Su cuenta no tiene permiso para usar esta opción.', 403);
        }
    }
}
