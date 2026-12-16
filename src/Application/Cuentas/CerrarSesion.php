<?php
declare(strict_types=1);

namespace Biblioteca\Application\Cuentas;

/**
 * CU-02: Cerrar sesión de manera segura (RF-06).
 * El caso de uso delega la limpieza de sesión al adaptador de entrega mediante un callback.
 */
final class CerrarSesion
{
    public function ejecutar(callable $invalidarSesion): void
    {
        $invalidarSesion();
    }
}
