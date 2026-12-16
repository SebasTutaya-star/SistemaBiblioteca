<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Catalogo\Entity;

final class Material
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $codigo,
        public readonly string $titulo,
        public readonly ?string $autor,
        public readonly ?string $editorial,
        public readonly ?int $anio,
        public readonly ?string $area,
        public readonly ?string $nivel,
        public readonly ?string $tema,
        public readonly ?string $descripcion,
        public readonly ?int $tipoMaterialId,
        public readonly ?string $tipoNombre,
        public readonly int $cantidadTotal,
        public readonly int $cantidadDeteriorada,
        public readonly int $cantidadPerdida,
        public readonly int $prestados,
        public readonly ?string $ubicacion,
        public readonly bool $activo,
        public readonly ?int $creadoPor = null,
    ) {
    }

    /** @param array<string, mixed> $r */
    public static function desdeFila(array $r): self
    {
        return new self(
            id: isset($r['id']) ? (int)$r['id'] : null,
            codigo: (string)$r['codigo'],
            titulo: (string)$r['titulo'],
            autor: ($r['autor'] ?? null) !== null && $r['autor'] !== '' ? (string)$r['autor'] : null,
            editorial: ($r['editorial'] ?? null) !== null && $r['editorial'] !== '' ? (string)$r['editorial'] : null,
            anio: isset($r['anio']) && $r['anio'] !== '' ? (int)$r['anio'] : null,
            area: ($r['area'] ?? null) !== null && $r['area'] !== '' ? (string)$r['area'] : null,
            nivel: ($r['nivel'] ?? null) !== null && $r['nivel'] !== '' ? (string)$r['nivel'] : null,
            tema: ($r['tema'] ?? null) !== null && $r['tema'] !== '' ? (string)$r['tema'] : null,
            descripcion: ($r['descripcion'] ?? null) !== null && $r['descripcion'] !== '' ? (string)$r['descripcion'] : null,
            tipoMaterialId: isset($r['tipo_material_id']) && $r['tipo_material_id'] !== '' ? (int)$r['tipo_material_id'] : null,
            tipoNombre: ($r['tipo_nombre'] ?? null) !== null && $r['tipo_nombre'] !== '' ? (string)$r['tipo_nombre'] : null,
            cantidadTotal: (int)($r['cantidad_total'] ?? 1),
            cantidadDeteriorada: (int)($r['cantidad_deteriorada'] ?? 0),
            cantidadPerdida: (int)($r['cantidad_perdida'] ?? 0),
            prestados: (int)($r['prestados'] ?? 0),
            ubicacion: ($r['ubicacion'] ?? null) !== null && $r['ubicacion'] !== '' ? (string)$r['ubicacion'] : null,
            activo: (bool)($r['activo'] ?? true),
            creadoPor: isset($r['creado_por']) ? (int)$r['creado_por'] : null,
        );
    }

    /** Fórmula de dominio (RF-13, RF-49): disponibles = max(0, total - deteriorados - perdidos - prestados). */
    public function disponibles(): int
    {
        return max(0, $this->cantidadTotal - $this->cantidadDeteriorada - $this->cantidadPerdida - $this->prestados);
    }

    public function minimoTotalPermitido(): int
    {
        return $this->cantidadDeteriorada + $this->cantidadPerdida + $this->prestados;
    }

    /** @return array<string, mixed> */
    public function aArray(bool $incluirDatosAdministrativos = true): array
    {
        $base = [
            'id'               => $this->id,
            'codigo'           => $this->codigo,
            'titulo'           => $this->titulo,
            'autor'            => $this->autor,
            'editorial'        => $this->editorial,
            'anio'             => $this->anio,
            'area'             => $this->area,
            'nivel'            => $this->nivel,
            'tema'             => $this->tema,
            'descripcion'      => $this->descripcion,
            'tipo_material_id' => $this->tipoMaterialId,
            'tipo_nombre'      => $this->tipoNombre,
            'cantidad_total'   => $this->cantidadTotal,
            'prestados'        => $this->prestados,
            'disponibles'      => $this->disponibles(),
            'activo'           => $this->activo,
        ];
        if ($incluirDatosAdministrativos) {
            $base['ubicacion'] = $this->ubicacion;
            $base['cantidad_deteriorada'] = $this->cantidadDeteriorada;
            $base['cantidad_perdida'] = $this->cantidadPerdida;
            $base['creado_por'] = $this->creadoPor;
        }
        return $base;
    }
}
