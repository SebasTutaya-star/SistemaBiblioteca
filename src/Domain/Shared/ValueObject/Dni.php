<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Shared\ValueObject;

use Biblioteca\Domain\Shared\Exception\ValidationException;

final class Dni
{
    private function __construct(private readonly string $valor)
    {
    }

    public static function crear(string $valor): self
    {
        $limpio = trim($valor);
        if (!self::esValido($limpio)) {
            throw new ValidationException(['dni' => 'El DNI debe tener entre 8 y 12 dígitos.']);
        }
        return new self($limpio);
    }

    public static function normalizarDesdeHoja(string $valor): string
    {
        $limpio = trim($valor);
        if (ctype_digit($limpio) && strlen($limpio) === 7) {
            return '0' . $limpio;
        }
        return $limpio;
    }

    public static function esValido(string $valor): bool
    {
        return preg_match('/^[0-9]{8,12}$/D', $valor) === 1;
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
