<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Clock;

use Biblioteca\Application\Shared\Port\ClockInterface;

final class SystemClock implements ClockInterface
{
    private readonly \DateTimeZone $tz;

    public function __construct(string $zonaHoraria = 'America/Lima')
    {
        $this->tz = new \DateTimeZone($zonaHoraria);
    }

    public function ahora(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', $this->tz);
    }

    public function hoy(): string
    {
        return $this->ahora()->format('Y-m-d');
    }

    public function ahoraSql(): string
    {
        return $this->ahora()->format('Y-m-d H:i:s');
    }
}
