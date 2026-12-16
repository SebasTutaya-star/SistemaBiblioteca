<?php
declare(strict_types=1);

namespace Biblioteca\Application\Circulacion;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Catalogo\Entity\Material;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\TipoMaterialRepositoryInterface;
use Biblioteca\Domain\Circulacion\Policy\CalculadoraVencimiento;
use Biblioteca\Domain\Circulacion\Policy\PoliticaPrestamo;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Circulacion\ValueObject\ResultadoValidacionPrestamo;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;

/**
 * CU-18: Registrar préstamo con verificación de reglas, bloqueo pesimista y confirmación de advertencias
 * (RF-21, RF-22, RF-27..RF-34, RF-54).
 */
final class RegistrarPrestamo
{
    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly MaterialRepositoryInterface $materiales,
        private readonly TipoMaterialRepositoryInterface $tipos,
        private readonly PrestamoRepositoryInterface $prestamos,
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly TransactionManagerInterface $tx,
        private readonly ClockInterface $clock,
    ) {
    }

    public function sugerirVencimiento(Material $material): string
    {
        $tipo = $material->tipoMaterialId !== null ? $this->tipos->buscarPorId($material->tipoMaterialId) : null;
        return CalculadoraVencimiento::sugerir($tipo, $this->configuracion->obtenerReglas(), $this->clock->hoy());
    }

    /**
     * @return array{
     *   guardado: bool,
     *   prestamo_id: ?int,
     *   requiere_confirmacion: bool,
     *   validacion: ResultadoValidacionPrestamo,
     *   lector: ?Usuario,
     *   material: ?Material
     * }
     */
    public function ejecutar(
        int $lectorId,
        int $materialId,
        string $fechaVencimiento,
        string $observacion,
        int $registradoPorId,
        bool $confirmadoAdvertencias = false,
    ): array {
        return $this->tx->ejecutar(function () use (
            $lectorId,
            $materialId,
            $fechaVencimiento,
            $observacion,
            $registradoPorId,
            $confirmadoAdvertencias,
        ): array {
            $lector = $lectorId > 0 ? $this->usuarios->buscarPorId($lectorId) : null;
            $material = $materialId > 0 ? $this->materiales->bloquearParaActualizacion($materialId) : null;

            $hoy = $this->clock->hoy();
            $reglas = $this->configuracion->obtenerReglas();
            $situacion = ($lector !== null && $lector->esLector())
                ? $this->prestamos->situacionLector((int)$lector->id(), $hoy)
                : null;
            $tieneMismo = ($lector !== null && $lector->esLector() && $material !== null)
                ? $this->prestamos->lectorTieneMaterialActivo((int)$lector->id(), (int)$material->id)
                : false;

            $validacion = PoliticaPrestamo::validar(
                $lector,
                $material,
                $fechaVencimiento,
                $hoy,
                $reglas,
                $situacion,
                $tieneMismo,
            );

            if (!$validacion->tieneErrores() && (!$validacion->tieneAdvertencias() || $confirmadoAdvertencias)) {
                $unico = $material->disponibles() === 1;
                $obsLimpia = trim($observacion);
                $prestamoId = $this->prestamos->crear(
                    (int)$material->id,
                    (int)$lector->id(),
                    $this->clock->ahoraSql(),
                    $fechaVencimiento,
                    $registradoPorId,
                    $unico,
                    $obsLimpia !== '' ? mb_substr($obsLimpia, 0, 255) : null,
                );

                return [
                    'guardado'              => true,
                    'prestamo_id'           => $prestamoId,
                    'requiere_confirmacion' => false,
                    'validacion'            => $validacion,
                    'lector'                => $lector,
                    'material'              => $material,
                ];
            }

            return [
                'guardado'              => false,
                'prestamo_id'           => null,
                'requiere_confirmacion' => $validacion->requiereConfirmacion(),
                'validacion'            => $validacion,
                'lector'                => $lector,
                'material'              => $material,
            ];
        });
    }
}
