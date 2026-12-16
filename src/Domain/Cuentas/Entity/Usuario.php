<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Cuentas\Entity;

use Biblioteca\Domain\Cuentas\Enum\Rol;
use Biblioteca\Domain\Cuentas\Enum\TipoLector;

final class Usuario
{
    public function __construct(
        private readonly ?int $id,
        private string $dni,
        private string $nombres,
        private string $apellidos,
        private string $correo,
        private string $claveHash,
        private Rol $rol,
        private ?TipoLector $tipoLector = null,
        private ?string $grado = null,
        private ?string $seccion = null,
        private ?string $periodo = null,
        private bool $activo = true,
        private bool $debeCambiarClave = true,
        private int $intentosFallidos = 0,
        private ?string $bloqueadoHasta = null,
        private ?string $ultimoAcceso = null,
    ) {
    }

    /** @param array<string, mixed> $r */
    public static function desdeFila(array $r): self
    {
        return new self(
            id: isset($r['id']) ? (int)$r['id'] : null,
            dni: (string)$r['dni'],
            nombres: (string)$r['nombres'],
            apellidos: (string)$r['apellidos'],
            correo: (string)$r['correo'],
            claveHash: (string)($r['clave_hash'] ?? ''),
            rol: Rol::from((string)$r['rol']),
            tipoLector: !empty($r['tipo_lector']) ? TipoLector::from((string)$r['tipo_lector']) : null,
            grado: ($r['grado'] ?? null) !== null && $r['grado'] !== '' ? (string)$r['grado'] : null,
            seccion: ($r['seccion'] ?? null) !== null && $r['seccion'] !== '' ? (string)$r['seccion'] : null,
            periodo: ($r['periodo'] ?? null) !== null && $r['periodo'] !== '' ? (string)$r['periodo'] : null,
            activo: (bool)$r['activo'],
            debeCambiarClave: (bool)$r['debe_cambiar_clave'],
            intentosFallidos: (int)($r['intentos_fallidos'] ?? 0),
            bloqueadoHasta: ($r['bloqueado_hasta'] ?? null) !== null ? (string)$r['bloqueado_hasta'] : null,
            ultimoAcceso: ($r['ultimo_acceso'] ?? null) !== null ? (string)$r['ultimo_acceso'] : null,
        );
    }

    public function id(): ?int { return $this->id; }
    public function dni(): string { return $this->dni; }
    public function nombres(): string { return $this->nombres; }
    public function apellidos(): string { return $this->apellidos; }
    public function nombreCompleto(): string { return trim($this->nombres . ' ' . $this->apellidos); }
    public function correo(): string { return $this->correo; }
    public function claveHash(): string { return $this->claveHash; }
    public function rol(): Rol { return $this->rol; }
    public function tipoLector(): ?TipoLector { return $this->tipoLector; }
    public function grado(): ?string { return $this->grado; }
    public function seccion(): ?string { return $this->seccion; }
    public function periodo(): ?string { return $this->periodo; }
    public function estaActivo(): bool { return $this->activo; }
    public function debeCambiarClave(): bool { return $this->debeCambiarClave; }
    public function intentosFallidos(): int { return $this->intentosFallidos; }
    public function bloqueadoHasta(): ?string { return $this->bloqueadoHasta; }
    public function ultimoAcceso(): ?string { return $this->ultimoAcceso; }

    public function esLector(): bool { return $this->rol === Rol::Lector; }
    public function esPersonal(): bool { return $this->rol->esPersonal(); }
    public function esDocente(): bool { return $this->esLector() && $this->tipoLector === TipoLector::Docente; }

    public function etiquetaPerfil(): string
    {
        if ($this->esLector() && $this->tipoLector !== null) {
            return $this->tipoLector->etiqueta();
        }
        return $this->rol->etiqueta();
    }

    /** @return array<string, mixed> */
    public function aArrayPublico(): array
    {
        return [
            'id'                 => $this->id,
            'dni'                => $this->dni,
            'nombres'            => $this->nombres,
            'apellidos'          => $this->apellidos,
            'nombre_completo'    => $this->nombreCompleto(),
            'correo'             => $this->correo,
            'rol'                => $this->rol->value,
            'tipo_lector'        => $this->tipoLector?->value,
            'grado'              => $this->grado,
            'seccion'            => $this->seccion,
            'periodo'            => $this->periodo,
            'activo'             => $this->activo,
            'debe_cambiar_clave' => $this->debeCambiarClave,
            'ultimo_acceso'      => $this->ultimoAcceso,
        ];
    }
}
