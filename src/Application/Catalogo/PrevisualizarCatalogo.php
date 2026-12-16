<?php
declare(strict_types=1);

namespace Biblioteca\Application\Catalogo;

use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\SpreadsheetReaderInterface;
use Biblioteca\Application\Shared\Port\TokenGeneratorInterface;
use Biblioteca\Domain\Catalogo\Policy\GeneradorCodigoSugerido;
use Biblioteca\Domain\Catalogo\Policy\ValidadorCodigoMaterial;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\TipoMaterialRepositoryInterface;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\ValueObject\TextoNormalizador;

/**
 * CU-17a: Validar y previsualizar importación masiva del catálogo (RF-52).
 */
final class PrevisualizarCatalogo
{
    public const COLUMNAS = ['codigo', 'titulo', 'autor', 'editorial', 'anio', 'area', 'nivel', 'tema', 'descripcion', 'cantidad', 'ubicacion', 'tipo'];
    public const OBLIGATORIAS = ['titulo', 'cantidad'];

    public function __construct(
        private readonly MaterialRepositoryInterface $materiales,
        private readonly TipoMaterialRepositoryInterface $tipos,
        private readonly ConfiguracionRepositoryInterface $configuracion,
        private readonly SpreadsheetReaderInterface $lectorHojas,
        private readonly TokenGeneratorInterface $tokens,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return array<string, mixed> */
    public function ejecutar(string $rutaArchivo, string $nombreOriginal): array
    {
        $hoja = $this->lectorHojas->leerHoja($rutaArchivo, $nombreOriginal);
        if (count($hoja) < 2) {
            throw new ValidationException(['archivo' => 'El archivo no tiene datos. La primera fila debe tener los encabezados y las siguientes, los libros.'], 'El archivo no tiene datos. La primera fila debe tener los encabezados y las siguientes, los libros.');
        }
        if (count($hoja) > 5001) {
            throw new ValidationException(['archivo' => 'Máximo 5000 filas por archivo. Divida el archivo en partes.'], 'Máximo 5000 filas por archivo. Divida el archivo en partes.');
        }

        $nroEnc = array_key_first($hoja);
        $enc = array_map(
            static fn(string $h): string => TextoNormalizador::normalizarEncabezado($h),
            $hoja[$nroEnc],
        );
        unset($hoja[$nroEnc]);

        $faltan = array_diff(self::OBLIGATORIAS, $enc);
        if ($faltan !== []) {
            $msg = 'Faltan columnas obligatorias: ' . implode(', ', $faltan) . '. Descargue la plantilla para ver el formato.';
            throw new ValidationException(['archivo' => $msg], $msg);
        }

        $ignoradas = array_values(array_filter(array_diff($enc, self::COLUMNAS), static fn($c): bool => $c !== ''));
        $mapaTipos = [];
        foreach ($this->tipos->listarTodosConUso() as $t) {
            $mapaTipos[mb_strtolower(TextoNormalizador::sinTildes($t->nombre), 'UTF-8')] = (int)$t->id;
        }

        $patron = (string)$this->configuracion->obtener('patron_codigo', '');
        $anioMax = (int)$this->clock->ahora()->format('Y') + 1;

        $validas = [];
        $errores = [];
        $avisos = [];
        $codigosArchivo = [];
        $clavesArchivo = [];

        foreach ($hoja as $nro => $valores) {
            if (!array_filter($valores, static fn($v): bool => $v !== '')) {
                continue;
            }
            $f = ['_fila' => $nro];
            foreach (self::COLUMNAS as $c) {
                $idx = array_search($c, $enc, true);
                $f[$c] = $idx === false ? '' : trim((string)($valores[$idx] ?? ''));
            }

            $err = [];
            if ($f['titulo'] === '') {
                $err[] = 'falta el título';
            }
            if (mb_strlen($f['titulo']) > 255) {
                $err[] = 'título demasiado largo';
            }
            if (!ctype_digit($f['cantidad']) || (int)$f['cantidad'] < 1 || (int)$f['cantidad'] > 9999) {
                $err[] = 'cantidad inválida («' . $f['cantidad'] . '»): debe ser un número entero de 1 a 9999';
            }
            if ($f['anio'] !== '' && (!ctype_digit($f['anio']) || (int)$f['anio'] < 1500 || (int)$f['anio'] > $anioMax)) {
                $err[] = 'año inválido («' . $f['anio'] . '»)';
            }
            foreach (['autor' => 200, 'editorial' => 150, 'area' => 80, 'nivel' => 40, 'tema' => 150, 'ubicacion' => 80] as $c => $max) {
                if (mb_strlen($f[$c]) > $max) {
                    $err[] = "$c supera $max caracteres";
                }
            }

            $f['tipo_id'] = null;
            if ($f['tipo'] !== '') {
                $f['tipo_id'] = $mapaTipos[mb_strtolower(TextoNormalizador::sinTildes($f['tipo']), 'UTF-8')] ?? null;
                if ($f['tipo_id'] === null) {
                    $avisos[] = "Fila $nro: tipo de material «{$f['tipo']}» no reconocido; se importará sin tipo.";
                }
            }

            if ($f['codigo'] === '' && $err === []) {
                $f['codigo'] = GeneradorCodigoSugerido::sugerir(
                    $f['area'],
                    $f['titulo'],
                    $f['anio'],
                    fn(string $cod): bool => isset($codigosArchivo[$cod]) || $this->materiales->buscarPorCodigo($cod) !== null,
                );
                $avisos[] = "Fila $nro: sin código; se asignará {$f['codigo']}.";
            } else {
                $f['codigo'] = TextoNormalizador::normalizarCodigo($f['codigo']);
                $ec = ValidadorCodigoMaterial::validar($f['codigo'], $patron);
                if ($ec !== null) {
                    $err[] = $ec;
                }
            }

            $clave = mb_strtolower($f['titulo'] . '|' . $f['autor'] . '|' . $f['editorial'] . '|' . (int)$f['anio'], 'UTF-8');
            if ($err === []) {
                if ($dup = $this->materiales->buscarPorCodigo($f['codigo'])) {
                    $err[] = "el código {$f['codigo']} ya está registrado («{$dup['titulo']}»). Si son más ejemplares, aumente la cantidad en el catálogo";
                } elseif (isset($codigosArchivo[$f['codigo']])) {
                    $err[] = "código {$f['codigo']} repetido en el archivo (fila {$codigosArchivo[$f['codigo']]}). Si es el mismo libro, sume las cantidades en una sola fila";
                }

                if ($err === []) {
                    $eq = $this->materiales->buscarEquivalente(
                        $f['titulo'],
                        $f['autor'] !== '' ? $f['autor'] : null,
                        $f['editorial'] !== '' ? $f['editorial'] : null,
                        $f['anio'] !== '' ? (int)$f['anio'] : null,
                    );
                    if ($eq !== null) {
                        $err[] = "el libro ya existe en el catálogo con el código {$eq['codigo']}";
                    } elseif (isset($clavesArchivo[$clave])) {
                        $err[] = "libro repetido en el archivo (fila {$clavesArchivo[$clave]})";
                    }
                }
            }

            if ($err !== []) {
                $errores[] = "Fila $nro: " . implode('; ', $err) . '.';
            } else {
                $codigosArchivo[$f['codigo']] = $nro;
                $clavesArchivo[$clave] = $nro;
                $validas[] = $f;
            }
        }

        return [
            'token'     => $this->tokens->generarHex(16),
            'validas'   => $validas,
            'errores'   => $errores,
            'avisos'    => $avisos,
            'ignoradas' => $ignoradas,
            'archivo'   => basename($nombreOriginal),
        ];
    }
}
