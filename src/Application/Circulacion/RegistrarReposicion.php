<?php
declare(strict_types=1);

namespace Biblioteca\Application\Circulacion;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Catalogo\Enum\TipoMovimiento;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\MovimientoInventarioRepositoryInterface;
use Biblioteca\Domain\Circulacion\Enum\EstadoPrestamo;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Domain\Shared\Exception\NotFoundException;

/**
 * CU-21: Registrar reposición física de un libro perdido en préstamo (RF-40).
 */
final class RegistrarReposicion
{
    public function __construct(
        private readonly PrestamoRepositoryInterface $prestamos,
        private readonly MaterialRepositoryInterface $materiales,
        private readonly MovimientoInventarioRepositoryInterface $movimientos,
        private readonly TransactionManagerInterface $tx,
        private readonly ClockInterface $clock,
    ) {
    }

    public function ejecutar(int $prestamoId, string $observacion, int $usuarioId): void
    {
        $obs = mb_substr(trim($observacion), 0, 200);

        $this->tx->ejecutar(function () use ($prestamoId, $obs, $usuarioId): void {
            $detalle = $this->prestamos->buscarDetallePorId($prestamoId);
            if ($detalle === null) {
                throw new NotFoundException('El préstamo no existe.');
            }

            $estado = $this->prestamos->bloquearEstadoParaActualizacion($prestamoId);
            if ($estado !== EstadoPrestamo::Perdido->value) {
                throw new ConflictException('El préstamo no está registrado como perdido.');
            }

            $materialId = (int)$detalle['material_id'];
            $nombreLector = trim(((string)$detalle['nombres']) . ' ' . ((string)$detalle['apellidos']));

            $this->prestamos->marcarRepuesto($prestamoId, $this->clock->ahoraSql(), $usuarioId);
            $this->materiales->decrementarPerdida($materialId, 1);
            $this->movimientos->registrar(
                $materialId,
                TipoMovimiento::Reposicion,
                1,
                'Repuesto por ' . $nombreLector . " (préstamo #$prestamoId). $obs",
                $usuarioId,
            );
        });
    }
}
