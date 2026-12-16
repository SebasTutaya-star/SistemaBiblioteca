<?php
declare(strict_types=1);

namespace Biblioteca\Application\Administracion;

use Biblioteca\Application\Shared\Port\PasswordHasherInterface;
use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;

/**
 * CU-10b: Aplicar lote confirmado del padrón anual (RF-08, RF-46).
 */
final class AplicarPadron
{
    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly PasswordHasherInterface $hasher,
        private readonly TransactionManagerInterface $tx,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $filas
     * @return array{nuevos: int, actualizados: int, desactivados: int, periodo: string}
     */
    public function ejecutar(array $filas, string $periodo, bool $desactivarAusentes): array
    {
        return $this->tx->ejecutar(function () use ($filas, $periodo, $desactivarAusentes): array {
            $nuevos = 0;
            $actualizados = 0;
            foreach ($filas as $f) {
                $existente = $this->usuarios->buscarPorDni((string)$f['dni']);
                $grado = ((string)($f['grado'] ?? '')) !== '' ? (string)$f['grado'] : null;
                $seccion = ((string)($f['seccion'] ?? '')) !== '' ? (string)$f['seccion'] : null;

                if ($existente !== null) {
                    $this->usuarios->actualizarDesdePadron(
                        (int)$existente->id(),
                        (string)$f['nombres'],
                        (string)$f['apellidos'],
                        (string)$f['correo'],
                        (string)$f['tipo'],
                        $grado,
                        $seccion,
                        $periodo,
                    );
                    $actualizados++;
                } else {
                    $this->usuarios->crear(
                        (string)$f['dni'],
                        (string)$f['nombres'],
                        (string)$f['apellidos'],
                        (string)$f['correo'],
                        'lector',
                        (string)$f['tipo'],
                        $grado,
                        $seccion,
                        $periodo,
                        $this->hasher->hash((string)$f['dni']),
                        true,
                    );
                    $nuevos++;
                }
            }

            $desactivados = 0;
            if ($desactivarAusentes && $filas !== []) {
                $desactivados = $this->usuarios->desactivarLectoresAusentes(array_column($filas, 'dni'));
            }
            $this->configuracion->guardar('periodo_actual', $periodo);

            return [
                'nuevos'       => $nuevos,
                'actualizados' => $actualizados,
                'desactivados' => $desactivados,
                'periodo'      => $periodo,
            ];
        });
    }
}
