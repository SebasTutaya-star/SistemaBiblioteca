<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Web\Controller;

use Biblioteca\Application\Cuentas\CerrarSesion;
use Biblioteca\Application\Cuentas\IniciarSesion;
use Biblioteca\Application\Cuentas\RestablecerClave;
use Biblioteca\Application\Cuentas\SolicitarRecuperacionClave;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Presentation\Http\CsrfGuard;
use Biblioteca\Presentation\Http\PhpSessionStore;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;
use Biblioteca\Presentation\View\ViewHelper;
use Biblioteca\Presentation\View\ViewRenderer;

final class AuthController
{
    public function __construct(
        private readonly IniciarSesion $iniciarSesion,
        private readonly CerrarSesion $cerrarSesion,
        private readonly SolicitarRecuperacionClave $solicitarRecuperacion,
        private readonly RestablecerClave $restablecerClave,
        private readonly PhpSessionStore $session,
        private readonly CsrfGuard $csrf,
        private readonly ViewRenderer $view,
        private readonly ViewHelper $v,
    ) {
    }

    public function login(Request $request, ?Usuario $usuario): Response
    {
        if ($usuario !== null) {
            return Response::redirect($this->v->url('inicio'));
        }

        $error = null;
        $correo = '';
        if ($request->esPost()) {
            $this->csrf->verificar($request);
            $correo = $request->post('correo');
            $res = $this->iniciarSesion->ejecutar($correo, $request->postCrudo('clave'));
            if ($res['ok'] && $res['usuario'] !== null) {
                $this->session->establecerUsuario((int)$res['usuario']->id());
                return Response::redirect($this->v->url('inicio'));
            }
            $error = $res['error'];
        }

        return $this->view->renderizar('auth/login', 'Iniciar sesión', '', null, [
            'error'  => $error,
            'correo' => $correo,
        ], 200, 'login');
    }

    public function salir(Request $request): Response
    {
        if ($request->esPost()) {
            $this->csrf->verificar($request);
            $this->cerrarSesion->ejecutar(fn() => $this->session->destruir());
        }
        return Response::redirect($this->v->url('login'));
    }

    public function recuperar(Request $request): Response
    {
        $enviado = false;
        if ($request->esPost()) {
            $this->csrf->verificar($request);
            $ultimo = (int)$this->session->obtener('ultima_recuperacion', 0);
            $seEnvio = $this->solicitarRecuperacion->ejecutar($request->post('correo'), $ultimo);
            if ($seEnvio) {
                $this->session->guardar('ultima_recuperacion', time());
            }
            $enviado = true;
        }

        return $this->view->renderizar('auth/recuperar', 'Recuperar contraseña', '', null, [
            'enviado' => $enviado,
        ], 200, 'recuperar');
    }

    public function restablecer(Request $request): Response
    {
        $token = $request->query('token') ?: $request->post('token');
        $reg = $this->restablecerClave->verificarToken($token);
        $error = null;

        if ($reg !== null && $request->esPost()) {
            $this->csrf->verificar($request);
            try {
                $this->restablecerClave->ejecutar(
                    $token,
                    $request->postCrudo('clave'),
                    $request->postCrudo('clave2'),
                );
                $this->session->flash('ok', 'Contraseña actualizada. Ya puede iniciar sesión.');
                return Response::redirect($this->v->url('login'));
            } catch (ValidationException|NotFoundException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->view->renderizar('auth/restablecer', 'Nueva contraseña', '', null, [
            'token' => $token,
            'reg'   => $reg,
            'error' => $error,
        ], 200, 'restablecer');
    }
}
