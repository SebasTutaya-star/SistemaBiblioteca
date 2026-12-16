<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Web\Controller;

use Biblioteca\Application\Anuales\AsignarTextosAnuales;
use Biblioteca\Application\Anuales\ConfirmarEntregaAnual;
use Biblioteca\Application\Anuales\EditarFechaAnual;
use Biblioteca\Application\Anuales\GestionarAsignaturasAnuales;
use Biblioteca\Application\Anuales\ListarPrestamosAnuales;
use Biblioteca\Application\Anuales\ListarTextosAnuales;
use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Domain\Anuales\Repository\AnualesRepositoryInterface;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Presentation\Http\CsrfGuard;
use Biblioteca\Presentation\Http\PhpSessionStore;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;
use Biblioteca\Presentation\View\ViewHelper;
use Biblioteca\Presentation\View\ViewRenderer;

final class AnualesController
{
    public function __construct(
        private readonly ListarPrestamosAnuales $listarPrestamosAnuales,
        private readonly AsignarTextosAnuales $asignarTextos,
        private readonly ConfirmarEntregaAnual $confirmarEntrega,
        private readonly EditarFechaAnual $editarFecha,
        private readonly ListarTextosAnuales $listarTextos,
        private readonly GestionarAsignaturasAnuales $gestionarAsignaturas,
        private readonly AnualesRepositoryInterface $anualesRepo,
        private readonly UsuarioRepositoryInterface $usuariosRepo,
        private readonly ConfiguracionRepositoryInterface $configRepo,
        private readonly ClockInterface $clock,
        private readonly PhpSessionStore $session,
        private readonly CsrfGuard $csrf,
        private readonly ViewRenderer $view,
        private readonly ViewHelper $v,
    ) {
    }

    public function prestamosAnuales(Request $request, Usuario $usuario): Response
    {
        $anio = (int)$request->query('anio', $this->clock->ahora()->format('Y'));
        $texto = $request->query('q');
        $estado = $request->query('estado', 'todos');
        [$offset, $limite, $pag] = $request->paginacion(30);

        $res = $this->listarPrestamosAnuales->ejecutar($anio, $texto, $estado, $offset, $limite);

        return $this->view->renderizar('anuales/prestamos_anuales', 'Préstamos anuales', 'prestamos_anuales', $usuario, [
            'anio'    => $res['anio'],
            'texto'   => $texto,
            'estado'  => $res['estado'],
            'estados' => ListarPrestamosAnuales::ESTADOS,
            'total'   => $res['total'],
            'lista'   => $res['items'],
            'limite'  => $limite,
            'pag'     => $pag,
        ], 200, 'prestamos_anuales');
    }

    public function prestamoAnual(Request $request, Usuario $usuario): Response
    {
        $asignaturasRows = $this->anualesRepo->listarAsignaturas(true);
        $asignaturas = [];
        foreach ($asignaturasRows as $a) {
            $asignaturas[$a['clave']] = $a['nombre'];
        }

        $lectorId = (int)$request->post('lector_id');
        $cierre = (string)$this->configRepo->obtener('fin_periodo_academico', '');
        $observacion = mb_substr($request->post('observacion'), 0, 255);
        $seleccion = $_POST['textos'] ?? [];
        $ids = [];
        if (is_array($seleccion)) {
            foreach ($seleccion as $clave => $val) {
                $idInt = is_scalar($val) ? (int)$val : 0;
                if ($idInt > 0) {
                    $ids[(string)$clave] = $idInt;
                }
            }
        }
        $error = '';

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            try {
                $res = $this->asignarTextos->ejecutar($lectorId, $ids, $observacion, (int)$usuario->id());
                foreach ($res['advertencias'] as $adv) {
                    $this->session->flash('error', $adv);
                }
                if ($res['guardados'] > 0) {
                    $this->session->flash('ok', $res['guardados'] . ' libro(s) asignado(s) con entrega pendiente.');
                }
                return Response::redirect($this->v->url('prestamos_anuales', [
                    'anio' => $res['anio'],
                    'q'    => $res['dni'],
                ]));
            } catch (ValidationException $e) {
                $error = $e->getMessage();
            }
        }

        $lectorObj = $lectorId > 0 ? $this->usuariosRepo->buscarPorId($lectorId) : null;
        if ($lectorObj !== null && (!$lectorObj->estaActivo() || !$lectorObj->esLector() || $lectorObj->esDocente())) {
            $lectorObj = null;
        }

        $materiales = [];
        foreach ($asignaturas as $clave => $nombre) {
            $materiales[$clave] = $this->anualesRepo->listarTextosPorArea($nombre);
        }

        return $this->view->renderizar('anuales/prestamo_anual', 'Asignar textos anuales', 'prestamos_anuales', $usuario, [
            'asignaturas' => $asignaturas,
            'lector'      => $lectorObj,
            'lectorId'    => $lectorId,
            'cierre'      => $cierre,
            'observacion' => $observacion,
            'ids'         => $ids,
            'materiales'  => $materiales,
            'error'       => $error,
        ], 200, 'prestamo_anual');
    }

    public function entregaAnual(Request $request, Usuario $usuario): Response
    {
        $id = (int)($request->query('id') ?: $request->post('id'));
        $asignacion = $this->anualesRepo->buscarAsignacionDetalle($id, false);
        if ($asignacion === null) {
            $this->session->flash('error', 'No se encontró la asignación.');
            return Response::redirect($this->v->url('prestamos_anuales'));
        }

        $filtros = ['anio' => $asignacion['anio'], 'q' => $asignacion['dni']];
        $fecha = $request->esPost() ? $request->post('fecha_entrega') : $this->clock->hoy();
        $error = '';

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            try {
                $res = $this->confirmarEntrega->ejecutar($id, $fecha, (int)$usuario->id());
                $this->session->flash('ok', 'Entrega completada: ' . $res['titulo'] . '.');
                return Response::redirect($this->v->url('prestamos_anuales', ['anio' => $res['anio'], 'q' => $res['dni']]));
            } catch (ValidationException|ConflictException|NotFoundException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->view->renderizar('anuales/entrega_anual', 'Confirmar entrega', 'prestamos_anuales', $usuario, [
            'id'         => $id,
            'asignacion' => $asignacion,
            'filtros'    => $filtros,
            'fecha'      => $fecha,
            'error'      => $error,
        ], 200, 'entrega_anual');
    }

    public function fechaAnual(Request $request, Usuario $usuario): Response
    {
        $id = (int)($request->query('id') ?: $request->post('id'));
        try {
            $info = $this->editarFecha->consultarParaEdicion($id);
        } catch (NotFoundException|ConflictException $e) {
            $this->session->flash('error', $e->getMessage());
            return Response::redirect($this->v->url('prestamos_anuales'));
        }

        $asignacion = $info['asignacion'];
        $filtros = ['anio' => $asignacion['anio'], 'q' => $asignacion['dni']];
        $fecha = $request->esPost() ? $request->post('fecha') : (string)$info['registrada'];
        $error = '';

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            try {
                $res = $this->editarFecha->ejecutar($id, $request->post('estado'), $fecha);
                $this->session->flash('ok', $res['etiqueta'] . ' actualizada al ' . $this->v->fechaEs($res['fecha']) . '.');
                return Response::redirect($this->v->url('prestamos_anuales', ['anio' => $res['anio'], 'q' => $res['dni']]));
            } catch (ConflictException $e) {
                $this->session->flash('error', $e->getMessage());
                return Response::redirect($this->v->url('fecha_anual', ['id' => $id]));
            } catch (ValidationException $e) {
                $error = $e->getMessage();
            } catch (NotFoundException $e) {
                $this->session->flash('error', $e->getMessage());
                return Response::redirect($this->v->url('prestamos_anuales'));
            }
        }

        return $this->view->renderizar('anuales/fecha_anual', 'Editar fecha de devolución', 'prestamos_anuales', $usuario, [
            'id'         => $id,
            'asignacion' => $asignacion,
            'estado'     => $info['estado'],
            'real'       => $info['es_real'],
            'etiqueta'   => $info['etiqueta'],
            'minimo'     => $info['minimo'],
            'fecha'      => $fecha,
            'filtros'    => $filtros,
            'error'      => $error,
        ], 200, 'fecha_anual');
    }

    public function textosAnuales(Request $request, Usuario $usuario): Response
    {
        return $this->view->renderizar('anuales/textos_anuales', 'Textos escolares anuales', 'prestamos_anuales', $usuario, [
            'textos' => $this->listarTextos->ejecutar(),
        ], 200, 'textos_anuales');
    }

    public function asignaturasAnuales(Request $request, Usuario $usuario): Response
    {
        $error = '';
        $nombre = '';

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            $accion = $request->post('accion');
            try {
                if ($accion === 'agregar') {
                    $nombre = $request->post('nombre');
                    $this->gestionarAsignaturas->agregar($nombre);
                } else {
                    $this->gestionarAsignaturas->cambiarEstado($request->post('clave'), $accion);
                }
                $this->session->flash('ok', 'Configuración guardada.');
                return Response::redirect($this->v->url('asignaturas_anuales'));
            } catch (ValidationException $e) {
                $error = $e->getMessage();
            }
        }

        $datos = $this->gestionarAsignaturas->listar();
        return $this->view->renderizar('anuales/asignaturas_anuales', 'Asignaturas anuales', 'prestamos_anuales', $usuario, [
            'lista'  => $datos['asignaturas'],
            'areas'  => $datos['areas'],
            'nombre' => $nombre,
            'error'  => $error,
        ], 200, 'asignaturas_anuales');
    }
}
