<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Cuentas\Policy;

/**
 * Política de bloqueo temporal ante intentos fallidos (RF-43).
 */
final class PoliticaBloqueoAcceso
{
    public const MAX_INTENTOS = 5;
    public const MINUTOS_BLOQUEO = 10;

    public static function estaBloqueado(?string $bloqueadoHasta, \DateTimeImmutable $ahora): bool
    {
        if ($bloqueadoHasta === null || $bloqueadoHasta === '') {
            return false;
        }
        $ts = strtotime($bloqueadoHasta);
        return $ts !== false && $ts > $ahora->getTimestamp();
    }

    /** @return array{intentos: int, bloqueado_hasta: ?string} */
    public static function registrarFallo(int $intentosActuales, \DateTimeImmutable $ahora): array
    {
        $nuevos = $intentosActuales + 1;
        if ($nuevos >= self::MAX_INTENTOS) {
            $hasta = $ahora->modify('+' . self::MINUTOS_BLOQUEO . ' minutes')->format('Y-m-d H:i:s');
            return ['intentos' => 0, 'bloqueado_hasta' => $hasta];
        }
        return ['intentos' => $nuevos, 'bloqueado_hasta' => null];
    }
}
