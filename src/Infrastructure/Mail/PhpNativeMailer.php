<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Mail;

use Biblioteca\Application\Shared\Port\MailerInterface;

final class PhpNativeMailer implements MailerInterface
{
    public function __construct(
        private readonly string $remitente,
        private readonly string $nombreRemitente = 'Biblioteca I.E.P. San Juan',
    ) {
    }

    public function enviar(string $para, string $asunto, string $cuerpo): bool
    {
        $de = $this->remitente;
        $cab = "From: {$this->nombreRemitente} <$de>\r\n"
            . "Reply-To: $de\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n";
        $asuntoCodificado = '=?UTF-8?B?' . base64_encode($asunto) . '?=';
        $ok = @mail($para, $asuntoCodificado, $cuerpo, $cab, '-f' . $de);
        if (!$ok) {
            error_log('No se pudo enviar el correo a ' . $para);
        }
        return $ok;
    }
}
