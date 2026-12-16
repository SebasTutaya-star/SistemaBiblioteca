<?php
declare(strict_types=1);

namespace Biblioteca\Application\Catalogo;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Catalogo\Enum\TipoMovimiento;
use Biblioteca\Domain\Catalogo\Policy\PoliticaStockMaterial;
use Biblioteca\Domain\Catalogo\Policy\ValidadorCodigoMaterial;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\MovimientoInventarioRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\TipoMaterialRepositoryInterface;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\ValueObject\TextoNormalizador;

/**
 * CU-14: Registrar o editar material bibliográfico (RF-26, RF-47, RF-48, RF-49).
 */
final class GuardarMaterial
{
    public function __construct(
        private readonly MaterialRepositoryInterface $materiales,
        private readonly TipoMaterialRepositoryInterface $tipos,
        private readonly MovimientoInventarioRepositoryInterface $movimientos,
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly TransactionManagerInterface $tx,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @param array<string, mixed> $entrada
     * @return array{id: int, es_nuevo: bool}
     */
    public function ejecutar(int $id, array $entrada, int $usuarioId): array
    {
        $existente = $id > 0 ? $this->materiales->buscarPorId($id) : null;
        if ($id > 0 && $existente === null) {
            throw new NotFoundException('Material no encontrado.');
        }

        $codigo = TextoNormalizador::normalizarCodigo((string)($entrada['codigo'] ?? ''));
        $titulo = trim((string)($entrada['titulo'] ?? ''));
        $autor = trim((string)($entrada['autor'] ?? ''));
        $editorial = trim((string)($entrada['editorial'] ?? ''));
        $anioRaw = trim((string)($entrada['anio'] ?? ''));
        $area = trim((string)($entrada['area'] ?? ''));
        $nivel = trim((string)($entrada['nivel'] ?? ''));
        $tema = trim((string)($entrada['tema'] ?? ''));
        $descripcion = trim((string)($entrada['descripcion'] ?? ''));
        $tipoRaw = trim((string)($entrada['tipo_material_id'] ?? ''));
        $cantRaw = trim((string)($entrada['cantidad_total'] ?? ''));
        $ubicacion = trim((string)($entrada['ubicacion'] ?? ''));
        $activo = $existente !== null ? (((string)($entrada['activo'] ?? '1')) !== '0') : true;

        $errores = [];
        $duplicado = null;
        $patron = (string)$this->configuracion->obtener('patron_codigo', '');

        $errCodigo = ValidadorCodigoMaterial::validar($codigo, $patron);
        if ($errCodigo !== null) {
            $errores['codigo'] = $errCodigo;
        } else {
            $dup = $this->materiales->buscarPorCodigo($codigo, $id);
            if ($dup !== null) {
                $errores['codigo'] = 'Este código ya pertenece a otro material.';
                $duplicado = $dup;
            }
        }

        if ($titulo === '') {
            $errores['titulo'] = 'El título es obligatorio.';
        } elseif (mb_strlen($titulo) > 255) {
            $errores['titulo'] = 'El título es demasiado largo.';
        }

        $anioMaximo = (int)$this->clock->ahora()->format('Y') + 1;
        if ($anioRaw !== '' && (!ctype_digit($anioRaw) || (int)$anioRaw < 1500 || (int)$anioRaw > $anioMaximo)) {
            $errores['anio'] = 'Ingrese un año válido de 4 dígitos.';
        }

        if (!ctype_digit($cantRaw) || (int)$cantRaw < 1) {
            $errores['cantidad_total'] = 'La cantidad debe ser un número entero mayor o igual a 1.';
        } elseif ($existente !== null) {
            $errCant = PoliticaStockMaterial::validarCambioCantidadTotal($existente, (int)$cantRaw);
            if ($errCant !== null) {
                $errores['cantidad_total'] = $errCant;
            }
        }

        $tipoId = $tipoRaw !== '' ? (int)$tipoRaw : null;
        if ($tipoId !== null && $this->tipos->buscarPorId($tipoId) === null) {
            $errores['tipo_material_id'] = 'Tipo no válido.';
        }

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revise los campos marcados.', ['duplicado' => $duplicado]);
        }

        $datos = [
            'codigo'           => $codigo,
            'titulo'           => $titulo,
            'autor'            => $autor !== '' ? $autor : null,
            'editorial'        => $editorial !== '' ? $editorial : null,
            'anio'             => $anioRaw !== '' ? (int)$anioRaw : null,
            'area'             => $area !== '' ? $area : null,
            'nivel'            => $nivel !== '' ? $nivel : null,
            'tema'             => $tema !== '' ? $tema : null,
            'descripcion'      => $descripcion !== '' ? $descripcion : null,
            'tipo_material_id' => $tipoId,
            'cantidad_total'   => (int)$cantRaw,
            'ubicacion'        => $ubicacion !== '' ? $ubicacion : null,
            'activo'           => $activo ? 1 : 0,
        ];

        $materialId = $this->tx->ejecutar(function () use ($existente, $id, $datos, $usuarioId, $activo): int {
            if ($existente !== null) {
                $bloqueado = $this->materiales->bloquearParaActualizacion($id) ?? $existente;
                $errCant = PoliticaStockMaterial::validarCambioCantidadTotal($bloqueado, (int)$datos['cantidad_total']);
                if ($errCant !== null) {
                    throw new ValidationException(['cantidad_total' => $errCant], 'Revise los campos marcados.');
                }
                $this->materiales->actualizar($id, $datos);
                $dif = $datos['cantidad_total'] - $bloqueado->cantidadTotal;
                if ($dif !== 0) {
                    $this->movimientos->registrar(
                        $id,
                        TipoMovimiento::AjusteCantidad,
                        $dif,
                        'Cantidad total: ' . $bloqueado->cantidadTotal . ' → ' . $datos['cantidad_total'],
                        $usuarioId,
                    );
                }
                if ($bloqueado->activo !== $activo) {
                    $this->movimientos->registrar(
                        $id,
                        $activo ? TipoMovimiento::Activar : TipoMovimiento::Inactivar,
                        0,
                        'Desde el formulario de edición',
                        $usuarioId,
                    );
                }
                if ($dif === 0 && $bloqueado->activo === $activo) {
                    $this->movimientos->registrar(
                        $id,
                        TipoMovimiento::Edicion,
                        0,
                        'Datos bibliográficos actualizados',
                        $usuarioId,
                    );
                }
                return $id;
            }

            $nuevoId = $this->materiales->crear($datos, $usuarioId);
            $this->movimientos->registrar($nuevoId, TipoMovimiento::Alta, $datos['cantidad_total'], 'Registro manual', $usuarioId);
            return $nuevoId;
        });

        return ['id' => $materialId, 'es_nuevo' => $existente === null];
    }
}
