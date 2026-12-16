<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Domain\Catalogo\Entity\MovimientoInventario;
use Biblioteca\Domain\Catalogo\Enum\TipoMovimiento;
use Biblioteca\Domain\Catalogo\Repository\MovimientoInventarioRepositoryInterface;

final class PdoMovimientoInventarioRepository implements MovimientoInventarioRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function registrar(int $materialId, TipoMovimiento $tipo, int $cantidad, string $observacion, int $usuarioId): void
    {
        $st = $this->pdo->prepare(
            'INSERT INTO movimientos_inventario (material_id, tipo, cantidad, observacion, usuario_id) VALUES (?,?,?,?,?)'
        );
        $st->execute([$materialId, $tipo->value, $cantidad, mb_substr($observacion, 0, 255), $usuarioId]);
    }

    public function listarPorMaterial(int $materialId, int $limite = 30): array
    {
        $st = $this->pdo->prepare(
            "SELECT mv.*, u.nombres, u.apellidos
             FROM movimientos_inventario mv JOIN usuarios u ON u.id = mv.usuario_id
             WHERE mv.material_id = ? ORDER BY mv.fecha DESC LIMIT $limite"
        );
        $st->execute([$materialId]);
        $out = [];
        foreach ($st->fetchAll() as $r) {
            $out[] = new MovimientoInventario(
                id: (int)$r['id'],
                materialId: (int)$r['material_id'],
                tipo: TipoMovimiento::from((string)$r['tipo']),
                cantidad: (int)$r['cantidad'],
                observacion: (string)($r['observacion'] ?? ''),
                usuarioId: (int)$r['usuario_id'],
                fecha: (string)$r['fecha'],
                responsableNombre: trim(((string)$r['nombres']) . ' ' . ((string)$r['apellidos'])),
            );
        }
        return $out;
    }
}
