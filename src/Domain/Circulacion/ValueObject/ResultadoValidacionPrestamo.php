<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Circulacion\ValueObject;

final class ResultadoValidacionPrestamo
{
    /**
     * @param list<string> $errores
     * @param list<string> $advertencias
     */
    public function __construct(
        public readonly array $errores = [],
        public readonly array $advertencias = [],
    ) {
    }

    public function tieneErrores(): bool
    {
        return $this->errores !== [];
    }

    public function tieneAdvertencias(): bool
    {
        return $this->advertencias !== [];
    }

    public function requiereConfirmacion(): bool
    {
        return !$this->tieneErrores() && $this->tieneAdvertencias();
    }
}
