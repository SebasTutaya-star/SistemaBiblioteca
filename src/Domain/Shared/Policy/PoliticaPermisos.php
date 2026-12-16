<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Shared\Policy;

use Biblioteca\Domain\Cuentas\Entity\Usuario;

/**
 * Matriz centralizada de permisos RBAC (RF-02, RF-07, RNF-01).
 */
final class PoliticaPermisos
{
    /** @var array<string, string> */
    public const ROLES = [
        'admin'         => 'Administrador',
        'bibliotecaria' => 'Bibliotecaria',
        'auxiliar'      => 'Auxiliar',
        'lector'        => 'Lector',
    ];

    /** @var array<string, array{0: list<string>, 1: string, 2: string}> */
    public const PERMISOS = [
        'catalogo.consultar'  => [['bibliotecaria', 'auxiliar', 'lector'], 'Consultar y buscar en el catálogo', 'RF-12, RF-13'],
        'catalogo.gestionar'  => [['bibliotecaria', 'auxiliar'], 'Registrar, editar, codificar materiales y gestionar cantidades/estados; ver ubicación física', 'RF-47 a RF-50'],
        'catalogo.importar'   => [['bibliotecaria'], 'Importar el catálogo desde Excel', 'RF-52'],
        'prestamos.gestionar' => [['bibliotecaria', 'auxiliar'], 'Registrar préstamos, devoluciones y reposiciones', 'RF-27 a RF-38, RF-40'],
        'prestamos.anuales'   => [['bibliotecaria'], 'Entregar y consultar textos escolares por año', 'RF-58 a RF-66'],
        'prestamos.renovar'   => [['bibliotecaria', 'auxiliar'], 'Autorizar renovaciones con justificación', 'RF-35, RF-55'],
        'prestamos.reglas'    => [['bibliotecaria'], 'Configurar reglas y periodos de préstamo', 'RF-53'],
        'historial.general'   => [['bibliotecaria', 'auxiliar'], 'Consultar préstamos e historial de todos los lectores', 'RF-17, RF-41'],
        'historial.propio'    => [['lector'], 'Consultar sus propios préstamos e historial', 'RF-10, RF-11, RF-39'],
        'alertas.ver'         => [['bibliotecaria', 'auxiliar'], 'Consultar alertas de vencimientos y pendientes', 'RF-19, RF-39'],
        'reportes.generar'    => [['bibliotecaria'], 'Generar y exportar reportes (Excel/PDF)', 'RF-57'],
        'usuarios.gestionar'  => [['admin'], 'Gestionar cuentas, roles y padrón de lectores', 'RF-07 a RF-09, RF-44, RF-46'],
    ];

    public static function rolValido(string $rol): bool
    {
        return isset(self::ROLES[$rol]);
    }

    public static function etiquetaRol(string $rol): string
    {
        return self::ROLES[$rol] ?? $rol;
    }

    public static function puede(?Usuario $usuario, string $permiso): bool
    {
        if ($usuario === null || !isset(self::PERMISOS[$permiso])) {
            return false;
        }
        return in_array($usuario->rol()->value, self::PERMISOS[$permiso][0], true);
    }

    public static function puedeRol(string $rol, string $permiso): bool
    {
        if (!isset(self::PERMISOS[$permiso])) {
            return false;
        }
        return in_array($rol, self::PERMISOS[$permiso][0], true);
    }

    /** @return array<string, array{0: list<string>, 1: string, 2: string}> */
    public static function matriz(): array
    {
        return self::PERMISOS;
    }
}
