<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Web\Controller;

use Biblioteca\Application\Configuracion\ActualizarReglasPrestamo;
use Biblioteca\Application\Configuracion\ConsultarReglasPrestamo;
use Biblioteca\Application\Configuracion\GuardarTipoMaterial;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Presentation\Http\CsrfGuard;
use Biblioteca\Presentation\Http\PhpSessionStore;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;
use Biblioteca\Presentation\View\ViewHelper;
use Biblioteca\Presentation\View\ViewRenderer;

final class ReglasController
{
    public function __construct(
        private readonly ConsultarReglasPrestamo $consultarReglas,
        private readonly ActualizarReglasPrestamo $actualizarReglas,
        private readonly GuardarTipoMaterial $guardarTipo,
        private readonly PhpSessionStore $session,
        private readonly CsrfGuard $csrf,
        private readonly ViewRenderer $view,
        private readonly ViewHelper $v,
    ) {
    }

    public function reglas(Request $request, Usuario $usuario): Response
    {
        if ($request->esPost()) {
            $this->csrf->verificar($request);
            $accion = $request->post('accion');
            try {
                if ($accion === 'config') {
                    $entrada = [];
                    foreach (array_keys(ActualizarReglasPrestamo::DEFINICION_CLAVES) as $k) {
                        $entrada[$k] = $request->post($k);
                    }
                    $anio = $this->actualizarReglas->ejecutar($entrada);
                    $this->session->flash('ok', 'Reglas guardadas. La fecha límite anual se aplicó a los libros pendientes y activos de ' . $anio . '.');
                } elseif ($accion === 'tipo') {
                    $this->guardarTipo->ejecutar(
                        (int)$request->post('id'),
                        $request->post('nombre'),
                        (int)$request->post('dias_prestamo'),
                        $request->post('hasta_fin_periodo') === '1',
                        $request->post('activo', '1') === '1',
                    );
                    $this->session->flash('ok', 'Tipo de material guardado.');
                }
            } catch (ValidationException $e) {
                $this->session->flash('error', $e->getMessage());
            }
            return Response::redirect($this->v->url('reglas'));
        }

        $datos = $this->consultarReglas->ejecutar();
        return $this->view->renderizar('configuracion/reglas', 'Reglas de préstamo', 'reglas', $usuario, [
            'claves' => ActualizarReglasPrestamo::DEFINICION_CLAVES,
            'mapa'   => $datos['mapa'],
            'tipos'  => $datos['tipos'],
        ], 200, 'reglas');
    }
}
