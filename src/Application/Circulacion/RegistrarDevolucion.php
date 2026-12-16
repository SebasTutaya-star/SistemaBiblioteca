<?php
declare(strict_types=1);

namespace Biblioteca\Application\Circulacion;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Anuales\Policy\PoliticaFechasAnuales;
use Biblioteca\Domain\Catalogo\Enum\TipoMovimiento;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\MovimientoInventarioRepositoryInterface;
use Biblioteca\Domain\Circulacion\Enum\CondicionDevolucion;
use Biblioteca\Domain\Circulacion\Enum\EstadoPrestamo;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;

/**
 * CU-19: Registrar devolución o pérdida de un préstamo activo (RF-23, RF-24, RF-25, RF-36..RF-38).
 */
final class RegistrarDevolucion
{
    public function __construct(
        private readonly PrestamoRepositoryInterface $prestamos,
        private readonly MaterialRepositoryInterface $materiales,
        private readonly MovimientoInventarioRepositoryInterface $movimientos,
        private readonly TransactionManagerInterface $tx,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return array{mensaje: string, estado_final: string} */
    public function ejecutar(
        int $prestamoId,
        string $resultadoRaw,
        string $observacion,
        int $recibidoPorId,
        ?string $fechaRecepcion = null,
    ): array {
        $condicion = CondicionDevolucion::tryFrom($resultadoRaw);
        if ($condicion === null) {
            throw new ValidationException(['resultado' => 'Seleccione el estado en que se recibe el material.'], 'Seleccione el estado en que se recibe el material.');
        }

        $obs = mb_substr(trim($observacion), 0, 255);
        $hoy = $this->clock->hoy();

        return $this->tx->ejecutar(function () use ($prestamoId, $condicion, $obs, $recibidoPorId, $fechaRecepcion, $hoy): array {
            $detalle = $this->prestamos->buscarDetallePorId($prestamoId);
            if ($detalle === null) {
                throw new NotFoundException('El préstamo no existe o ya no está activo.');
            }

            $esAnual = ($detalle['anio_anual'] ?? null) !== null;
            $fechaEfectiva = ($esAnual && $fechaRecepcion !== null && $fechaRecepcion !== '') ? $fechaRecepcion : $hoy;
            $fechaEntrega = substr((string)$detalle['fecha_prestamo'], 0, 10);
            if ($esAnual) {
                $errFecha = PoliticaFechasAnuales::validarFechaRecepcion($fechaEfectiva, $fechaEntrega, $hoy);
                if ($errFecha !== null) {
                    throw new ValidationException(['fecha_recepcion' => $errFecha], $errFecha);
                }
            }

            $estadoBloqueado = $this->prestamos->bloquearEstadoParaActualizacion($prestamoId);
            if ($estadoBloqueado !== EstadoPrestamo::Activo->value) {
                throw new ConflictException('Este préstamo ya fue cerrado por otro usuario.');
            }

            $obsPrev = (string)($detalle['observacion'] ?? '');
            $obsTotal = mb_substr(trim(($obsPrev !== '' ? $obsPrev . ' | ' : '') . $obs, ' |'), -255);
            $obsFinal = $obsTotal !== '' ? $obsTotal : null;
            $nombreLector = trim(((string)$detalle['nombres']) . ' ' . ((string)$detalle['apellidos']));
            $materialId = (int)$detalle['material_id'];
            $ahoraSql = $fechaEfectiva . ' ' . $this->clock->ahora()->format('H:i:s');

            if ($condicion === CondicionDevolucion::Perdido) {
                $this->prestamos->marcarPerdido($prestamoId, $ahoraSql, $recibidoPorId, $obsFinal);
                $this->materiales->incrementarPerdida($materialId, 1);
                $this->movimientos->registrar(
                    $materialId,
                    TipoMovimiento::Perdida,
                    1,
                    'Perdido por ' . $nombreLector . " (préstamo #$prestamoId). $obs",
                    $recibidoPorId,
                );
                return [
                    'mensaje'      => 'Se registró la pérdida. El lector queda pendiente de reponer el mismo libro.',
                    'estado_final' => EstadoPrestamo::Perdido->value,
                ];
            }

            $this->prestamos->marcarDevuelto($prestamoId, $ahoraSql, $recibidoPorId, $condicion->value, $obsFinal);
            if ($condicion === CondicionDevolucion::Deteriorado) {
                $this->materiales->incrementarDeteriorada($materialId, 1);
                $this->movimientos->registrar(
                    $materialId,
                    TipoMovimiento::Deterioro,
                    1,
                    'Devuelto deteriorado por ' . $nombreLector . " (préstamo #$prestamoId). $obs",
                    $recibidoPorId,
                );
            }

            $msg = 'Devolución registrada. ' . ($condicion === CondicionDevolucion::Bueno
                ? 'El ejemplar vuelve a estar disponible.'
                : 'El ejemplar quedó como deteriorado.');

            return [
                'mensaje'      => $msg,
                'estado_final' => EstadoPrestamo::Devuelto->value,
            ];
        });
    }
}
