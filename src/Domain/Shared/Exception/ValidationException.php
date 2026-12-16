<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Shared\Exception;

final class ValidationException extends DomainException
{
    /** @param array<string|int, string> $errores */
    public function __construct(
        private readonly array $errores,
        string $message = 'Datos inválidos.',
        private readonly ?array $contexto = null,
    ) {
        parent::__construct($message);
    }

    /** @return array<string|int, string> */
    public function errores(): array
    {
        return $this->errores;
    }

    public function contexto(): ?array
    {
        return $this->contexto;
    }
}
