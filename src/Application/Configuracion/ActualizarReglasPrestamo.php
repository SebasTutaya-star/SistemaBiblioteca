<?php
declare(strict_types=1);

namespace Biblioteca\Application\Configuracion;

use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Anuales\Repository\AnualesRepositoryInterface;
use Biblioteca\Domain\Catalogo\Policy\ValidadorCodigoMaterial;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\ValueObject\FechaCalendario;

/**
 * CU-28a: Actualizar reglas generales de préstamo, codificación y propagar fecha límite anual (RF-53, RF-61).
 */
final class ActualizarReglasPrestamo
{
    /** @var array<string, array{0: string, 1: string}> */
    public const DEFINICION_CLAVES = [
        'max_prestamos_estudiante' => ['Máximo de libros simultáneos por estudiante', 'number'],
        'max_prestamos_docente'    => ['Máximo de libros simultáneos por docente (0 = sin límite)', 'number'],
        'bloquear_con_vencidos'    => ['No prestar a lectores con préstamos vencidos', 'bool'],
        'bloquear_con_perdidos'    => ['No prestar a lectores con libros perdidos sin reponer', 'bool'],
        'dias_alerta_proximo'      => ['Días de anticipación para alertas de vencimiento', 'number'],
        'fin_periodo_academico'    => ['Fecha límite general de devolución anual', 'date'],
        'patron_codigo'            => ['Esquema obligatorio de códigos (expresión regular, opcional)', 'text'],
    ];

    public function __construct(
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly ?AnualesRepositoryInterface $anuales = null,
        private readonly ?TransactionManagerInterface $tx = null,
    ) {
    }

    /** @param array<string, mixed> $entrada */
    public function ejecutar(array $entrada): int
    {
        $valores = [];
        foreach (self::DEFINICION_CLAVES as $clave => [$etiqueta, $tipo]) {
            $raw = $entrada[$clave] ?? '';
            $valor = $tipo === 'bool'
                ? (($raw === '1' || $raw === 1 || $raw === true) ? '1' : '0')
                : trim((string)$raw);

            if ($tipo === 'number' && (!ctype_digit($valor) || (int)$valor > 365)) {
                throw new ValidationException([$clave => "Valor no válido en «$etiqueta»."], "Valor no válido en «$etiqueta».");
            }
            if ($tipo === 'date' && !FechaCalendario::esValida($valor)) {
                throw new ValidationException([$clave => "Fecha no válida en «$etiqueta»."], "Fecha no válida en «$etiqueta».");
            }
            if ($clave === 'patron_codigo' && !ValidadorCodigoMaterial::esPatronRegexValido($valor)) {
                throw new ValidationException([$clave => 'La expresión del esquema de códigos no es válida.'], 'La expresión del esquema de códigos no es válida.');
            }
            $valores[$clave] = $valor;
        }

        $cierre = $valores['fin_periodo_academico'];
        $anio = (int)substr($cierre, 0, 4);

        $guardar = function () use ($valores, $cierre, $anio): void {
            $this->configuracion->guardarVarios($valores);
            if ($this->anuales !== null) {
                $this->anuales->propagarFechaLimiteGeneral($cierre, $anio);
            }
        };

        if ($this->tx !== null) {
            $this->tx->ejecutar($guardar);
        } else {
            $guardar();
        }

        return $anio;
    }
}
