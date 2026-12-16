<?php
declare(strict_types=1);

namespace Biblioteca\Application\Catalogo;

use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Catalogo\Enum\TipoMovimiento;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\MovimientoInventarioRepositoryInterface;

/**
 * CU-17b: Confirmar y persistir lote validado del catálogo (RF-52).
 */
final class AplicarCatalogo
{
    public function __construct(
        private readonly MaterialRepositoryInterface $materiales,
        private readonly MovimientoInventarioRepositoryInterface $movimientos,
        private readonly TransactionManagerInterface $tx,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $filas
     * @return array{insertados: int, omitidos: list<string>}
     */
    public function ejecutar(array $filas, string $archivo, int $usuarioId): array
    {
        return $this->tx->ejecutar(function () use ($filas, $archivo, $usuarioId): array {
            $insertados = 0;
            $omitidos = [];
            foreach ($filas as $f) {
                $codigo = (string)$f['codigo'];
                if ($this->materiales->buscarPorCodigo($codigo) !== null) {
                    $omitidos[] = "Fila {$f['_fila']}: el código {$codigo} ya existe.";
                    continue;
                }
                $nuevoId = $this->materiales->crear([
                    'codigo'           => $codigo,
                    'titulo'           => (string)$f['titulo'],
                    'autor'            => ((string)$f['autor']) !== '' ? (string)$f['autor'] : null,
                    'editorial'        => ((string)$f['editorial']) !== '' ? (string)$f['editorial'] : null,
                    'anio'             => ((string)$f['anio']) !== '' ? (int)$f['anio'] : null,
                    'area'             => ((string)$f['area']) !== '' ? (string)$f['area'] : null,
                    'nivel'            => ((string)$f['nivel']) !== '' ? (string)$f['nivel'] : null,
                    'tema'             => ((string)$f['tema']) !== '' ? (string)$f['tema'] : null,
                    'descripcion'      => ((string)$f['descripcion']) !== '' ? (string)$f['descripcion'] : null,
                    'tipo_material_id' => $f['tipo_id'] ?? null,
                    'cantidad_total'   => (int)$f['cantidad'],
                    'ubicacion'        => ((string)$f['ubicacion']) !== '' ? (string)$f['ubicacion'] : null,
                ], $usuarioId);

                $this->movimientos->registrar(
                    $nuevoId,
                    TipoMovimiento::Importacion,
                    (int)$f['cantidad'],
                    'Importado desde ' . $archivo . ' (fila ' . $f['_fila'] . ')',
                    $usuarioId,
                );
                $insertados++;
            }

            return ['insertados' => $insertados, 'omitidos' => $omitidos];
        });
    }
}
