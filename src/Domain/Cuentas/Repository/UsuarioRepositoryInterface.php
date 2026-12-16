<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Cuentas\Repository;

use Biblioteca\Domain\Cuentas\Entity\Usuario;

interface UsuarioRepositoryInterface
{
    public function buscarPorId(int $id): ?Usuario;

    public function buscarPorCorreo(string $correo): ?Usuario;

    public function buscarPorDni(string $dni): ?Usuario;

    public function existeDni(string $dni, int $excluirId = 0): bool;

    public function buscarPorCorreoExcluyendoDni(string $correo, string $dni): ?Usuario;

    public function existeCorreo(string $correo, int $excluirId = 0): bool;

    public function crear(
        string $dni,
        string $nombres,
        string $apellidos,
        string $correo,
        string $rol,
        ?string $tipoLector,
        ?string $grado,
        ?string $seccion,
        ?string $periodo,
        string $claveHash,
        bool $debeCambiarClave = true,
    ): int;

    public function actualizar(
        int $id,
        string $dni,
        string $nombres,
        string $apellidos,
        string $correo,
        string $rol,
        ?string $tipoLector,
        ?string $grado,
        ?string $seccion,
    ): void;

    public function actualizarDesdePadron(
        int $id,
        string $nombres,
        string $apellidos,
        string $correo,
        string $tipoLector,
        ?string $grado,
        ?string $seccion,
        string $periodo,
    ): void;

    public function actualizarPerfilPropio(int $id, string $rol, string $dni, string $nombres, string $apellidos): void;

    public function actualizarClave(int $id, string $claveHash, bool $debeCambiarClave, bool $limpiarBloqueo = false): void;

    public function registrarIntentoFallido(int $id, int $intentos, ?string $bloqueadoHasta): void;

    public function registrarAccesoExitoso(int $id, \DateTimeImmutable $ahora, ?string $nuevoHash = null): void;

    public function cambiarEstadoActivo(int $id, bool $activo): void;

    /** @param list<string> $dnisPresentes */
    public function contarLectoresActivosAusentes(array $dnisPresentes): int;

    /** @param list<string> $dnisPresentes */
    public function desactivarLectoresAusentes(array $dnisPresentes): int;

    /** @return array{total: int, items: list<Usuario>} */
    public function listarPaginado(string $texto, string $rol, string $estado, int $offset, int $limite): array;

    /** @return list<Usuario> */
    public function buscarLectoresActivos(string $texto, int $limite = 10): array;

    /** @return list<Usuario> */
    public function buscarEstudiantesActivos(string $texto, int $limite = 10): array;

    /** @return array<string, int> */
    public function contarActivosPorRol(): array;
}
