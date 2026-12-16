<?php
declare(strict_types=1);

namespace Biblioteca\Application\Consultas;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\ConsultasReadRepositoryInterface;
use Biblioteca\Domain\Circulacion\Policy\PoliticaPrestamo;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;

/**
 * CU-27: Obtener datos del panel de control según rol autenticado (RF-02, RF-18, RF-56).
 */
final class ObtenerPanel
{
    public function __construct(
        private readonly ConsultasReadRepositoryInterface $consultas,
        private readonly PrestamoRepositoryInterface $prestamos,
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return array<string, mixed> */
    public function ejecutar(Usuario $usuario): array
    {
        $reglas = $this->configuracion->obtenerReglas();

        if ($usuario->esLector()) {
            $datos = $this->consultas->obtenerResumenPanelLector((int)$usuario->id());
            return [
                'modo'          => 'lector',
                'situacion'     => $this->prestamos->situacionLector((int)$usuario->id(), $this->clock->hoy()),
                'limite'        => PoliticaPrestamo::limiteLector($usuario, $reglas),
                'reglas'        => $reglas,
                'lecturas'      => $datos['lecturas'],
                'seleccion'     => $datos['seleccion'],
            ];
        }

        if (PoliticaPermisos::puede($usuario, 'catalogo.gestionar')) {
            $anio = (int)$this->clock->ahora()->format('Y');
            $datos = $this->consultas->obtenerResumenPanelPersonal($anio);
            return [
                'modo'        => 'personal',
                'anio'        => $anio,
                'inventario'  => $datos['inventario'],
                'seguimiento' => $datos['seguimiento'],
                'escasos'     => $datos['escasos'],
                'meses'       => $datos['meses'],
                'devoluciones'=> $datos['devoluciones'],
                'areas'       => $datos['areas'],
            ];
        }

        return [
            'modo'   => 'admin',
            'conteo' => $this->usuarios->contarActivosPorRol(),
        ];
    }
}
