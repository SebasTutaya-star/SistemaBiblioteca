<?php
declare(strict_types=1);

namespace Biblioteca\Application\Administracion;

use Biblioteca\Application\Shared\Port\SpreadsheetReaderInterface;
use Biblioteca\Application\Shared\Port\TokenGeneratorInterface;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\ValueObject\CorreoInstitucional;
use Biblioteca\Domain\Shared\ValueObject\Dni;
use Biblioteca\Domain\Shared\ValueObject\TextoNormalizador;

/**
 * CU-10a: Validar y previsualizar archivo Excel/CSV de padrón anual (RF-08, RF-46).
 */
final class PrevisualizarPadron
{
    public const COLUMNAS = ['dni', 'nombres', 'apellidos', 'correo', 'tipo', 'grado', 'seccion'];
    public const OBLIGATORIAS = ['dni', 'nombres', 'apellidos', 'correo', 'tipo'];

    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarios,
        private readonly SpreadsheetReaderInterface $lectorHojas,
        private readonly TokenGeneratorInterface $tokens,
    ) {
    }

    /** @return array<string, mixed> */
    public function ejecutar(
        string $rutaArchivo,
        string $nombreOriginal,
        string $periodo,
        bool $desactivarAusentes,
    ): array {
        if (!preg_match('/^\d{4}(-[I]{1,2})?$/', $periodo)) {
            throw new ValidationException(['periodo' => 'Periodo no válido (ej.: 2027).'], 'Periodo no válido (ej.: 2027).');
        }

        $hoja = $this->lectorHojas->leerHoja($rutaArchivo, $nombreOriginal);
        $nroEnc = array_key_first($hoja);
        $enc = array_map(
            static fn(string $h): string => TextoNormalizador::normalizarEncabezado($h),
            $nroEnc !== null ? $hoja[$nroEnc] : [],
        );
        if ($nroEnc !== null) {
            unset($hoja[$nroEnc]);
        }

        $faltan = array_diff(self::OBLIGATORIAS, $enc);
        if ($faltan !== []) {
            $msg = 'Faltan columnas obligatorias: ' . implode(', ', $faltan) . '. Descargue la plantilla.';
            throw new ValidationException(['archivo' => $msg], $msg);
        }
        if ($hoja === []) {
            throw new ValidationException(['archivo' => 'El archivo no tiene filas de datos.'], 'El archivo no tiene filas de datos.');
        }

        $validas = [];
        $errores = [];
        $dnisVistos = [];
        $correosVistos = [];

        foreach ($hoja as $nro => $vals) {
            if (!array_filter($vals, static fn($v): bool => $v !== '')) {
                continue;
            }
            $f = [];
            foreach (self::COLUMNAS as $c) {
                $idx = array_search($c, $enc, true);
                $f[$c] = $idx === false ? '' : trim((string)($vals[$idx] ?? ''));
            }
            $f['dni'] = Dni::normalizarDesdeHoja($f['dni']);
            $f['correo'] = mb_strtolower($f['correo'], 'UTF-8');
            $f['tipo'] = mb_strtolower(TextoNormalizador::sinTildes($f['tipo']), 'UTF-8');

            $err = [];
            if (!Dni::esValido($f['dni'])) {
                $err[] = 'DNI inválido';
            } elseif (isset($dnisVistos[$f['dni']])) {
                $err[] = 'DNI repetido (fila ' . $dnisVistos[$f['dni']] . ')';
            }

            if ($f['nombres'] === '' || $f['apellidos'] === '') {
                $err[] = 'faltan nombres o apellidos';
            }

            if (!CorreoInstitucional::esValido($f['correo'])) {
                $err[] = 'correo inválido';
            } elseif (isset($correosVistos[$f['correo']])) {
                $err[] = 'correo repetido (fila ' . $correosVistos[$f['correo']] . ')';
            } else {
                $otro = $this->usuarios->buscarPorCorreoExcluyendoDni($f['correo'], $f['dni']);
                if ($otro !== null) {
                    $err[] = 'el correo ya pertenece a otro usuario (DNI ' . $otro->dni() . ')';
                }
            }

            if (!in_array($f['tipo'], ['estudiante', 'docente'], true)) {
                $err[] = 'tipo debe ser «estudiante» o «docente»';
            }

            $existente = $err === [] ? $this->usuarios->buscarPorDni($f['dni']) : null;
            if ($err === [] && $existente !== null && !$existente->esLector()) {
                $err[] = 'el DNI corresponde a una cuenta de personal; edítela manualmente';
            }

            if ($f['tipo'] === 'docente') {
                $f['grado'] = '';
                $f['seccion'] = '';
            }

            if ($err !== []) {
                $errores[] = "Fila $nro: " . implode('; ', $err) . '.';
                continue;
            }

            $dnisVistos[$f['dni']] = $nro;
            $correosVistos[$f['correo']] = $nro;
            $f['_existe'] = $existente !== null;
            $validas[] = $f;
        }

        $porDesactivar = 0;
        if ($desactivarAusentes && $validas !== []) {
            $porDesactivar = $this->usuarios->contarLectoresActivosAusentes(array_column($validas, 'dni'));
        }

        return [
            'token'         => $this->tokens->generarHex(16),
            'validas'       => $validas,
            'errores'       => $errores,
            'porDesactivar' => $porDesactivar,
            'desactivar'    => $desactivarAusentes,
            'periodo'       => $periodo,
            'archivo'       => basename($nombreOriginal),
        ];
    }
}
