<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Circulacion\ValueObject;

final class SituacionLector
{
    public function __construct(
        public readonly int $activos,
        public readonly int $vencidos,
        public readonly int $perdidos,
    ) {
    }

    /** @return array{activos: int, vencidos: int, perdidos: int} */
    public function aArray(): array
    {
        return [
            'activos'  => $this->activos,
            'vencidos' => $this->vencidos,
            'perdidos' => $this->perdidos,
        ];
    }
}
