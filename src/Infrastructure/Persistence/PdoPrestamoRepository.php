<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Domain\Circulacion\Entity\Prestamo;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Circulacion\ValueObject\SituacionLector;

final class PdoPrestamoRepository implements PrestamoRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function buscarPorId(int $id): ?Prestamo
    {
        $st = $this->pdo->prepare('SELECT * FROM prestamos WHERE id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ? Prestamo::desdeFila($r) : null;
    }

    public function buscarDetallePorId(int $id): ?array
    {
        $st = $this->pdo->prepare(
            'SELECT p.*, a.anio AS anio_anual, m.codigo, m.titulo, m.autor, u.nombres, u.apellidos, u.dni, u.tipo_lector, u.grado, u.seccion
             FROM prestamos p JOIN materiales m ON m.id = p.material_id JOIN usuarios u ON u.id = p.lector_id
             LEFT JOIN prestamos_anuales a ON a.prestamo_id = p.id
             WHERE p.id = ?'
        );
        $st->execute([$id]);
        $r = $st->fetch();
        return $r ?: null;
    }

    public function bloquearEstadoParaActualizacion(int $id): ?string
    {
        $st = $this->pdo->prepare('SELECT estado FROM prestamos WHERE id = ? FOR UPDATE');
        $st->execute([$id]);
        $val = $st->fetchColumn();
        return $val === false ? null : (string)$val;
    }

    public function situacionLector(int $lectorId, string $hoy): SituacionLector
    {
        $st = $this->pdo->prepare(
            "SELECT SUM(p.estado = 'activo' AND a.prestamo_id IS NULL) AS activos,
                    SUM(p.estado = 'activo' AND p.fecha_vencimiento < ?) AS vencidos,
                    SUM(p.estado = 'perdido') AS perdidos
             FROM prestamos p LEFT JOIN prestamos_anuales a ON a.prestamo_id = p.id
             WHERE p.lector_id = ?"
        );
        $st->execute([$hoy, $lectorId]);
        $r = $st->fetch() ?: [];
        return new SituacionLector(
            activos: (int)($r['activos'] ?? 0),
            vencidos: (int)($r['vencidos'] ?? 0),
            perdidos: (int)($r['perdidos'] ?? 0),
        );
    }

    public function lectorTieneMaterialActivo(int $lectorId, int $materialId): bool
    {
        $st = $this->pdo->prepare("SELECT COUNT(*) FROM prestamos WHERE lector_id = ? AND material_id = ? AND estado = 'activo'");
        $st->execute([$lectorId, $materialId]);
        return (int)$st->fetchColumn() > 0;
    }

    public function crear(
        int $materialId,
        int $lectorId,
        string $fechaPrestamoSql,
        string $fechaVencimiento,
        int $registradoPor,
        bool $avisoUnicoEjemplar,
        ?string $observacion,
    ): int {
        $st = $this->pdo->prepare(
            'INSERT INTO prestamos (material_id, lector_id, fecha_prestamo, fecha_vencimiento, registrado_por, aviso_unico_ejemplar, observacion)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $st->execute([
            $materialId,
            $lectorId,
            $fechaPrestamoSql,
            $fechaVencimiento,
            $registradoPor,
            $avisoUnicoEjemplar ? 1 : 0,
            $observacion,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function marcarPerdido(int $id, string $fechaDevolucionSql, int $recibidoPor, ?string $observacion): void
    {
        $st = $this->pdo->prepare(
            "UPDATE prestamos SET estado = 'perdido', fecha_devolucion = ?, recibido_por = ?, observacion = ? WHERE id = ?"
        );
        $st->execute([$fechaDevolucionSql, $recibidoPor, $observacion, $id]);
    }

    public function marcarDevuelto(int $id, string $fechaDevolucionSql, int $recibidoPor, string $condicion, ?string $observacion): void
    {
        $st = $this->pdo->prepare(
            "UPDATE prestamos SET estado = 'devuelto', fecha_devolucion = ?, recibido_por = ?, condicion_devolucion = ?, observacion = ? WHERE id = ?"
        );
        $st->execute([$fechaDevolucionSql, $recibidoPor, $condicion, $observacion, $id]);
    }

    public function actualizarVencimientoPorRenovacion(int $id, string $fechaNueva): void
    {
        $st = $this->pdo->prepare('UPDATE prestamos SET fecha_vencimiento = ?, renovaciones = renovaciones + 1 WHERE id = ?');
        $st->execute([$fechaNueva, $id]);
    }

    public function marcarRepuesto(int $id, string $fechaReposicionSql, int $reposicionPor): void
    {
        $st = $this->pdo->prepare(
            "UPDATE prestamos SET estado = 'repuesto', fecha_reposicion = ?, reposicion_por = ? WHERE id = ?"
        );
        $st->execute([$fechaReposicionSql, $reposicionPor, $id]);
    }

    public function listarPaginado(string $filtro, string $texto, int $diasAlerta, string $hoy, int $offset, int $limite): array
    {
        $where = [];
        $params = [];
        switch ($filtro) {
            case 'vencidos':
                $where[] = "p.estado = 'activo' AND p.fecha_vencimiento < ?";
                $params[] = $hoy;
                break;
            case 'proximos':
                $where[] = "p.estado = 'activo' AND p.fecha_vencimiento BETWEEN ? AND DATE_ADD(?, INTERVAL ? DAY)";
                array_push($params, $hoy, $hoy, $diasAlerta);
                break;
            case 'perdidos':
                $where[] = "p.estado = 'perdido'";
                break;
            default:
                $where[] = "p.estado = 'activo'";
        }
        if ($texto !== '') {
            $like = "%$texto%";
            $where[] = "(u.dni LIKE ? OR CONCAT(u.nombres,' ',u.apellidos) LIKE ? OR m.codigo LIKE ? OR m.titulo LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }

        $sql = 'FROM prestamos p JOIN materiales m ON m.id = p.material_id JOIN usuarios u ON u.id = p.lector_id
                JOIN usuarios r ON r.id = p.registrado_por WHERE ' . implode(' AND ', $where);

        $stTotal = $this->pdo->prepare("SELECT COUNT(*) $sql");
        $stTotal->execute($params);
        $total = (int)$stTotal->fetchColumn();

        $st = $this->pdo->prepare(
            "SELECT p.*, m.codigo, m.titulo, u.nombres, u.apellidos, u.dni, u.grado, u.seccion, u.tipo_lector,
                    r.nombres AS r_nombres, r.apellidos AS r_apellidos
             $sql ORDER BY p.fecha_vencimiento, u.apellidos LIMIT $limite OFFSET $offset"
        );
        $st->execute($params);

        return ['total' => $total, 'items' => $st->fetchAll()];
    }

    public function listarActivosYPerdidosPorMaterial(int $materialId): array
    {
        $st = $this->pdo->prepare(
            "SELECT p.*, u.nombres, u.apellidos, u.grado, u.seccion
             FROM prestamos p JOIN usuarios u ON u.id = p.lector_id
             WHERE p.material_id = ? AND p.estado IN ('activo','perdido')
             ORDER BY p.fecha_vencimiento"
        );
        $st->execute([$materialId]);
        return $st->fetchAll();
    }
}
