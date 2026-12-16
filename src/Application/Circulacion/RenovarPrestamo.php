<?php
declare(strict_types=1);

namespace Biblioteca\Application\Circulacion;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Circulacion\Enum\EstadoPrestamo;
use Biblioteca\Domain\Circulacion\Policy\PoliticaRenovacion;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Circulacion\Repository\RenovacionRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;

/**
 * CU-20: Autorizar renovación/ampliación de plazo de un préstamo activo (RF-23, RF-35, RF-55).
 */
final class RenovarPrestamo
{
    public function __construct(
        private readonly PrestamoRepositoryInterface $prestamos,
        private readonly RenovacionRepositoryInterface $renovaciones,
        private readonly TransactionManagerInterface $tx,
        private readonly ClockInterface $clock,
    ) {
    }

    public function ejecutar(int $prestamoId, string $fechaNueva, string $justificacion, int $autorizadoPorId): void
    {
        $detalle = $this->prestamos->buscarDetallePorId($prestamoId);
        if ($detalle === null) {
            throw new NotFoundException('Préstamo no encontrado.');
        }
        if ($detalle['estado'] !== EstadoPrestamo::Activo->value) {
            throw new ConflictException('Solo se pueden renovar préstamos activos.');
        }

        $justLimpia = trim($justificacion);
        $error = PoliticaRenovacion::validar((string)$detalle['fecha_vencimiento'], $fechaNueva, $justLimpia, $this->clock->hoy());
        if ($error !== null) {
            throw new ValidationException(['renovacion' => $error], $error);
        }

        $this->tx->ejecutar(function () use ($prestamoId, $detalle, $fechaNueva, $justLimpia, $autorizadoPorId): void {
            $estado = $this->prestamos->bloquearEstadoParaActualizacion($prestamoId);
            if ($estado !== EstadoPrestamo::Activo->value) {
                throw new ConflictException('Solo se pueden renovar préstamos activos.');
            }
            $this->renovaciones->registrar(
                $prestamoId,
                (string)$detalle['fecha_vencimiento'],
                $fechaNueva,
                mb_substr($justLimpia, 0, 255),
                $autorizadoPorId,
            );
            $this->prestamos->actualizarVencimientoPorRenovacion($prestamoId, $fechaNueva);
        });
    }
}
