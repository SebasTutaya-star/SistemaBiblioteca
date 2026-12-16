<?php
declare(strict_types=1);

namespace Biblioteca\Application\Anuales;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Anuales\Policy\PoliticaFechasAnuales;
use Biblioteca\Domain\Anuales\Repository\AnualesRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;

/**
 * CU-34: Editar fecha límite de asignación pendiente/préstamo anual activo o corregir fecha real de devolución (RF-62).
 */
final class EditarFechaAnual
{
    public function __construct(
        private readonly AnualesRepositoryInterface $anuales,
        private readonly TransactionManagerInterface $tx,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return array<string, mixed> */
    public function consultarParaEdicion(int $asignacionId): array
    {
        $asignacion = $this->anuales->buscarAsignacionDetalle($asignacionId, false);
        if ($asignacion === null) {
            throw new NotFoundException('La fecha de esta asignación no está disponible para edición.');
        }

        $prestamo = $this->anuales->buscarPrestamoDeAsignacion(
            (int)$asignacion['lector_id'],
            (int)$asignacion['anio'],
            (string)$asignacion['asignatura'],
            false,
        );
        $estado = (string)($prestamo['estado'] ?? 'pendiente');
        if (!in_array($estado, ['pendiente', 'activo', 'devuelto'], true)) {
            throw new ConflictException('La fecha de esta asignación no está disponible para edición.');
        }

        $esReal = $estado === 'devuelto';
        $minimo = $prestamo !== null ? substr((string)$prestamo['fecha_prestamo'], 0, 10) : ((int)$asignacion['anio'] . '-01-01');
        $registrada = $esReal
            ? substr((string)($prestamo['fecha_devolucion'] ?? ''), 0, 10)
            : (string)($prestamo['fecha_vencimiento'] ?? $asignacion['fecha_limite']);

        return [
            'asignacion' => $asignacion,
            'prestamo'   => $prestamo,
            'estado'     => $estado,
            'es_real'    => $esReal,
            'etiqueta'   => $esReal ? 'Fecha real de devolución' : 'Fecha límite de devolución',
            'minimo'     => $minimo,
            'registrada' => $registrada,
        ];
    }

    /** @return array{etiqueta: string, fecha: string, anio: int, dni: string} */
    public function ejecutar(int $asignacionId, string $estadoEsperado, string $fecha): array
    {
        $hoy = $this->clock->hoy();

        return $this->tx->ejecutar(function () use ($asignacionId, $estadoEsperado, $fecha, $hoy): array {
            $asignacion = $this->anuales->buscarAsignacionDetalle($asignacionId, true);
            if ($asignacion === null) {
                throw new NotFoundException('La fecha de esta asignación no está disponible para edición.');
            }

            $prestamo = $this->anuales->buscarPrestamoDeAsignacion(
                (int)$asignacion['lector_id'],
                (int)$asignacion['anio'],
                (string)$asignacion['asignatura'],
                true,
            );
            $estado = (string)($prestamo['estado'] ?? 'pendiente');
            if (!in_array($estado, ['pendiente', 'activo', 'devuelto'], true)) {
                throw new ConflictException('La fecha de esta asignación no está disponible para edición.');
            }
            if ($estadoEsperado !== $estado) {
                throw new ConflictException('El préstamo cambió de estado. Revise la fecha antes de volver a guardar.');
            }

            $esReal = $estado === 'devuelto';
            $etiqueta = $esReal ? 'Fecha real de devolución' : 'Fecha límite de devolución';
            $minimo = $prestamo !== null ? substr((string)$prestamo['fecha_prestamo'], 0, 10) : ((int)$asignacion['anio'] . '-01-01');
            $minLegible = date('d/m/Y', (int)strtotime($minimo));

            $error = PoliticaFechasAnuales::validarEdicionFecha($fecha, $minimo, $esReal, $hoy, $minLegible);
            if ($error !== null) {
                throw new ValidationException(['fecha' => $error], $error);
            }

            if ($esReal) {
                $this->anuales->actualizarFechaDevolucionReal((int)$prestamo['id'], $fecha);
            } else {
                $this->anuales->actualizarFechaLimiteAsignacion($asignacionId, $fecha, $prestamo !== null ? (int)$prestamo['id'] : null);
            }

            return [
                'etiqueta' => $etiqueta,
                'fecha'    => $fecha,
                'anio'     => (int)$asignacion['anio'],
                'dni'      => (string)$asignacion['dni'],
            ];
        });
    }
}
