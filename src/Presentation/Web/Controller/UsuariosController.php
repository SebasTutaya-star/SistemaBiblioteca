<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Web\Controller;

use Biblioteca\Application\Administracion\AplicarPadron;
use Biblioteca\Application\Administracion\CambiarEstadoUsuario;
use Biblioteca\Application\Administracion\ConsultarMatrizPermisos;
use Biblioteca\Application\Administracion\GuardarUsuario;
use Biblioteca\Application\Administracion\ListarUsuarios;
use Biblioteca\Application\Administracion\PrevisualizarPadron;
use Biblioteca\Application\Administracion\RestablecerClaveUsuario;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;
use Biblioteca\Presentation\Http\CsrfGuard;
use Biblioteca\Presentation\Http\PhpSessionStore;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;
use Biblioteca\Presentation\View\ViewHelper;
use Biblioteca\Presentation\View\ViewRenderer;

final class UsuariosController
{
    public function __construct(
        private readonly ListarUsuarios $listarUsuarios,
        private readonly GuardarUsuario $guardarUsuario,
        private readonly CambiarEstadoUsuario $cambiarEstado,
        private readonly RestablecerClaveUsuario $restablecerClave,
        private readonly PrevisualizarPadron $previsualizarPadron,
        private readonly AplicarPadron $aplicarPadron,
        private readonly ConsultarMatrizPermisos $consultarMatriz,
        private readonly UsuarioRepositoryInterface $usuariosRepo,
        private readonly ConfiguracionRepositoryInterface $configRepo,
        private readonly PhpSessionStore $session,
        private readonly CsrfGuard $csrf,
        private readonly ViewRenderer $view,
        private readonly ViewHelper $v,
    ) {
    }

    public function usuarios(Request $request, Usuario $usuario): Response
    {
        if ($request->esPost()) {
            $this->csrf->verificar($request);
            $id = (int)$request->post('id');
            $accion = $request->post('accion');
            try {
                if ($accion === 'estado') {
                    $res = $this->cambiarEstado->ejecutar($id, (int)$usuario->id());
                    $this->session->flash(
                        'ok',
                        'Cuenta de ' . $res['usuario']->nombreCompleto()
                        . ($res['nuevo_activo'] ? ' activada.' : ' desactivada. Su historial se conserva.')
                    );
                } elseif ($accion === 'restablecer') {
                    $obj = $this->restablecerClave->ejecutar($id);
                    $this->session->flash(
                        'ok',
                        'La contraseña de ' . $obj->nombreCompleto() . ' volvió a ser su DNI. Deberá cambiarla al ingresar.'
                    );
                }
            } catch (NotFoundException|ConflictException $e) {
                $this->session->flash('error', $e->getMessage());
            }
            return Response::redirect($this->v->url('usuarios', array_filter([
                'q'   => $request->query('q'),
                'rol' => $request->query('rol'),
            ])));
        }

        $texto = $request->query('q');
        $rol = $request->query('rol');
        $estado = $request->query('estado');
        [$offset, $limite, $pag] = $request->paginacion(30);

        $res = $this->listarUsuarios->ejecutar($texto, $rol, $estado, $offset, $limite);

        return $this->view->renderizar('administracion/usuarios', 'Usuarios', 'usuarios', $usuario, [
            'texto'   => $texto,
            'rol'     => $res['rol'],
            'estado'  => $res['estado'],
            'roles'   => PoliticaPermisos::ROLES,
            'total'   => $res['total'],
            'lista'   => $res['items'],
            'limite'  => $limite,
            'pag'     => $pag,
            'actorId' => (int)$usuario->id(),
        ], 200, 'usuarios');
    }

    public function usuarioForm(Request $request, Usuario $usuario): Response
    {
        $id = (int)($request->query('id') ?: $request->post('id'));
        $obj = $id > 0 ? $this->usuariosRepo->buscarPorId($id) : null;
        if ($id > 0 && $obj === null) {
            $this->session->flash('error', 'Usuario no encontrado.');
            return Response::redirect($this->v->url('usuarios'));
        }

        $campos = ['dni', 'nombres', 'apellidos', 'correo', 'rol', 'tipo_lector', 'grado', 'seccion'];
        $d = $obj !== null
            ? [
                'dni'         => $obj->dni(),
                'nombres'     => $obj->nombres(),
                'apellidos'   => $obj->apellidos(),
                'correo'      => $obj->correo(),
                'rol'         => $obj->rol()->value,
                'tipo_lector' => $obj->tipoLector()?->value ?? '',
                'grado'       => $obj->grado() ?? '',
                'seccion'     => $obj->seccion() ?? '',
            ]
            : array_fill_keys($campos, '') + ['rol' => 'lector', 'tipo_lector' => 'estudiante'];
        $errores = [];

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            foreach ($campos as $c) {
                $d[$c] = $request->post($c);
            }
            try {
                $res = $this->guardarUsuario->ejecutar($id, $d, (int)$usuario->id());
                $this->session->flash(
                    'ok',
                    $res['es_nuevo']
                        ? 'Usuario registrado. Su contraseña inicial es su DNI; deberá cambiarla al ingresar.'
                        : 'Datos actualizados.'
                );
                return Response::redirect($this->v->url('usuarios'));
            } catch (ValidationException $e) {
                $errores = $e->errores();
            }
        }

        return $this->view->renderizar('administracion/usuario_form', $obj ? 'Editar usuario' : 'Nuevo usuario', 'usuarios', $usuario, [
            'id'      => $id,
            'obj'     => $obj,
            'd'       => $d,
            'errores' => $errores,
            'roles'   => PoliticaPermisos::ROLES,
        ], 200, 'usuario_form');
    }

    public function padron(Request $request, Usuario $usuario): Response
    {
        $resumen = null;
        $periodo = $request->post('periodo') ?: (string)$this->configRepo->obtener('periodo_actual', date('Y'));

        if ($request->esPost() && $request->post('accion') === 'confirmar') {
            $this->csrf->verificar($request);
            $lote = $this->session->obtener('import_padron');
            if (!is_array($lote) || !hash_equals((string)$lote['token'], $request->post('token'))) {
                $this->session->flash('error', 'La vista previa expiró. Cargue el archivo de nuevo.');
                return Response::redirect($this->v->url('padron'));
            }
            $res = $this->aplicarPadron->ejecutar($lote['filas'], (string)$lote['periodo'], (bool)$lote['desactivar']);
            $this->session->eliminar('import_padron');
            $this->session->flash(
                'ok',
                "Padrón {$res['periodo']} actualizado: {$res['nuevos']} nuevo(s), {$res['actualizados']} actualizado(s)"
                . ($lote['desactivar'] ? ", {$res['desactivados']} desactivado(s) por no figurar en el padrón" : '') . '.'
            );
            return Response::redirect($this->v->url('usuarios', ['rol' => 'lector']));
        }

        if ($request->esPost() && $request->post('accion') === 'validar') {
            $this->csrf->verificar($request);
            $arch = $request->archivo('archivo');
            try {
                if (!$arch || (int)($arch['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    throw new \RuntimeException('Seleccione un archivo.');
                }
                if ((int)$arch['size'] > 5 * 1024 * 1024) {
                    throw new \RuntimeException('El archivo supera 5 MB.');
                }
                $resumen = $this->previsualizarPadron->ejecutar(
                    (string)$arch['tmp_name'],
                    (string)$arch['name'],
                    $periodo,
                    $request->post('desactivar') === '1',
                );
                $this->session->guardar('import_padron', [
                    'token'      => $resumen['token'],
                    'filas'      => $resumen['validas'],
                    'periodo'    => $resumen['periodo'],
                    'desactivar' => $resumen['desactivar'],
                ]);
            } catch (\RuntimeException $ex) {
                $this->session->flash('error', $ex->getMessage());
                return Response::redirect($this->v->url('padron'));
            }
        }

        return $this->view->renderizar('administracion/padron', 'Padrón anual', 'padron', $usuario, [
            'resumen' => $resumen,
            'periodo' => $periodo,
        ], 200, 'padron');
    }

    public function roles(Request $request, Usuario $usuario): Response
    {
        $datos = $this->consultarMatriz->ejecutar();
        return $this->view->renderizar('administracion/roles', 'Roles y permisos', 'roles', $usuario, $datos, 200, 'roles');
    }
}
