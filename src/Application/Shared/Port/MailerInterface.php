<?php
declare(strict_types=1);

namespace Biblioteca\Application\Shared\Port;

interface MailerInterface
{
    public function enviar(string $para, string $asunto, string $cuerpo): bool;
}
