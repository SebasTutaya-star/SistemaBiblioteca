<?php
declare(strict_types=1);

namespace Biblioteca\Application\Cuentas;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\MailerInterface;
use Biblioteca\Application\Shared\Port\TokenGeneratorInterface;
use Biblioteca\Domain\Cuentas\Repository\RecuperacionClaveRepositoryInterface;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;

/**
 * CU-05: Solicitar recuperación de acceso mediante correo institucional (RF-05).
 */
final class SolicitarRecuperacionClave
{
    public const SEGUNDOS_LIMITE_SOLICITUD = 60;
    public const HORAS_VIGENCIA_TOKEN = 1;

    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly RecuperacionClaveRepositoryInterface $tokens,
        private readonly TokenGeneratorInterface $generador,
        private readonly MailerInterface $mailer,
        private readonly ClockInterface $clock,
        private readonly string $urlBase,
    ) {
    }

    /**
     * Siempre completa sin revelar si el correo existe.
     * Devuelve si se generó y envió correo (para control de rate-limit en sesión).
     */
    public function ejecutar(string $correo, int $ultimaSolicitudTimestamp = 0): bool
    {
        $correoNorm = mb_strtolower(trim($correo), 'UTF-8');
        $usuario = $this->usuarios->buscarPorCorreo($correoNorm);
        $ahora = $this->clock->ahora();

        if ($usuario === null || !$usuario->estaActivo()) {
            return false;
        }
        if ($ahora->getTimestamp() - $ultimaSolicitudTimestamp <= self::SEGUNDOS_LIMITE_SOLICITUD) {
            return false;
        }

        $tokenPlano = $this->generador->generarHex(32);
        $tokenHash = $this->generador->sha256($tokenPlano);
        $expiraEn = $ahora->modify('+' . self::HORAS_VIGENCIA_TOKEN . ' hour')->format('Y-m-d H:i:s');

        $this->tokens->invalidarActivosDeUsuario((int)$usuario->id());
        $this->tokens->crear((int)$usuario->id(), $tokenHash, $expiraEn);

        $enlace = rtrim($this->urlBase, '/') . '/index.php?p=restablecer&token=' . $tokenPlano;
        $cuerpo = "Hola {$usuario->nombres()}:\n\n"
            . "Recibimos una solicitud para restablecer su contraseña de la Biblioteca I.E.P. San Juan.\n"
            . "Abra este enlace (válido por 1 hora):\n\n$enlace\n\n"
            . "Si usted no lo solicitó, ignore este mensaje; su contraseña no cambiará.";

        $this->mailer->enviar($usuario->correo(), 'Restablecer contraseña - Biblioteca San Juan', $cuerpo);
        return true;
    }
}
