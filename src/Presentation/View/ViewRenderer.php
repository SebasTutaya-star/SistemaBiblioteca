<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\View;

use Biblioteca\Application\Consultas\ConsultarAlertas;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Presentation\Http\PhpSessionStore;
use Biblioteca\Presentation\Http\Response;

final class ViewRenderer
{
    public function __construct(
        private readonly string $templatesDir,
        private readonly string $raizPublica,
        private readonly ViewHelper $v,
        private readonly PhpSessionStore $session,
        private readonly ConsultarAlertas $alertas,
    ) {
    }

    /** @param array<string, mixed> $datos */
    public function renderizar(
        string $plantilla,
        string $titulo,
        string $actual = '',
        ?Usuario $usuario = null,
        array $datos = [],
        int $status = 200,
        string $paginaActual = 'inicio',
    ): Response {
        $v = $this->v;
        $flashes = $this->session->tomarFlash();
        $totalAlertas = ($usuario !== null && $v->puede($usuario, 'alertas.ver'))
            ? $this->alertas->contarTotal()
            : 0;
        $raizPublica = $this->raizPublica;
        $templatesDir = $this->templatesDir;

        ob_start();
        try {
            require $this->templatesDir . '/layout/layout_inicio.php';
            $this->incluirPlantilla($this->templatesDir . '/' . $plantilla . '.php', $v, $datos);
            require $this->templatesDir . '/layout/layout_fin.php';
            $html = (string)ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        return Response::html($v->prepararHtmlResponsive($html), $status);
    }

    /** @param array<string, mixed> $__datos */
    private function incluirPlantilla(string $__tpl, ViewHelper $v, array $__datos): void
    {
        extract($__datos, EXTR_SKIP);
        require $__tpl;
    }

    /** @param array<string, mixed> $datos */
    public function renderizarCrudo(string $plantilla, array $datos = [], int $status = 200): Response
    {
        $v = $this->v;
        ob_start();
        extract($datos, EXTR_SKIP);
        require $this->templatesDir . '/' . $plantilla . '.php';
        $html = (string)ob_get_clean();
        return Response::html($html, $status);
    }
}
