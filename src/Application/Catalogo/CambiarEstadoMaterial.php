<?php
declare(strict_types=1);

namespace Biblioteca\Application\Catalogo;

use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Catalogo\Enum\AccionEstadoMaterial;
use Biblioteca\Domain\Catalogo\Enum\TipoMovimiento;
use Biblioteca\Domain\Catalogo\Policy\PoliticaStockMaterial;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\MovimientoInventarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;

/**
 * CU-16: Gestionar deterioro, recuperación, baja, pérdida, reposición e inactivación de material (RF-25, RF-50).
 */
final class CambiarEstadoMaterial
{
    public function __construct(
        private readonly MaterialRepositoryInterface $materiales,
        private readonly MovimientoInventarioRepositoryInterface $movimientos,
        private readonly TransactionManagerInterface $tx,
    ) {
    }

    public function ejecutar(int $materialId, string $accionRaw, int $cantidad, string $observacion, int $usuarioId): void
    {
        $accion = AccionEstadoMaterial::tryFrom($accionRaw);
        if ($accion === null) {
            throw new ValidationException(['accion' => 'Acción no válida.'], 'Acción no válida.');
        }

        $obs = trim($observacion);

        $this->tx->ejecutar(function () use ($materialId, $accion, $cantidad, $obs, $usuarioId): void {
            $material = $this->materiales->bloquearParaActualizacion($materialId);
            if ($material === null) {
                throw new NotFoundException('Material no encontrado.');
            }

            $error = PoliticaStockMaterial::validarAccionEstado($material, $accion, $cantidad, $obs);
            if ($error !== null) {
                throw new ValidationException(['estado' => $error], $error);
            }

            if ($accion === AccionEstadoMaterial::Inactivar || $accion === AccionEstadoMaterial::Activar) {
                $this->materiales->cambiarActivo($materialId, $accion === AccionEstadoMaterial::Activar);
                $this->movimientos->registrar(
                    $materialId,
                    $accion === AccionEstadoMaterial::Activar ? TipoMovimiento::Activar : TipoMovimiento::Inactivar,
                    0,
                    $obs,
                    $usuarioId,
                );
                return;
            }

            match ($accion) {
                AccionEstadoMaterial::Deterioro => $this->materiales->ajustarContadores($materialId, 0, $cantidad, 0),
                AccionEstadoMaterial::Reparado  => $this->materiales->ajustarContadores($materialId, 0, -$cantidad, 0),
                AccionEstadoMaterial::Baja      => $this->materiales->ajustarContadores($materialId, -$cantidad, -$cantidad, 0),
                AccionEstadoMaterial::Perdida   => $this->materiales->ajustarContadores($materialId, 0, 0, $cantidad),
                AccionEstadoMaterial::Reposicion => $this->materiales->ajustarContadores($materialId, 0, 0, -$cantidad),
            };

            $tipoMov = match ($accion) {
                AccionEstadoMaterial::Baja       => TipoMovimiento::AjusteCantidad,
                AccionEstadoMaterial::Deterioro  => TipoMovimiento::Deterioro,
                AccionEstadoMaterial::Reparado   => TipoMovimiento::Reparado,
                AccionEstadoMaterial::Perdida    => TipoMovimiento::Perdida,
                AccionEstadoMaterial::Reposicion => TipoMovimiento::Reposicion,
            };

            $deltaMov = $accion === AccionEstadoMaterial::Baja ? -$cantidad : $cantidad;
            $obsMov = ($accion === AccionEstadoMaterial::Baja ? 'Baja por deterioro. ' : '') . $obs;
            $this->movimientos->registrar($materialId, $tipoMov, $deltaMov, $obsMov, $usuarioId);
        });
    }
}
