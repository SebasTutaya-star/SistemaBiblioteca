<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Web\Controller;

use Biblioteca\Application\Catalogo\SugerirCodigo;
use Biblioteca\Application\Catalogo\VerificarCodigo;
use Biblioteca\Application\Circulacion\BuscarParaCirculacion;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;

/**
 * Endpoints JSON internos consumidos por assets/js/app.js (mantiene 100% compatibilidad con la UI).
 */
final class ApiInternaController
{
    public function __construct(
        private readonly BuscarParaCirculacion $buscarParaCirculacion,
        private readonly SugerirCodigo $sugerirCodigo,
        private readonly VerificarCodigo $verificarCodigo,
    ) {
    }

    public function buscar(Request $request, ?Usuario $usuario = null): Response
    {
        $tipo = $request->query('tipo');
        if ($tipo === 'estudiante' && !PoliticaPermisos::puede($usuario, 'prestamos.anuales')) {
            return Response::json(['error' => 'Acceso no permitido.'], 403);
        }
        $out = $this->buscarParaCirculacion->ejecutar($tipo, $request->query('q'));
        return Response::json($out);
    }

    public function codigo(Request $request): Response
    {
        if ($request->query('accion') === 'sugerir') {
            $codigo = $this->sugerirCodigo->ejecutar(
                $request->query('area'),
                $request->query('titulo'),
                $request->query('anio'),
            );
            return Response::json(['codigo' => $codigo]);
        }

        return Response::json($this->verificarCodigo->ejecutar(
            $request->query('codigo'),
            (int)$request->query('id'),
        ));
    }
}
