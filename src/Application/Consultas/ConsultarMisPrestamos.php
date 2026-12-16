<?php
declare(strict_types=1);

namespace Biblioteca\Application\Consultas;

use Biblioteca\Application\Shared\Port\ConsultasReadRepositoryInterface;
use Biblioteca\Domain\Anuales\Repository\AnualesRepositoryInterface;
use Biblioteca\Domain\Circulacion\Policy\PoliticaPrestamo;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Cuentas\Entity\Usuario;

/**
 * CU-23: Consultar préstamos activos, textos anuales pendientes e historial propio del lector (RF-10, RF-11, RF-39, RF-65).
 */
final class ConsultarMisPrestamos
{
    public function __construct(
        private readonly ConsultasReadRepositoryInterface $consultas,
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly ?AnualesRepositoryInterface $anuales = null,
    ) {
    }

    /**
     * @return array{
     *   activos: list<array<string, mixed>>,
     *   pendientes: list<array<string, mixed>>,
     *   total_historial: int,
     *   historial: list<array<string, mixed>>,
     *   limite: int,
     *   activos_en_curso: int
     * }
     */
    public function ejecutar(Usuario $lector, int $offset, int $limite): array
    {
        $datos = $this->consultas->obtenerMisPrestamos((int)$lector->id(), $offset, $limite);
        $reglas = $this->configuracion->obtenerReglas();
        $activosEnCurso = count(array_filter(
            $datos['activos'],
            static fn(array $r): bool => $r['estado'] === 'activo' && ($r['anio_anual'] ?? null) === null,
        ));

        return [
            'activos'          => $datos['activos'],
            'pendientes'       => $this->anuales !== null ? $this->anuales->listarPendientesDeLector((int)$lector->id()) : [],
            'total_historial'  => $datos['total_historial'],
            'historial'        => $datos['historial'],
            'limite'           => PoliticaPrestamo::limiteLector($lector, $reglas),
            'activos_en_curso' => $activosEnCurso,
        ];
    }
}
