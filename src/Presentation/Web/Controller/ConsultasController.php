<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Web\Controller;

use Biblioteca\Application\Consultas\ConsultarAlertas;
use Biblioteca\Application\Consultas\ConsultarHistorial;
use Biblioteca\Application\Consultas\ConsultarMisPrestamos;
use Biblioteca\Application\Consultas\GenerarReporte;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;
use Biblioteca\Presentation\View\ViewRenderer;

final class ConsultasController
{
    public function __construct(
        private readonly ConsultarMisPrestamos $misPrestamos,
        private readonly ConsultarHistorial $historial,
        private readonly ConsultarAlertas $alertas,
        private readonly GenerarReporte $reportes,
        private readonly ViewRenderer $view,
    ) {
    }

    public function misPrestamos(Request $request, Usuario $usuario): Response
    {
        [$offset, $limite, $pag] = $request->paginacion(20);
        $res = $this->misPrestamos->ejecutar($usuario, $offset, $limite);

        return $this->view->renderizar('consultas/mis_prestamos', 'Mis préstamos', 'mis_prestamos', $usuario, [
            'u'              => $usuario,
            'activos'        => $res['activos'],
            'pendientes'     => $res['pendientes'],
            'total'          => $res['total_historial'],
            'historial'      => $res['historial'],
            'limiteCupo'     => $res['limite'],
            'activosEnCurso' => $res['activos_en_curso'],
            'limite'         => $limite,
            'pag'            => $pag,
        ], 200, 'mis_prestamos');
    }

    public function historial(Request $request, Usuario $usuario): Response
    {
        $texto = $request->query('q');
        $estado = $request->query('estado');
        $desde = $request->query('desde');
        $hasta = $request->query('hasta');
        [$offset, $limite, $pag] = $request->paginacion(40);

        $res = $this->historial->ejecutar($texto, $estado, $desde, $hasta, $offset, $limite);

        return $this->view->renderizar('consultas/historial', 'Historial', 'historial', $usuario, [
            'texto'   => $texto,
            'estado'  => $res['estado'],
            'estados' => ConsultarHistorial::ESTADOS,
            'desde'   => $res['desde'],
            'hasta'   => $res['hasta'],
            'total'   => $res['total'],
            'lista'   => $res['items'],
            'limite'  => $limite,
            'pag'     => $pag,
        ], 200, 'historial');
    }

    public function alertas(Request $request, Usuario $usuario): Response
    {
        $res = $this->alertas->ejecutar();
        return $this->view->renderizar('consultas/alertas', 'Alertas', 'alertas', $usuario, $res, 200, 'alertas');
    }

    public function reportes(Request $request, Usuario $usuario): Response
    {
        $res = $this->reportes->ejecutar(
            $request->query('tipo', 'prestamos'),
            $request->query('desde'),
            $request->query('hasta'),
            (int)$request->query('mes', date('n')),
            (int)$request->query('anio', date('Y')),
        );

        $formato = $request->query('formato');
        if ($formato === 'xlsx' || $formato === 'pdf') {
            $descarga = $this->reportes->exportar($formato, $res['tipo'], $res['reporte'], $usuario->nombreCompleto());
            return Response::download($descarga['contenido'], $descarga['archivo'], $descarga['content_type']);
        }

        return $this->view->renderizar('consultas/reportes', 'Reportes', 'reportes', $usuario, [
            'tipo'     => $res['tipo'],
            'desde'    => $res['desde'],
            'hasta'    => $res['hasta'],
            'mes'      => $res['mes'],
            'anio'     => $res['anio'],
            'rep'      => $res['reporte'],
            'tipos'    => GenerarReporte::TIPOS,
            'meses'    => GenerarReporte::MESES,
            'usaRango' => in_array($res['tipo'], ['prestamos', 'devoluciones'], true),
        ], 200, 'reportes');
    }
}
