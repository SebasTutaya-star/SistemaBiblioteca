<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Http;

final class PhpSessionStore
{
    public function iniciar(bool $https): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('BIBSJ');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => $https,
        ]);
        session_start();
    }

    public function usuarioId(): ?int
    {
        return !empty($_SESSION['uid']) ? (int)$_SESSION['uid'] : null;
    }

    public function establecerUsuario(int $usuarioId): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['uid'] = $usuarioId;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    public function regenerarId(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function limpiarSinDestruir(): void
    {
        $_SESSION = [];
    }

    public function destruir(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 3600,
                $p['path'],
                $p['domain'],
                (bool)$p['secure'],
                (bool)$p['httponly'],
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public function csrfToken(): string
    {
        if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $mensaje];
    }

    /** @return list<array{tipo: string, msg: string}> */
    public function tomarFlash(): array
    {
        $f = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return is_array($f) ? $f : [];
    }

    public function obtener(string $clave, mixed $defecto = null): mixed
    {
        return $_SESSION[$clave] ?? $defecto;
    }

    public function guardar(string $clave, mixed $valor): void
    {
        $_SESSION[$clave] = $valor;
    }

    public function eliminar(string $clave): void
    {
        unset($_SESSION[$clave]);
    }
}
