<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Domain\Catalogo\Entity\TipoMaterial;
use Biblioteca\Domain\Catalogo\Repository\TipoMaterialRepositoryInterface;

final class PdoTipoMaterialRepository implements TipoMaterialRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function buscarPorId(int $id): ?TipoMaterial
    {
        $st = $this->pdo->prepare('SELECT * FROM tipos_material WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ? TipoMaterial::desdeFila($r) : null;
    }

    public function existeNombre(string $nombre, int $excluirId = 0): bool
    {
        $st = $this->pdo->prepare('SELECT id FROM tipos_material WHERE nombre = ? AND id <> ?');
        $st->execute([$nombre, $excluirId]);
        return $st->fetchColumn() !== false;
    }

    public function listarActivos(): array
    {
        $st = $this->pdo->query('SELECT * FROM tipos_material WHERE activo = 1 ORDER BY nombre');
        return array_map(static fn(array $r): TipoMaterial => TipoMaterial::desdeFila($r), $st->fetchAll());
    }

    public function listarTodosConUso(): array
    {
        $st = $this->pdo->query(
            'SELECT t.*, (SELECT COUNT(*) FROM materiales m WHERE m.tipo_material_id = t.id) AS usados
             FROM tipos_material t ORDER BY t.nombre'
        );
        return array_map(static fn(array $r): TipoMaterial => TipoMaterial::desdeFila($r), $st->fetchAll());
    }

    public function crear(string $nombre, int $diasPrestamo, bool $hastaFinPeriodo): int
    {
        $st = $this->pdo->prepare('INSERT INTO tipos_material (nombre, dias_prestamo, hasta_fin_periodo) VALUES (?,?,?)');
        $st->execute([$nombre, $diasPrestamo, $hastaFinPeriodo ? 1 : 0]);
        return (int)$this->pdo->lastInsertId();
    }

    public function actualizar(int $id, string $nombre, int $diasPrestamo, bool $hastaFinPeriodo, bool $activo): void
    {
        $st = $this->pdo->prepare('UPDATE tipos_material SET nombre=?, dias_prestamo=?, hasta_fin_periodo=?, activo=? WHERE id=?');
        $st->execute([$nombre, $diasPrestamo, $hastaFinPeriodo ? 1 : 0, $activo ? 1 : 0, $id]);
    }
}
