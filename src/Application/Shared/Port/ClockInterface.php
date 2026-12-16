<?php
declare(strict_types=1);

namespace Biblioteca\Application\Shared\Port;

interface ClockInterface
{
    public function ahora(): \DateTimeImmutable;

    public function hoy(): string;

    public function ahoraSql(): string;
}
