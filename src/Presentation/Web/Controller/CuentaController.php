<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Web\Controller;

use Biblioteca\Application\Cuentas\ActualizarPerfil;
use Biblioteca\Application\Cuentas\CambiarClave;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Shared\Exception\AuthorizationException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Presentation\Http\CsrfGuard;
use Biblioteca\Presentation\Http\PhpSessionStore;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;
use Biblioteca\Presentation\View\ViewHelper;
use Biblioteca\Presentation\View\ViewRenderer;

final class CuentaController
{
    public function __construct(
        private readonly CambiarClave $cambiarClave,
        private readonly ActualizarPerfil $actualizarPerfil,
        private readonly bool $forzarCambioClaveInicial,
        private readonly PhpSessionStore $session,
        private readonly CsrfGuard $csrf,
        private readonly ViewRenderer $view,
        private readonly ViewHelper $v,
    ) {
    }

    public function cambiarClave(Request $request, Usuario $usuario): Response
    {
        $error = null;
        $erroresPerfil = [];
        $status = 200;

        $esPersonal = $usuario->esPersonal();
        $cambioObligatorio = $usuario->debeCambiarClave() && $this->forzarCambioClaveInicial;
        $puedeEditarPerfil = $esPersonal && !$cambioObligatorio;
        $perfil = [
            'dni'       => $usuario->dni(),
            'nombres'   => $usuario->nombres(),
            'apellidos' => $usuario->apellidos(),
        ];

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            if ($request->post('accion') === 'guardar_perfil') {
                $perfil = [
                    'dni'       => $request->post('dni'),
                    'nombres'   => $request->post('nombres'),
                    'apellidos' => $request->post('apellidos'),
                ];
                try {
                    $this->actualizarPerfil->ejecutar($usuario, $perfil['dni'], $perfil['nombres'], $perfil['apellidos']);
                    $this->session->flash('ok', 'Cambios del perfil guardados.');
                    return Response::redirect($this->v->url('cambiar_clave'));
                } catch (AuthorizationException $e) {
                    $status = 403;
                    $error = $e->getMessage();
                } catch (ValidationException $e) {
                    $erroresPerfil = $e->errores();
                }
            } else {
                try {
                    $this->cambiarClave->ejecutar(
                        $usuario,
                        $request->postCrudo('actual'),
                        $request->postCrudo('clave'),
                        $request->postCrudo('clave2'),
                    );
                    $this->session->regenerarId();
                    if ($esPersonal && $cambioObligatorio) {
                        $this->session->flash('ok', 'Contraseña actualizada. Ya puedes editar tu perfil.');
                        return Response::redirect($this->v->url('cambiar_clave'));
                    }
                    $this->session->flash('ok', 'Su contraseña fue actualizada.');
                    return Response::redirect($this->v->url('inicio'));
                } catch (ValidationException $e) {
                    $error = $e->getMessage();
                }
            }
        }

        return $this->view->renderizar('auth/cambiar_clave', 'Mi cuenta', '', $usuario, [
            'u'                 => $usuario,
            'error'             => $error,
            'erroresPerfil'     => $erroresPerfil,
            'esPersonal'        => $esPersonal,
            'cambioObligatorio' => $cambioObligatorio,
            'puedeEditarPerfil' => $puedeEditarPerfil,
            'perfil'            => $perfil,
        ], $status, 'cambiar_clave');
    }
}
