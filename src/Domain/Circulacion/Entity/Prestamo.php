<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Circulacion\Entity;

use Biblioteca\Domain\Circulacion\Enum\EstadoPrestamo;

final class Prestamo
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $materialId,
        public readonly int $lectorId,
        public readonly string $fechaPrestamo,
        public readonly string $fechaVencimiento,
        public readonly int $registradoPor,
        public readonly EstadoPrestamo $estado,
        public readonly ?string $fechaDevolucion = null,
        public readonly ?int $recibidoPor = null,
        public readonly ?string $condicionDevolucion = null,
        public readonly ?string $fechaReposicion = null,
        public readonly ?int $reposicionPor = null,
        public readonly bool $avisoUnicoEjemplar = false,
        public readonly int $renovaciones = 0,
        public readonly ?string $observacion = null,
    ) {
    }

    /** @param array<string, mixed> $r */
    public static function desdeFila(array $r): self
    {
        return new self(
            id: isset($r['id']) ? (int)$r['id'] : null,
            materialId: (int)$r['material_id'],
            lectorId: (int)$r['lector_id'],
            fechaPrestamo: (string)$r['fecha_prestamo'],
            fechaVencimiento: (string)$r['fecha_vencimiento'],
            registradoPor: (int)$r['registrado_por'],
            estado: EstadoPrestamo::from((string)$r['estado']),
            fechaDevolucion: ($r['fecha_devolucion'] ?? null) !== null ? (string)$r['fecha_devolucion'] : null,
            recibidoPor: isset($r['recibido_por']) ? (int)$r['recibido_por'] : null,
            condicionDevolucion: ($r['condicion_devolucion'] ?? null) !== null ? (string)$r['condicion_devolucion'] : null,
            fechaReposicion: ($r['fecha_reposicion'] ?? null) !== null ? (string)$r['fecha_reposicion'] : null,
            reposicionPor: isset($r['reposicion_por']) ? (int)$r['reposicion_por'] : null,
            avisoUnicoEjemplar: (bool)($r['aviso_unico_ejemplar'] ?? false),
            renovaciones: (int)($r['renovaciones'] ?? 0),
            observacion: ($r['observacion'] ?? null) !== null ? (string)$r['observacion'] : null,
        );
    }

    public function estaActivo(): bool
    {
        return $this->estado === EstadoPrestamo::Activo;
    }

    public function estaPerdido(): bool
    {
        return $this->estado === EstadoPrestamo::Perdido;
    }
}
