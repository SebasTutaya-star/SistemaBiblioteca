<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Web\Controller;

use Biblioteca\Application\Consultas\ObtenerPanel;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;
use Biblioteca\Presentation\View\ViewRenderer;

final class PanelController
{
    public function __construct(
        private readonly ObtenerPanel $obtenerPanel,
        private readonly ViewRenderer $view,
    ) {
    }

    public function inicio(Request $request, Usuario $usuario): Response
    {
        $accesos = [
            ['prestamo_nuevo',    'Registrar préstamo',   'prestamos.gestionar', 'swap',   'Prestar un material a un lector.'],
            ['prestamos_anuales', 'Préstamos anuales',    'prestamos.anuales',   'book',   'Entrega y seguimiento de textos escolares.'],
            ['prestamos',         'Registrar devolución', 'prestamos.gestionar', 'list',   'Ver préstamos activos y recibir libros.'],
            ['catalogo',       'Buscar en el catálogo','catalogo.consultar',  'book',   'Buscar por título, autor, tema, área, nivel o código.'],
            ['material_form',  'Registrar material',   'catalogo.gestionar',  'upload', 'Agregar un libro nuevo al catálogo.'],
            ['mis_prestamos',  'Mis préstamos',        'historial.propio',    'list',   'Ver mis préstamos, fechas de devolución e historial.'],
            ['alertas',        'Alertas',              'alertas.ver',         'bell',   'Vencidos, próximos a vencer y pendientes.'],
            ['reportes',       'Reportes',             'reportes.generar',    'chart',  'Reportes mensuales y anuales en Excel o PDF.'],
            ['usuarios',       'Usuarios',             'usuarios.gestionar',  'users',  'Cuentas, roles y estado de los usuarios.'],
            ['padron',         'Padrón anual',         'usuarios.gestionar',  'upload', 'Actualizar estudiantes y docentes del periodo.'],
        ];

        $panel = $this->obtenerPanel->ejecutar($usuario);

        return $this->view->renderizar('panel/panel', 'Panel de control', 'inicio', $usuario, [
            'u'       => $usuario,
            'accesos' => $accesos,
            'panel'   => $panel,
        ], 200, 'inicio');
    }
}
