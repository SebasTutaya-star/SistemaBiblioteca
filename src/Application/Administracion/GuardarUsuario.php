<?php
declare(strict_types=1);

namespace Biblioteca\Application\Administracion;

use Biblioteca\Application\Shared\Port\PasswordHasherInterface;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;
use Biblioteca\Domain\Shared\ValueObject\CorreoInstitucional;
use Biblioteca\Domain\Shared\ValueObject\Dni;

/**
 * CU-07: Crear o editar cuenta de usuario (RF-07, RF-09).
 */
final class GuardarUsuario
{
    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly PasswordHasherInterface $hasher,
    ) {
    }

    /**
     * @param array<string, mixed> $entrada
     * @return array{id: int, es_nuevo: bool, datos: array<string, string|null>}
     */
    public function ejecutar(int $id, array $entrada, int $actorId): array
    {
        $existente = $id > 0 ? $this->usuarios->buscarPorId($id) : null;
        if ($id > 0 && $existente === null) {
            throw new NotFoundException('Usuario no encontrado.');
        }

        $d = [
            'dni'         => trim((string)($entrada['dni'] ?? '')),
            'nombres'     => trim((string)($entrada['nombres'] ?? '')),
            'apellidos'   => trim((string)($entrada['apellidos'] ?? '')),
            'correo'      => mb_strtolower(trim((string)($entrada['correo'] ?? '')), 'UTF-8'),
            'rol'         => trim((string)($entrada['rol'] ?? 'lector')),
            'tipo_lector' => trim((string)($entrada['tipo_lector'] ?? '')),
            'grado'       => trim((string)($entrada['grado'] ?? '')),
            'seccion'     => trim((string)($entrada['seccion'] ?? '')),
        ];

        $errores = [];
        if (!Dni::esValido($d['dni'])) {
            $errores['dni'] = 'El DNI debe tener entre 8 y 12 dígitos.';
        } elseif ($this->usuarios->existeDni($d['dni'], $id)) {
            $errores['dni'] = 'Ya existe un usuario con ese DNI.';
        }
        if ($d['nombres'] === '' || mb_strlen($d['nombres']) > 100) {
            $errores['nombres'] = 'Obligatorio.';
        }
        if ($d['apellidos'] === '' || mb_strlen($d['apellidos']) > 100) {
            $errores['apellidos'] = 'Obligatorio.';
        }
        if (!CorreoInstitucional::esValido($d['correo'])) {
            $errores['correo'] = 'Correo no válido.';
        } elseif ($this->usuarios->existeCorreo($d['correo'], $id)) {
            $errores['correo'] = 'Ese correo ya está registrado.';
        }
        if (!PoliticaPermisos::rolValido($d['rol'])) {
            $errores['rol'] = 'Rol no válido.';
        }
        if ($existente !== null && $id === $actorId && $d['rol'] !== 'admin') {
            $errores['rol'] = 'No puede quitarse a sí mismo el rol de Administrador.';
        }

        if ($d['rol'] === 'lector') {
            if (!in_array($d['tipo_lector'], ['estudiante', 'docente'], true)) {
                $errores['tipo_lector'] = 'Indique si es estudiante o docente.';
            }
            if ($d['tipo_lector'] === 'docente') {
                $d['grado'] = '';
                $d['seccion'] = '';
            }
        } else {
            $d['tipo_lector'] = null;
            $d['grado'] = '';
            $d['seccion'] = '';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revise los campos del usuario.');
        }

        $grado = $d['grado'] !== '' ? $d['grado'] : null;
        $seccion = $d['seccion'] !== '' ? $d['seccion'] : null;

        if ($existente !== null) {
            $this->usuarios->actualizar(
                $id,
                $d['dni'],
                $d['nombres'],
                $d['apellidos'],
                $d['correo'],
                $d['rol'],
                $d['tipo_lector'],
                $grado,
                $seccion,
            );
            return ['id' => $id, 'es_nuevo' => false, 'datos' => $d];
        }

        $periodo = $this->configuracion->obtener('periodo_actual', date('Y'));
        $nuevoId = $this->usuarios->crear(
            $d['dni'],
            $d['nombres'],
            $d['apellidos'],
            $d['correo'],
            $d['rol'],
            $d['tipo_lector'],
            $grado,
            $seccion,
            $periodo,
            $this->hasher->hash($d['dni']),
            true,
        );

        return ['id' => $nuevoId, 'es_nuevo' => true, 'datos' => $d];
    }
}
