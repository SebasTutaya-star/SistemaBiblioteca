<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Shared\ValueObject;

final class FechaCalendario
{
    public static function esValida(string $fecha): bool
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        return $d !== false && $d->format('Y-m-d') === $fecha;
    }

    public static function diasEntre(string $desde, string $hasta): int
    {
        $tDesde = strtotime($desde);
        $tHasta = strtotime($hasta);
        if ($tDesde === false || $tHasta === false) {
            return 0;
        }
        return (int)(($tHasta - $tDesde) / 86400);
    }

    public static function sumarDias(string $fechaBase, int $dias): string
    {
        $dt = new \DateTimeImmutable($fechaBase);
        return $dt->modify(($dias >= 0 ? '+' : '') . $dias . ' days')->format('Y-m-d');
    }
}
