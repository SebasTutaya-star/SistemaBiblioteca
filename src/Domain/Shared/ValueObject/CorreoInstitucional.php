<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Shared\ValueObject;

use Biblioteca\Domain\Shared\Exception\ValidationException;

final class CorreoInstitucional
{
    private function __construct(private readonly string $valor)
    {
    }

    public static function crear(string $correo): self
    {
        $limpio = mb_strtolower(trim($correo), 'UTF-8');
        if (!self::esValido($limpio)) {
            throw new ValidationException(['correo' => 'Correo no válido.']);
        }
        return new self($limpio);
    }

    public static function esValido(string $correo): bool
    {
        return filter_var($correo, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function valor(): string
    {
        return $this->valor;
    }

    public function __toString(): string
    {
        return $this->valor;
    }
}
