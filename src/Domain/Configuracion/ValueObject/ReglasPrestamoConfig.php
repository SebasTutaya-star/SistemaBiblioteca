<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Configuracion\ValueObject;

final class ReglasPrestamoConfig
{
    public function __construct(
        public readonly int $maxPrestamosEstudiante = 2,
        public readonly int $maxPrestamosDocente = 0,
        public readonly bool $bloquearConVencidos = true,
        public readonly bool $bloquearConPerdidos = true,
        public readonly int $diasAlertaProximo = 2,
        public readonly string $finPeriodoAcademico = '',
        public readonly string $patronCodigo = '',
        public readonly string $periodoActual = '2026',
    ) {
    }

    /** @param array<string, string> $valores */
    public static function desdeMapa(array $valores): self
    {
        return new self(
            maxPrestamosEstudiante: (int)($valores['max_prestamos_estudiante'] ?? 2),
            maxPrestamosDocente: (int)($valores['max_prestamos_docente'] ?? 0),
            bloquearConVencidos: ($valores['bloquear_con_vencidos'] ?? '1') === '1',
            bloquearConPerdidos: ($valores['bloquear_con_perdidos'] ?? '1') === '1',
            diasAlertaProximo: (int)($valores['dias_alerta_proximo'] ?? 2),
            finPeriodoAcademico: (string)($valores['fin_periodo_academico'] ?? ''),
            patronCodigo: trim((string)($valores['patron_codigo'] ?? '')),
            periodoActual: (string)($valores['periodo_actual'] ?? date('Y')),
        );
    }

    /** @return array<string, string> */
    public function aMapa(): array
    {
        return [
            'max_prestamos_estudiante' => (string)$this->maxPrestamosEstudiante,
            'max_prestamos_docente'    => (string)$this->maxPrestamosDocente,
            'bloquear_con_vencidos'    => $this->bloquearConVencidos ? '1' : '0',
            'bloquear_con_perdidos'    => $this->bloquearConPerdidos ? '1' : '0',
            'dias_alerta_proximo'      => (string)$this->diasAlertaProximo,
            'fin_periodo_academico'    => $this->finPeriodoAcademico,
            'patron_codigo'            => $this->patronCodigo,
            'periodo_actual'           => $this->periodoActual,
        ];
    }
}
