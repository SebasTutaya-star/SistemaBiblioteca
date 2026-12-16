<?php
declare(strict_types=1);

namespace Biblioteca\Application\Catalogo;

use Biblioteca\Application\Shared\Port\SpreadsheetWriterInterface;
use Biblioteca\Domain\Shared\Exception\ValidationException;

final class GenerarPlantillaImportacion
{
    public function __construct(private readonly SpreadsheetWriterInterface $writer)
    {
    }

    /** @return array{contenido: string, archivo: string, content_type: string} */
    public function ejecutar(string $tipo): array
    {
        if ($tipo === 'catalogo') {
            $cols = ['codigo', 'titulo', 'autor', 'editorial', 'anio', 'area', 'nivel', 'tema', 'descripcion', 'cantidad', 'ubicacion', 'tipo'];
            $filas = [[
                'COM-RIO-1958', 'Los ríos profundos', 'José María Arguedas', 'Losada', 1958,
                'Comunicación', 'Secundaria', 'Novela indigenista', 'Ejemplo: borre esta fila', 4, 'Estante C-01', 'Obra literaria',
            ]];
        } elseif ($tipo === 'padron') {
            $cols = ['dni', 'nombres', 'apellidos', 'correo', 'tipo', 'grado', 'seccion'];
            $filas = [
                ['74561230', 'Lucía', 'Pariona Tito', 'lucia.pariona@iesanjuan.edu.pe', 'estudiante', '4to', 'A'],
                ['70112233', 'Jorge', 'Gamboa Ruiz', 'jorge.gamboa@iesanjuan.edu.pe', 'docente', '', ''],
            ];
        } else {
            throw new ValidationException(['tipo' => 'Tipo de plantilla no válido.']);
        }

        if (!$this->writer->soportaXlsx()) {
            return [
                'contenido'    => $this->writer->generarCsv('', $cols, $filas),
                'archivo'      => "plantilla_{$tipo}.csv",
                'content_type' => 'text/csv; charset=utf-8',
            ];
        }

        return [
            'contenido'    => $this->writer->generarXlsx('', $cols, $filas, 'Plantilla'),
            'archivo'      => "plantilla_{$tipo}.xlsx",
            'content_type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
    }
}
