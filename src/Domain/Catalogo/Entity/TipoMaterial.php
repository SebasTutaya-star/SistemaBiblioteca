<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Catalogo\Entity;

final class TipoMaterial
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $nombre,
        public readonly int $diasPrestamo,
        public readonly bool $hastaFinPeriodo,
        public readonly bool $activo = true,
        public readonly int $usados = 0,
    ) {
    }

    /** @param array<string, mixed> $r */
    public static function desdeFila(array $r): self
    {
        return new self(
            id: isset($r['id']) ? (int)$r['id'] : null,
            nombre: (string)$r['nombre'],
            diasPrestamo: (int)$r['dias_prestamo'],
            hastaFinPeriodo: (bool)$r['hasta_fin_periodo'],
            activo: (bool)($r['activo'] ?? true),
            usados: (int)($r['usados'] ?? 0),
        );
    }

    /** @return array<string, mixed> */
    public function aArray(): array
    {
        return [
            'id'                => $this->id,
            'nombre'            => $this->nombre,
            'dias_prestamo'     => $this->diasPrestamo,
            'hasta_fin_periodo' => $this->hastaFinPeriodo,
            'activo'            => $this->activo,
            'usados'            => $this->usados,
        ];
    }
}
