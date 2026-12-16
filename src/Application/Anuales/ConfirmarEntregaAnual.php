<?php
declare(strict_types=1);

namespace Biblioteca\Application\Anuales;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Anuales\Policy\PoliticaFechasAnuales;
use Biblioteca\Domain\Anuales\Repository\AnualesRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ConflictException;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;

/**
 * CU-33: Confirmar por separado la entrega física de un texto anual asignado (RF-60).
 */
final class ConfirmarEntregaAnual
{
    public function __construct(
        private readonly AnualesRepositoryInterface $anuales,
        private readonly MaterialRepositoryInterface $materiales,
        private readonly PrestamoRepositoryInterface $prestamos,
        private readonly TransactionManagerInterface $tx,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return array{prestamo_id: int, titulo: string, anio: int, dni: string} */
    public function ejecutar(int $asignacionId, string $fechaEntrega, int $usuarioId): array
    {
        $hoy = $this->clock->hoy();

        return $this->tx->ejecutar(function () use ($asignacionId, $fechaEntrega, $usuarioId, $hoy): array {
            $a = $this->anuales->buscarAsignacionDetalle($asignacionId, true);
            if ($a === null) {
                throw new NotFoundException('No se encontró la asignación.');
            }

            $errorFecha = PoliticaFechasAnuales::validarFechaEntrega($fechaEntrega, (int)$a['anio'], $hoy);
            if ($errorFecha !== null) {
                throw new ValidationException(['fecha_entrega' => $errorFecha], $errorFecha);
            }

            if ($this->anuales->existePrestamoAnual((int)$a['lector_id'], (int)$a['anio'], (string)$a['asignatura'])) {
                throw new ConflictException('Esta entrega ya está completada.');
            }

            if (empty($a['lector_activo']) || $a['rol'] !== 'lector' || $a['tipo_lector'] !== 'estudiante') {
                throw new ConflictException('El estudiante debe estar activo en el padrón para recibir el libro.');
            }

            $material = $this->materiales->bloquearParaActualizacion((int)$a['material_id']);
            if ($material === null || !$material->activo || $material->disponibles() < 1) {
                throw new ConflictException('El título no está disponible. La entrega sigue pendiente.');
            }

            $fechaPrestamoSql = $fechaEntrega . ($fechaEntrega === $hoy ? ' ' . $this->clock->ahora()->format('H:i:s') : ' 00:00:00');
            $prestamoId = $this->prestamos->crear(
                (int)$a['material_id'],
                (int)$a['lector_id'],
                $fechaPrestamoSql,
                (string)$a['fecha_limite'],
                $usuarioId,
                $material->disponibles() === 1,
                ($a['observacion'] ?? null) !== null ? (string)$a['observacion'] : null,
            );

            $this->anuales->registrarPrestamoAnual(
                $prestamoId,
                (int)$a['lector_id'],
                (int)$a['anio'],
                (string)$a['asignatura'],
                (string)$a['dni'],
                (string)$a['nombres'],
                (string)$a['apellidos'],
                ($a['grado'] ?? null) !== null ? (string)$a['grado'] : null,
                ($a['seccion'] ?? null) !== null ? (string)$a['seccion'] : null,
            );

            return [
                'prestamo_id' => $prestamoId,
                'titulo'      => (string)$a['titulo'],
                'anio'        => (int)$a['anio'],
                'dni'         => (string)$a['dni'],
            ];
        });
    }
}
