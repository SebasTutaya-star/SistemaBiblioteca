<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Web;

use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\AuthorizationException;
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;
use Biblioteca\Presentation\Http\PhpSessionStore;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;
use Biblioteca\Presentation\View\ViewHelper;
use Biblioteca\Presentation\View\ViewRenderer;
use Biblioteca\Presentation\Web\Controller\AnualesController;
use Biblioteca\Presentation\Web\Controller\ApiInternaController;
use Biblioteca\Presentation\Web\Controller\AuthController;
use Biblioteca\Presentation\Web\Controller\CatalogoController;
use Biblioteca\Presentation\Web\Controller\CirculacionController;
use Biblioteca\Presentation\Web\Controller\ConsultasController;
use Biblioteca\Presentation\Web\Controller\CuentaController;
use Biblioteca\Presentation\Web\Controller\PanelController;
use Biblioteca\Presentation\Web\Controller\ReglasController;
use Biblioteca\Presentation\Web\Controller\UsuariosController;

/**
 * Controlador frontal Web (Front Controller + RBAC + Cambio de clave obligatorio).
 */
final class WebRouter
{
    /** @var array<string, array{0: string, 1: string, 2: ?string}> */
    private const RUTAS_PRIVADAS = [
        'inicio'          => ['panel', 'inicio', null],
        'cambiar_clave'   => ['cuenta', 'cambiarClave', null],
        'salir'           => ['auth', 'salir', null],
        // Catálogo
        'catalogo'        => ['catalogo', 'catalogo', 'catalogo.consultar'],
        'material_ver'    => ['catalogo', 'materialVer', 'catalogo.consultar'],
        'material_form'   => ['catalogo', 'materialForm', 'catalogo.gestionar'],
        'material_estado' => ['catalogo', 'materialEstado', 'catalogo.gestionar'],
        'api_codigo'      => ['api', 'codigo', 'catalogo.gestionar'],
        // Circulación / Préstamos
        'prestamos'           => ['circulacion', 'prestamos', 'prestamos.gestionar'],
        'prestamo_nuevo'      => ['circulacion', 'prestamoNuevo', 'prestamos.gestionar'],
        'prestamos_anuales'   => ['anuales', 'prestamosAnuales', 'prestamos.anuales'],
        'prestamo_anual'      => ['anuales', 'prestamoAnual', 'prestamos.anuales'],
        'entrega_anual'       => ['anuales', 'entregaAnual', 'prestamos.anuales'],
        'fecha_anual'         => ['anuales', 'fechaAnual', 'prestamos.anuales'],
        'textos_anuales'      => ['anuales', 'textosAnuales', 'prestamos.anuales'],
        'asignaturas_anuales' => ['anuales', 'asignaturasAnuales', 'prestamos.anuales'],
        'devolucion'          => ['circulacion', 'devolucion', 'prestamos.gestionar'],
        'renovacion'      => ['circulacion', 'renovacion', 'prestamos.renovar'],
        'reposicion'      => ['circulacion', 'reposicion', 'prestamos.gestionar'],
        'api_buscar'      => ['api', 'buscar', 'prestamos.gestionar'],
        'historial'       => ['consultas', 'historial', 'historial.general'],
        'mis_prestamos'   => ['consultas', 'misPrestamos', 'historial.propio'],
        'reglas'          => ['reglas', 'reglas', 'prestamos.reglas'],
        // Alertas y reportes
        'alertas'         => ['consultas', 'alertas', 'alertas.ver'],
        'reportes'        => ['consultas', 'reportes', 'reportes.generar'],
        // Importación
        'importar'        => ['catalogo', 'importar', 'catalogo.importar'],
        'plantilla'       => ['catalogo', 'plantilla', null],
        // Administración
        'usuarios'        => ['usuarios', 'usuarios', 'usuarios.gestionar'],
        'usuario_form'    => ['usuarios', 'usuarioForm', 'usuarios.gestionar'],
        'padron'          => ['usuarios', 'padron', 'usuarios.gestionar'],
        'roles'           => ['usuarios', 'roles', 'usuarios.gestionar'],
    ];

    /** @var array<string, object> */
    private readonly array $controladores;

    public function __construct(
        private readonly UsuarioRepositoryInterface $usuariosRepo,
        private readonly PhpSessionStore $session,
        private readonly ViewRenderer $view,
        private readonly ViewHelper $v,
        private readonly bool $forzarCambioClaveInicial,
        AuthController $auth,
        CuentaController $cuenta,
        PanelController $panel,
        CatalogoController $catalogo,
        CirculacionController $circulacion,
        ConsultasController $consultas,
        ReglasController $reglas,
        UsuariosController $usuarios,
        ApiInternaController $api,
        AnualesController $anuales,
    ) {
        $this->controladores = [
            'auth'        => $auth,
            'cuenta'      => $cuenta,
            'panel'       => $panel,
            'catalogo'    => $catalogo,
            'circulacion' => $circulacion,
            'consultas'   => $consultas,
            'reglas'      => $reglas,
            'usuarios'    => $usuarios,
            'api'         => $api,
            'anuales'     => $anuales,
        ];
    }

    public function despachar(Request $request): Response
    {
        $pagina = (string)preg_replace('/[^a-z_]/', '', $request->query('p'));
        $usuario = $this->usuarioAutenticado();

        try {
            if ($pagina === 'login') {
                return $this->controladores['auth']->login($request, $usuario);
            }
            if ($pagina === 'recuperar') {
                return $this->controladores['auth']->recuperar($request);
            }
            if ($pagina === 'restablecer') {
                return $this->controladores['auth']->restablecer($request);
            }

            if ($usuario === null) {
                return Response::redirect($this->v->url('login'));
            }

            if (
                $usuario->debeCambiarClave()
                && $this->forzarCambioClaveInicial
                && !in_array($pagina, ['cambiar_clave', 'salir'], true)
            ) {
                return Response::redirect($this->v->url('cambiar_clave'));
            }

            if ($pagina === '' || !isset(self::RUTAS_PRIVADAS[$pagina])) {
                $pagina = 'inicio';
            }

            [$controladorClave, $metodo, $permiso] = self::RUTAS_PRIVADAS[$pagina];
            if ($permiso !== null && !PoliticaPermisos::puede($usuario, $permiso)) {
                return $this->view->renderizar('auth/denegado', 'Acceso no permitido', '', $usuario, [], 403, $pagina);
            }

            return $this->controladores[$controladorClave]->{$metodo}($request, $usuario);
        } catch (AuthorizationException $e) {
            return Response::html($e->getMessage(), 400);
        }
    }

    private function usuarioAutenticado(): ?Usuario
    {
        $uid = $this->session->usuarioId();
        if ($uid === null) {
            return null;
        }
        $usuario = $this->usuariosRepo->buscarPorId($uid);
        if ($usuario === null || !$usuario->estaActivo()) {
            $this->session->limpiarSinDestruir();
            return null;
        }
        return $usuario;
    }
}
