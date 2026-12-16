<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Web\Controller;

use Biblioteca\Application\Circulacion\ListarPrestamos;
use Biblioteca\Application\Circulacion\RegistrarDevolucion;
use Biblioteca\Application\Circulacion\RegistrarPrestamo;
use Biblioteca\Application\Circulacion\RegistrarReposicion;
use Biblioteca\Application\Circulacion\RenovarPrestamo;
use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Circulacion\Policy\CalculadoraVencimiento;
use Biblioteca\Domain\Circulacion\Policy\PoliticaPrestamo;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Circulacion\Repository\RenovacionRepositoryInterface;
use Biblioteca\Domain\Circulacion\ValueObject\ResultadoValidacionPrestamo;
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

final class CirculacionController
{
    public function __construct(
        private readonly ListarPrestamos $listarPrestamos,
        private readonly RegistrarPrestamo $registrarPrestamo,
        private readonly RegistrarDevolucion $registrarDevolucion,
        private readonly RenovarPrestamo $renovarPrestamo,
        private readonly RegistrarReposicion $registrarReposicion,
        private readonly UsuarioRepositoryInterface $usuariosRepo,
        private readonly MaterialRepositoryInterface $materialesRepo,
        private readonly PrestamoRepositoryInterface $prestamosRepo,
        private readonly RenovacionRepositoryInterface $renovacionesRepo,
        private readonly ConfiguracionRepositoryInterface $configRepo,
        private readonly ClockInterface $clock,
        private readonly PhpSessionStore $session,
        private readonly CsrfGuard $csrf,
        private readonly ViewRenderer $view,
        private readonly ViewHelper $v,
    ) {
    }

    public function prestamos(Request $request, Usuario $usuario): Response
    {
        $texto = $request->query('q');
        $filtro = $request->query('filtro', 'activos');
        [$offset, $limite, $pag] = $request->paginacion(30);

        $res = $this->listarPrestamos->ejecutar($filtro, $texto, $offset, $limite);

        return $this->view->renderizar('circulacion/prestamos', 'Préstamos', 'prestamos', $usuario, [
            'texto'   => $texto,
            'filtro'  => $res['filtro'],
            'filtros' => ListarPrestamos::FILTROS,
            'total'   => $res['total'],
            'lista'   => $res['items'],
            'limite'  => $limite,
            'pag'     => $pag,
            'usuario' => $usuario,
        ], 200, 'prestamos');
    }

    public function prestamoNuevo(Request $request, Usuario $usuario): Response
    {
        $lectorId = (int)($request->post('lector_id') ?: $request->query('lector'));
        $materialId = (int)($request->post('material_id') ?: $request->query('material'));
        $vence = $request->post('fecha_vencimiento');
        $obs = $request->post('observacion');

        $lector = $lectorId > 0 ? $this->usuariosRepo->buscarPorId($lectorId) : null;
        $material = $materialId > 0 ? $this->materialesRepo->buscarPorId($materialId) : null;
        if ($material !== null && $vence === '') {
            $vence = $this->registrarPrestamo->sugerirVencimiento($material);
        }

        $validacion = new ResultadoValidacionPrestamo();
        $pedirConfirmacion = false;

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            $confirmado = $lector !== null && $material !== null
                && $request->post('confirmar') === ($material->id . '-' . $lector->id());

            $res = $this->registrarPrestamo->ejecutar(
                $lectorId,
                $materialId,
                $vence,
                $obs,
                (int)$usuario->id(),
                $confirmado,
            );

            if ($res['guardado'] && $res['material'] !== null && $res['lector'] !== null) {
                $this->session->flash(
                    'ok',
                    'Préstamo registrado: «' . $res['material']->titulo . '» para '
                    . $res['lector']->nombreCompleto() . '. Devolver hasta el ' . $this->v->fechaEs($vence) . '.'
                );
                return Response::redirect($this->v->url('prestamos'));
            }

            $lector = $res['lector'];
            $material = $res['material'];
            $validacion = $res['validacion'];
            $pedirConfirmacion = $res['requiere_confirmacion'];
        }

        $sitLector = ($lector !== null && $lector->esLector())
            ? $this->prestamosRepo->situacionLector((int)$lector->id(), $this->clock->hoy())
            : null;
        $limite = $lector !== null ? PoliticaPrestamo::limiteLector($lector, $this->configRepo->obtenerReglas()) : 0;

        return $this->view->renderizar('circulacion/prestamo_nuevo', 'Nuevo préstamo', 'prestamos', $usuario, [
            'lector'            => $lector,
            'material'          => $material,
            'vence'             => $vence,
            'obs'               => $obs,
            'validacion'        => $validacion,
            'pedirConfirmacion' => $pedirConfirmacion,
            'sitLector'         => $sitLector,
            'limite'            => $limite,
        ], 200, 'prestamo_nuevo');
    }

    public function devolucion(Request $request, Usuario $usuario): Response
    {
        $id = (int)($request->query('id') ?: $request->post('id'));
        $pr = $this->prestamosRepo->buscarDetallePorId($id);
        if ($pr === null || $pr['estado'] !== 'activo') {
            $this->session->flash('error', 'El préstamo no existe o ya no está activo.');
            return Response::redirect($this->v->url('prestamos'));
        }

        $anual = ($pr['anio_anual'] ?? null) !== null;
        $volver = ($anual && PoliticaPermisos::puede($usuario, 'prestamos.anuales')) ? 'prestamos_anuales' : 'prestamos';
        $filtrosVolver = $volver === 'prestamos_anuales' ? ['anio' => $pr['anio_anual'], 'q' => $pr['dni']] : [];
        $fechaEntrega = substr((string)$pr['fecha_prestamo'], 0, 10);
        $fechaRecepcion = ($anual && $request->esPost()) ? $request->post('fecha_recepcion') : $this->clock->hoy();

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            try {
                $res = $this->registrarDevolucion->ejecutar(
                    $id,
                    $request->post('resultado'),
                    $request->post('observacion'),
                    (int)$usuario->id(),
                    $anual ? $fechaRecepcion : null,
                );
                $this->session->flash('ok', $res['mensaje']);
                return Response::redirect($this->v->url($volver, $filtrosVolver));
            } catch (ValidationException $e) {
                $this->session->flash('error', $e->getMessage());
                return Response::redirect($this->v->url('devolucion', ['id' => $id]));
            } catch (ConflictException|NotFoundException $e) {
                $this->session->flash('error', $e->getMessage());
                return Response::redirect($this->v->url('prestamos'));
            }
        }

        return $this->view->renderizar('circulacion/devolucion', 'Registrar devolución', $volver, $usuario, [
            'id'             => $id,
            'pr'             => $pr,
            'retraso'        => $this->v->diasEntre((string)$pr['fecha_vencimiento'], $this->clock->hoy()),
            'anual'          => $anual,
            'volver'         => $volver,
            'filtrosVolver'  => $filtrosVolver,
            'fechaEntrega'   => $fechaEntrega,
            'fechaRecepcion' => $fechaRecepcion,
        ], 200, 'devolucion');
    }

    public function renovacion(Request $request, Usuario $usuario): Response
    {
        $id = (int)($request->query('id') ?: $request->post('id'));
        $pr = $this->prestamosRepo->buscarDetallePorId($id);
        if ($pr === null || $pr['estado'] !== 'activo') {
            $this->session->flash('error', 'Solo se pueden renovar préstamos activos.');
            return Response::redirect($this->v->url('prestamos'));
        }

        $error = null;
        $nueva = $request->post('fecha_nueva');
        $just = $request->post('justificacion');

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            try {
                $this->renovarPrestamo->ejecutar($id, $nueva, $just, (int)$usuario->id());
                $this->session->flash('ok', 'Plazo ampliado hasta el ' . $this->v->fechaEs($nueva) . '.');
                return Response::redirect($this->v->url('prestamos'));
            } catch (ValidationException $e) {
                $error = $e->getMessage();
            } catch (ConflictException|NotFoundException $e) {
                $this->session->flash('error', $e->getMessage());
                return Response::redirect($this->v->url('prestamos'));
            }
        }

        if ($nueva === '') {
            $nueva = CalculadoraVencimiento::sugerirRenovacion(
                (string)$pr['fecha_prestamo'],
                (string)$pr['fecha_vencimiento'],
                $this->clock->hoy(),
            );
        }
        $previas = $this->renovacionesRepo->listarPorPrestamo($id);

        return $this->view->renderizar('circulacion/renovacion', 'Renovar préstamo', 'prestamos', $usuario, [
            'id'      => $id,
            'pr'      => $pr,
            'error'   => $error,
            'nueva'   => $nueva,
            'just'    => $just,
            'previas' => $previas,
        ], 200, 'renovacion');
    }

    public function reposicion(Request $request, Usuario $usuario): Response
    {
        $id = (int)($request->query('id') ?: $request->post('id'));
        $pr = $this->prestamosRepo->buscarDetallePorId($id);
        if ($pr === null || $pr['estado'] !== 'perdido') {
            $this->session->flash('error', 'El préstamo no está registrado como perdido.');
            return Response::redirect($this->v->url('prestamos', ['filtro' => 'perdidos']));
        }

        $anual = ($pr['anio_anual'] ?? null) !== null && PoliticaPermisos::puede($usuario, 'prestamos.anuales');
        $volver = $anual ? 'prestamos_anuales' : 'prestamos';
        $filtrosVolver = $anual ? ['anio' => $pr['anio_anual'], 'q' => $pr['dni']] : ['filtro' => 'perdidos'];

        if ($request->esPost()) {
            $this->csrf->verificar($request);
            try {
                $this->registrarReposicion->ejecutar($id, $request->post('observacion'), (int)$usuario->id());
                $this->session->flash('ok', 'Reposición registrada. El ejemplar vuelve a estar disponible y el lector queda al día.');
            } catch (ConflictException|NotFoundException $e) {
                $this->session->flash('error', $e->getMessage());
            }
            return Response::redirect($this->v->url($volver, $filtrosVolver));
        }

        return $this->view->renderizar('circulacion/reposicion', 'Registrar reposición', $volver, $usuario, [
            'id'            => $id,
            'pr'            => $pr,
            'volver'        => $volver,
            'filtrosVolver' => $filtrosVolver,
        ], 200, 'reposicion');
    }
}
