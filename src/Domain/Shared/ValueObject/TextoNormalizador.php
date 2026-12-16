<?php
declare(strict_types=1);

namespace Biblioteca\Domain\Shared\ValueObject;

final class TextoNormalizador
{
    private const PALABRAS_VACIAS = [
        'EL', 'LA', 'LOS', 'LAS', 'DE', 'DEL', 'Y', 'EN', 'UN', 'UNA', 'A', 'AL', 'POR', 'PARA',
    ];

    private const ALIAS_ENCABEZADOS = [
        'ano'                    => 'anio',
        'año'                    => 'anio',
        'cantidad_de_ejemplares' => 'cantidad',
        'ejemplares'             => 'cantidad',
        'nivel_grado'            => 'nivel',
        'grado_nivel'            => 'nivel',
        'tipo_de_material'       => 'tipo',
        'correo_institucional'   => 'correo',
        'tipo_lector'            => 'tipo',
        'tipo_de_lector'         => 'tipo',
        'apellido'               => 'apellidos',
        'nombre'                 => 'nombres',
    ];

    public static function sinTildes(string $texto): string
    {
        return strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
        ]);
    }

    public static function normalizarCodigo(string $codigo): string
    {
        $limpio = mb_strtoupper(trim($codigo), 'UTF-8');
        return (string)preg_replace('/\s+/', ' ', $limpio);
    }

    public static function abreviar(string $texto): string
    {
        $palabras = preg_split('/[^A-Z0-9]+/', strtoupper(self::sinTildes($texto)), -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($palabras)) {
            return 'GEN';
        }
        foreach ($palabras as $palabra) {
            if (!in_array($palabra, self::PALABRAS_VACIAS, true)) {
                return substr($palabra, 0, 3);
            }
        }
        return 'GEN';
    }

    public static function normalizarEncabezado(string $encabezado): string
    {
        $h = mb_strtolower(self::sinTildes(trim($encabezado)), 'UTF-8');
        $h = str_replace(['ñ', ' ', '/', '.'], ['n', '_', '_', ''], $h);
        return self::ALIAS_ENCABEZADOS[$h] ?? $h;
    }
}
