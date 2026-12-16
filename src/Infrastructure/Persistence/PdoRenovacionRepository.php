<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Persistence;

use Biblioteca\Domain\Circulacion\Entity\Renovacion;
use Biblioteca\Domain\Circulacion\Repository\RenovacionRepositoryInterface;

final class PdoRenovacionRepository implements RenovacionRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    public function registrar(int $prestamoId, string $fechaAnterior, string $fechaNueva, string $justificacion, int $autorizadoPor): void
    {
        $st = $this->pdo->prepare(
            'INSERT INTO renovaciones (prestamo_id, fecha_anterior, fecha_nueva, justificacion, autorizado_por) VALUES (?,?,?,?,?)'
        );
        $st->execute([$prestamoId, $fechaAnterior, $fechaNueva, $justificacion, $autorizadoPor]);
    }

    public function listarPorPrestamo(int $prestamoId): array
    {
        $st = $this->pdo->prepare(
            'SELECT r.*, u.nombres, u.apellidos FROM renovaciones r JOIN usuarios u ON u.id = r.autorizado_por WHERE prestamo_id = ? ORDER BY fecha'
        );
        $st->execute([$prestamoId]);
        $out = [];
        foreach ($st->fetchAll() as $r) {
            $out[] = new Renovacion(
                id: (int)$r['id'],
                prestamoId: (int)$r['prestamo_id'],
                fechaAnterior: (string)$r['fecha_anterior'],
                fechaNueva: (string)$r['fecha_nueva'],
                justificacion: (string)$r['justificacion'],
                autorizadoPor: (int)$r['autorizado_por'],
                fecha: (string)$r['fecha'],
                autorizadoPorNombre: trim(((string)$r['nombres']) . ' ' . ((string)$r['apellidos'])),
            );
        }
        return $out;
    }
}
