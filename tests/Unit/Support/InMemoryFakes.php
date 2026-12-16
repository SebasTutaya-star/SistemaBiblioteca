<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Support;

use Biblioteca\Application\Shared\Port\CatalogoFotosProviderInterface;
use Biblioteca\Application\Shared\Port\ClockInterface;
use Biblioteca\Application\Shared\Port\ConsultasReadRepositoryInterface;
use Biblioteca\Application\Shared\Port\MailerInterface;
use Biblioteca\Application\Shared\Port\PasswordHasherInterface;
use Biblioteca\Application\Shared\Port\ReportExporterInterface;
use Biblioteca\Application\Shared\Port\SpreadsheetReaderInterface;
use Biblioteca\Application\Shared\Port\SpreadsheetWriterInterface;
use Biblioteca\Application\Shared\Port\TokenGeneratorInterface;
use Biblioteca\Application\Shared\Port\TransactionManagerInterface;
use Biblioteca\Domain\Anuales\Repository\AnualesRepositoryInterface;
use Biblioteca\Domain\Catalogo\Entity\Material;
use Biblioteca\Domain\Catalogo\Entity\MovimientoInventario;
use Biblioteca\Domain\Catalogo\Entity\TipoMaterial;
use Biblioteca\Domain\Catalogo\Enum\TipoMovimiento;
use Biblioteca\Domain\Catalogo\Repository\MaterialRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\MovimientoInventarioRepositoryInterface;
use Biblioteca\Domain\Catalogo\Repository\TipoMaterialRepositoryInterface;
use Biblioteca\Domain\Circulacion\Entity\Prestamo;
use Biblioteca\Domain\Circulacion\Entity\Renovacion;
use Biblioteca\Domain\Circulacion\Enum\EstadoPrestamo;
use Biblioteca\Domain\Circulacion\Repository\PrestamoRepositoryInterface;
use Biblioteca\Domain\Circulacion\Repository\RenovacionRepositoryInterface;
use Biblioteca\Domain\Circulacion\ValueObject\SituacionLector;
use Biblioteca\Domain\Configuracion\Repository\ConfiguracionRepositoryInterface;
use Biblioteca\Domain\Configuracion\ValueObject\ReglasPrestamoConfig;
use Biblioteca\Domain\Cuentas\Entity\TokenRecuperacion;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Cuentas\Repository\RecuperacionClaveRepositoryInterface;
use Biblioteca\Domain\Cuentas\Repository\UsuarioRepositoryInterface;

final class FixedClock implements ClockInterface
{
    public function __construct(private \DateTimeImmutable $ahora = new \DateTimeImmutable('2026-12-15 10:00:00'))
    {
    }

    public function ahora(): \DateTimeImmutable { return $this->ahora; }
    public function hoy(): string { return $this->ahora->format('Y-m-d'); }
    public function ahoraSql(): string { return $this->ahora->format('Y-m-d H:i:s'); }
}

final class FakePasswordHasher implements PasswordHasherInterface
{
    public bool $requiereRehash = false;
    public function hash(string $textoPlano): string { return 'hash:' . $textoPlano; }
    public function verify(string $textoPlano, string $hash): bool { return $hash === 'hash:' . $textoPlano; }
    public function needsRehash(string $hash): bool { return $this->requiereRehash; }
}

final class FakeTokenGenerator implements TokenGeneratorInterface
{
    private int $seq = 1;
    public function generarHex(int $bytes = 32): string { return str_pad(dechex($this->seq++), $bytes * 2, 'a', STR_PAD_LEFT); }
    public function sha256(string $valor): string { return hash('sha256', $valor); }
}

final class FakeMailer implements MailerInterface
{
    /** @var list<array{para: string, asunto: string, cuerpo: string}> */
    public array $enviados = [];
    public function enviar(string $para, string $asunto, string $cuerpo): bool
    {
        $this->enviados[] = ['para' => $para, 'asunto' => $asunto, 'cuerpo' => $cuerpo];
        return true;
    }
}

final class PassthroughTransactionManager implements TransactionManagerInterface
{
    public function ejecutar(callable $operacion): mixed { return $operacion(); }
}

final class FakeFotosProvider implements CatalogoFotosProviderInterface
{
    /** @param array<string, list<array{src: string, width: int, height: int}>> $mapa */
    public function __construct(private array $mapa = []) {}
    public function fotosDeMaterial(string $codigo): array { return $this->mapa[$codigo] ?? []; }
}

final class FakeSpreadsheet implements SpreadsheetReaderInterface, SpreadsheetWriterInterface
{
    public bool $soportaXlsx = true;
    /** @var array<int, list<string>> */
    public array $hoja = [];
    public function soportaXlsx(): bool { return $this->soportaXlsx; }
    public function leerHoja(string $ruta, string $nombreOriginal): array { return $this->hoja; }
    public function generarXlsx(string $titulo, array $columnas, array $filas, string $hoja = 'Reporte'): string { return 'XLSX:' . $hoja . ':' . count($filas); }
    public function generarCsv(string $titulo, array $columnas, array $filas): string { return 'CSV:' . implode(';', $columnas); }
}

final class FakeReportExporter implements ReportExporterInterface
{
    public function __construct(private string $fmt, private string $ext, private string $mime) {}
    public function formato(): string { return $this->fmt; }
    public function extension(): string { return $this->ext; }
    public function contentType(): string { return $this->mime; }
    public function exportar(array $reporte, string $nombreHoja, string $generadoPor): string { return strtoupper($this->fmt) . ':' . $reporte['titulo'] . ':' . $generadoPor; }
}

final class InMemoryConfiguracionRepository implements ConfiguracionRepositoryInterface
{
    /** @param array<string, string> $valores */
    public function __construct(private array $valores = [
        'max_prestamos_estudiante' => '2',
        'max_prestamos_docente'    => '0',
        'bloquear_con_vencidos'    => '1',
        'bloquear_con_perdidos'    => '1',
        'dias_alerta_proximo'      => '2',
        'fin_periodo_academico'    => '2026-12-20',
        'patron_codigo'            => '',
        'periodo_actual'           => '2026',
    ]) {}

    public function obtener(string $clave, ?string $defecto = null): ?string { return $this->valores[$clave] ?? $defecto; }
    public function obtenerTodo(): array { return $this->valores; }
    public function obtenerReglas(): ReglasPrestamoConfig { return ReglasPrestamoConfig::desdeMapa($this->valores); }
    public function guardar(string $clave, string $valor): void { $this->valores[$clave] = $valor; }
    public function guardarVarios(array $pares): void { foreach ($pares as $k => $v) $this->valores[$k] = $v; }
}

final class InMemoryUsuarioRepository implements UsuarioRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $filas = [];
    private int $nextId = 1;

    /** @param array<string, mixed> $fila */
    public function agregar(array $fila): int
    {
        $id = (int)($fila['id'] ?? $this->nextId++);
        $this->nextId = max($this->nextId, $id + 1);
        $this->filas[$id] = array_merge([
            'id' => $id, 'dni' => '7000000' . $id, 'nombres' => 'Ana', 'apellidos' => 'Perez',
            'correo' => "u{$id}@iesanjuan.edu.pe", 'clave_hash' => 'hash:Secret123', 'rol' => 'lector',
            'tipo_lector' => 'estudiante', 'grado' => '4to', 'seccion' => 'A', 'periodo' => '2026',
            'activo' => 1, 'debe_cambiar_clave' => 0, 'intentos_fallidos' => 0, 'bloqueado_hasta' => null, 'ultimo_acceso' => null,
        ], $fila, ['id' => $id]);
        return $id;
    }

    public function buscarPorId(int $id): ?Usuario { return isset($this->filas[$id]) ? Usuario::desdeFila($this->filas[$id]) : null; }
    public function buscarPorCorreo(string $correo): ?Usuario { foreach ($this->filas as $f) if ($f['correo'] === $correo) return Usuario::desdeFila($f); return null; }
    public function buscarPorDni(string $dni): ?Usuario { foreach ($this->filas as $f) if ($f['dni'] === $dni) return Usuario::desdeFila($f); return null; }
    public function existeDni(string $dni, int $excluirId = 0): bool { foreach ($this->filas as $id => $f) if ($f['dni'] === $dni && $id !== $excluirId) return true; return false; }
    public function buscarPorCorreoExcluyendoDni(string $correo, string $dni): ?Usuario { foreach ($this->filas as $f) if ($f['correo'] === $correo && $f['dni'] !== $dni) return Usuario::desdeFila($f); return null; }
    public function existeCorreo(string $correo, int $excluirId = 0): bool { foreach ($this->filas as $id => $f) if ($f['correo'] === $correo && $id !== $excluirId) return true; return false; }
    public function crear(string $dni, string $nombres, string $apellidos, string $correo, string $rol, ?string $tipoLector, ?string $grado, ?string $seccion, ?string $periodo, string $claveHash, bool $debeCambiarClave = true): int
    {
        return $this->agregar(compact('dni', 'nombres', 'apellidos', 'correo', 'rol', 'periodo') + [
            'tipo_lector' => $tipoLector, 'grado' => $grado, 'seccion' => $seccion,
            'clave_hash' => $claveHash, 'debe_cambiar_clave' => $debeCambiarClave ? 1 : 0,
        ]);
    }
    public function actualizar(int $id, string $dni, string $nombres, string $apellidos, string $correo, string $rol, ?string $tipoLector, ?string $grado, ?string $seccion): void
    {
        $this->filas[$id] = array_merge($this->filas[$id], compact('dni', 'nombres', 'apellidos', 'correo', 'rol', 'grado', 'seccion') + ['tipo_lector' => $tipoLector]);
    }
    public function actualizarDesdePadron(int $id, string $nombres, string $apellidos, string $correo, string $tipoLector, ?string $grado, ?string $seccion, string $periodo): void
    {
        $this->filas[$id] = array_merge($this->filas[$id], compact('nombres', 'apellidos', 'correo', 'grado', 'seccion', 'periodo') + ['tipo_lector' => $tipoLector, 'activo' => 1]);
    }
    public function actualizarPerfilPropio(int $id, string $rol, string $dni, string $nombres, string $apellidos): void
    {
        $this->filas[$id] = array_merge($this->filas[$id], compact('dni', 'nombres', 'apellidos'));
    }
    public function actualizarClave(int $id, string $claveHash, bool $debeCambiarClave, bool $limpiarBloqueo = false): void
    {
        $this->filas[$id]['clave_hash'] = $claveHash;
        $this->filas[$id]['debe_cambiar_clave'] = $debeCambiarClave ? 1 : 0;
        if ($limpiarBloqueo) { $this->filas[$id]['intentos_fallidos'] = 0; $this->filas[$id]['bloqueado_hasta'] = null; }
    }
    public function registrarIntentoFallido(int $id, int $intentos, ?string $bloqueadoHasta): void
    {
        $this->filas[$id]['intentos_fallidos'] = $intentos;
        $this->filas[$id]['bloqueado_hasta'] = $bloqueadoHasta;
    }
    public function registrarAccesoExitoso(int $id, \DateTimeImmutable $ahora, ?string $nuevoHash = null): void
    {
        $this->filas[$id]['intentos_fallidos'] = 0;
        $this->filas[$id]['bloqueado_hasta'] = null;
        $this->filas[$id]['ultimo_acceso'] = $ahora->format('Y-m-d H:i:s');
        if ($nuevoHash !== null) $this->filas[$id]['clave_hash'] = $nuevoHash;
    }
    public function cambiarEstadoActivo(int $id, bool $activo): void { $this->filas[$id]['activo'] = $activo ? 1 : 0; }
    public function contarLectoresActivosAusentes(array $dnisPresentes): int
    {
        $n = 0;
        foreach ($this->filas as $f) if ($f['rol'] === 'lector' && $f['activo'] && !in_array($f['dni'], $dnisPresentes, true)) $n++;
        return $n;
    }
    public function desactivarLectoresAusentes(array $dnisPresentes): int
    {
        $n = 0;
        foreach ($this->filas as &$f) if ($f['rol'] === 'lector' && $f['activo'] && !in_array($f['dni'], $dnisPresentes, true)) { $f['activo'] = 0; $n++; }
        return $n;
    }
    public function listarPaginado(string $texto, string $rol, string $estado, int $offset, int $limite): array
    {
        $res = [];
        foreach ($this->filas as $f) {
            if ($rol !== '' && $f['rol'] !== $rol) continue;
            if (($estado === '1' || $estado === '0') && (int)$f['activo'] !== (int)$estado) continue;
            $res[] = Usuario::desdeFila($f);
        }
        return ['total' => count($res), 'items' => array_slice($res, $offset, $limite)];
    }
    public function buscarLectoresActivos(string $texto, int $limite = 10): array
    {
        $res = [];
        foreach ($this->filas as $f) if ($f['rol'] === 'lector' && $f['activo'] && str_contains(mb_strtolower($f['dni'] . ' ' . $f['nombres'] . ' ' . $f['apellidos']), mb_strtolower($texto))) $res[] = Usuario::desdeFila($f);
        return array_slice($res, 0, $limite);
    }
    public function buscarEstudiantesActivos(string $texto, int $limite = 10): array
    {
        $res = [];
        foreach ($this->filas as $f) if ($f['rol'] === 'lector' && $f['tipo_lector'] === 'estudiante' && $f['activo'] && str_contains(mb_strtolower($f['dni'] . ' ' . $f['nombres'] . ' ' . $f['apellidos']), mb_strtolower($texto))) $res[] = Usuario::desdeFila($f);
        return array_slice($res, 0, $limite);
    }
    public function contarActivosPorRol(): array
    {
        $out = [];
        foreach ($this->filas as $f) if ($f['activo']) $out[$f['rol']] = ($out[$f['rol']] ?? 0) + 1;
        return $out;
    }
}

final class InMemoryRecuperacionRepository implements RecuperacionClaveRepositoryInterface
{
    /** @var array<int, TokenRecuperacion> */
    public array $tokens = [];
    private int $nextId = 1;

    public function __construct(private InMemoryUsuarioRepository $usuarios) {}
    public function invalidarActivosDeUsuario(int $usuarioId): void
    {
        foreach ($this->tokens as $id => $t) {
            if ($t->usuarioId === $usuarioId && !$t->usado) {
                $this->tokens[$id] = new TokenRecuperacion($t->id, $t->usuarioId, $t->usuarioDni, $t->tokenHash, $t->expiraEn, true);
            }
        }
    }
    public function crear(int $usuarioId, string $tokenHash, string $expiraEn): void
    {
        $id = $this->nextId++;
        $u = $this->usuarios->buscarPorId($usuarioId);
        $this->tokens[$id] = new TokenRecuperacion($id, $usuarioId, $u?->dni() ?? '', $tokenHash, $expiraEn, false);
    }
    public function buscarVigentePorHash(string $tokenHash, string $ahoraSql): ?TokenRecuperacion
    {
        foreach ($this->tokens as $t) {
            $u = $this->usuarios->buscarPorId($t->usuarioId);
            if ($t->tokenHash === $tokenHash && !$t->usado && $t->expiraEn > $ahoraSql && $u?->estaActivo()) return $t;
        }
        return null;
    }
    public function marcarUsado(int $id): void
    {
        $t = $this->tokens[$id];
        $this->tokens[$id] = new TokenRecuperacion($t->id, $t->usuarioId, $t->usuarioDni, $t->tokenHash, $t->expiraEn, true);
    }
}

final class InMemoryTipoMaterialRepository implements TipoMaterialRepositoryInterface
{
    /** @var array<int, TipoMaterial> */
    public array $tipos = [];
    private int $nextId = 1;

    public function __construct()
    {
        $this->crear('Lectura corta', 2, false);
        $this->crear('Texto escolar', 0, true);
    }
    public function buscarPorId(int $id): ?TipoMaterial { return $this->tipos[$id] ?? null; }
    public function existeNombre(string $nombre, int $excluirId = 0): bool { foreach ($this->tipos as $id => $t) if (mb_strtolower($t->nombre) === mb_strtolower($nombre) && $id !== $excluirId) return true; return false; }
    public function listarActivos(): array { return array_values(array_filter($this->tipos, static fn(TipoMaterial $t): bool => $t->activo)); }
    public function listarTodosConUso(): array { return array_values($this->tipos); }
    public function crear(string $nombre, int $diasPrestamo, bool $hastaFinPeriodo): int { $id = $this->nextId++; $this->tipos[$id] = new TipoMaterial($id, $nombre, $diasPrestamo, $hastaFinPeriodo, true, 0); return $id; }
    public function actualizar(int $id, string $nombre, int $diasPrestamo, bool $hastaFinPeriodo, bool $activo): void { $this->tipos[$id] = new TipoMaterial($id, $nombre, $diasPrestamo, $hastaFinPeriodo, $activo, 0); }
}

final class InMemoryMaterialRepository implements MaterialRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $filas = [];
    private int $nextId = 1;

    /** @param array<string, mixed> $fila */
    public function agregar(array $fila): int
    {
        $id = (int)($fila['id'] ?? $this->nextId++);
        $this->nextId = max($this->nextId, $id + 1);
        $this->filas[$id] = array_merge([
            'id' => $id, 'codigo' => 'MAT-' . $id, 'titulo' => 'Libro ' . $id, 'autor' => 'Autor', 'editorial' => 'Ed',
            'anio' => 2020, 'area' => 'Comunicación', 'nivel' => 'Secundaria', 'tema' => 'Novela', 'descripcion' => null,
            'tipo_material_id' => 1, 'tipo_nombre' => 'Lectura corta', 'cantidad_total' => 3,
            'cantidad_deteriorada' => 0, 'cantidad_perdida' => 0, 'prestados' => 0, 'ubicacion' => 'E-1', 'activo' => 1, 'creado_por' => 1,
        ], $fila, ['id' => $id]);
        return $id;
    }

    public function buscarPorId(int $id): ?Material { return isset($this->filas[$id]) ? Material::desdeFila($this->filas[$id]) : null; }
    public function bloquearParaActualizacion(int $id): ?Material { return $this->buscarPorId($id); }
    public function buscarPorCodigo(string $codigo, int $excluirId = 0): ?array { foreach ($this->filas as $id => $f) if ($f['codigo'] === $codigo && $id !== $excluirId) return ['id' => $id, 'titulo' => $f['titulo']]; return null; }
    public function buscarEquivalente(string $titulo, ?string $autor, ?string $editorial, ?int $anio): ?array
    {
        foreach ($this->filas as $id => $f) {
            if (mb_strtolower($f['titulo']) === mb_strtolower($titulo) && mb_strtolower((string)$f['autor']) === mb_strtolower((string)$autor)
                && mb_strtolower((string)$f['editorial']) === mb_strtolower((string)$editorial) && (int)$f['anio'] === (int)$anio) {
                return ['id' => $id, 'codigo' => $f['codigo'], 'titulo' => $f['titulo']];
            }
        }
        return null;
    }
    public function crear(array $datos, int $creadoPor): int { return $this->agregar($datos + ['creado_por' => $creadoPor]); }
    public function actualizar(int $id, array $datos): void { $this->filas[$id] = array_merge($this->filas[$id], $datos); }
    public function cambiarActivo(int $id, bool $activo): void { $this->filas[$id]['activo'] = $activo ? 1 : 0; }
    public function ajustarContadores(int $id, int $deltaTotal, int $deltaDeteriorada, int $deltaPerdida): void
    {
        $this->filas[$id]['cantidad_total'] += $deltaTotal;
        $this->filas[$id]['cantidad_deteriorada'] += $deltaDeteriorada;
        $this->filas[$id]['cantidad_perdida'] += $deltaPerdida;
    }
    public function incrementarDeteriorada(int $id, int $cantidad = 1): void { $this->filas[$id]['cantidad_deteriorada'] += $cantidad; }
    public function incrementarPerdida(int $id, int $cantidad = 1): void { $this->filas[$id]['cantidad_perdida'] += $cantidad; }
    public function decrementarPerdida(int $id, int $cantidad = 1): void { $this->filas[$id]['cantidad_perdida'] = max(0, $this->filas[$id]['cantidad_perdida'] - $cantidad); }
    public function buscarPaginado(string $texto, string $campo, string $area, string $nivel, bool $soloDisponibles, bool $incluirInactivos, int $offset, int $limite): array
    {
        $out = [];
        foreach ($this->filas as $f) {
            $m = Material::desdeFila($f);
            if (!$incluirInactivos && !$m->activo) continue;
            if ($soloDisponibles && $m->disponibles() < 1) continue;
            if ($area !== '' && $m->area !== $area) continue;
            if ($nivel !== '' && $m->nivel !== $nivel) continue;
            if ($texto !== '' && !str_contains(mb_strtolower($m->titulo . ' ' . $m->codigo . ' ' . $m->autor), mb_strtolower($texto))) continue;
            $out[] = $m;
        }
        return ['total' => count($out), 'items' => array_slice($out, $offset, $limite)];
    }
    public function buscarActivosParaCirculacion(string $texto, int $limite = 10): array { return $this->buscarPaginado($texto, 'todos', '', '', false, false, 0, $limite)['items']; }
    public function valoresDistintos(string $campo): array { return array_values(array_unique(array_filter(array_column($this->filas, $campo)))); }
}

final class InMemoryMovimientoRepository implements MovimientoInventarioRepositoryInterface
{
    /** @var list<MovimientoInventario> */
    public array $movimientos = [];
    public function registrar(int $materialId, TipoMovimiento $tipo, int $cantidad, string $observacion, int $usuarioId): void
    {
        $this->movimientos[] = new MovimientoInventario(count($this->movimientos) + 1, $materialId, $tipo, $cantidad, $observacion, $usuarioId, '2026-12-15 10:00:00', 'Bibliotecaria');
    }
    public function listarPorMaterial(int $materialId, int $limite = 30): array
    {
        return array_slice(array_values(array_filter($this->movimientos, static fn(MovimientoInventario $m): bool => $m->materialId === $materialId)), 0, $limite);
    }
}

final class InMemoryPrestamoRepository implements PrestamoRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $filas = [];
    private int $nextId = 1;

    public function __construct(private InMemoryMaterialRepository $materiales, private InMemoryUsuarioRepository $usuarios) {}

    public function buscarPorId(int $id): ?Prestamo { return isset($this->filas[$id]) ? Prestamo::desdeFila($this->filas[$id]) : null; }
    public function buscarDetallePorId(int $id): ?array
    {
        if (!isset($this->filas[$id])) return null;
        $p = $this->filas[$id];
        $m = $this->materiales->buscarPorId($p['material_id']);
        $u = $this->usuarios->buscarPorId($p['lector_id']);
        return $p + [
            'codigo' => $m?->codigo ?? '', 'titulo' => $m?->titulo ?? '', 'autor' => $m?->autor ?? '',
            'nombres' => $u?->nombres() ?? '', 'apellidos' => $u?->apellidos() ?? '', 'dni' => $u?->dni() ?? '',
            'tipo_lector' => $u?->tipoLector()?->value ?? 'estudiante', 'grado' => $u?->grado(), 'seccion' => $u?->seccion(),
        ];
    }
    public function bloquearEstadoParaActualizacion(int $id): ?string { return $this->filas[$id]['estado'] ?? null; }
    public function situacionLector(int $lectorId, string $hoy): SituacionLector
    {
        $act = $venc = $per = 0;
        foreach ($this->filas as $p) {
            if ($p['lector_id'] !== $lectorId) continue;
            if ($p['estado'] === 'activo') { $act++; if ($p['fecha_vencimiento'] < $hoy) $venc++; }
            if ($p['estado'] === 'perdido') $per++;
        }
        return new SituacionLector($act, $venc, $per);
    }
    public function lectorTieneMaterialActivo(int $lectorId, int $materialId): bool
    {
        foreach ($this->filas as $p) if ($p['lector_id'] === $lectorId && $p['material_id'] === $materialId && $p['estado'] === 'activo') return true;
        return false;
    }
    public function crear(int $materialId, int $lectorId, string $fechaPrestamoSql, string $fechaVencimiento, int $registradoPor, bool $avisoUnicoEjemplar, ?string $observacion): int
    {
        $id = $this->nextId++;
        $this->filas[$id] = [
            'id' => $id, 'material_id' => $materialId, 'lector_id' => $lectorId, 'fecha_prestamo' => $fechaPrestamoSql,
            'fecha_vencimiento' => $fechaVencimiento, 'registrado_por' => $registradoPor, 'estado' => EstadoPrestamo::Activo->value,
            'fecha_devolucion' => null, 'recibido_por' => null, 'condicion_devolucion' => null,
            'fecha_reposicion' => null, 'reposicion_por' => null, 'aviso_unico_ejemplar' => $avisoUnicoEjemplar ? 1 : 0,
            'renovaciones' => 0, 'observacion' => $observacion,
        ];
        if (isset($this->materiales->filas[$materialId])) $this->materiales->filas[$materialId]['prestados']++;
        return $id;
    }
    public function marcarPerdido(int $id, string $fechaDevolucionSql, int $recibidoPor, ?string $observacion): void
    {
        $this->filas[$id]['estado'] = 'perdido';
        $this->filas[$id]['fecha_devolucion'] = $fechaDevolucionSql;
        $this->filas[$id]['recibido_por'] = $recibidoPor;
        $this->filas[$id]['observacion'] = $observacion;
        $this->materiales->filas[$this->filas[$id]['material_id']]['prestados']--;
    }
    public function marcarDevuelto(int $id, string $fechaDevolucionSql, int $recibidoPor, string $condicion, ?string $observacion): void
    {
        $this->filas[$id]['estado'] = 'devuelto';
        $this->filas[$id]['fecha_devolucion'] = $fechaDevolucionSql;
        $this->filas[$id]['recibido_por'] = $recibidoPor;
        $this->filas[$id]['condicion_devolucion'] = $condicion;
        $this->filas[$id]['observacion'] = $observacion;
        $this->materiales->filas[$this->filas[$id]['material_id']]['prestados']--;
    }
    public function actualizarVencimientoPorRenovacion(int $id, string $fechaNueva): void
    {
        $this->filas[$id]['fecha_vencimiento'] = $fechaNueva;
        $this->filas[$id]['renovaciones']++;
    }
    public function marcarRepuesto(int $id, string $fechaReposicionSql, int $reposicionPor): void
    {
        $this->filas[$id]['estado'] = 'repuesto';
        $this->filas[$id]['fecha_reposicion'] = $fechaReposicionSql;
        $this->filas[$id]['reposicion_por'] = $reposicionPor;
    }
    public function listarPaginado(string $filtro, string $texto, int $diasAlerta, string $hoy, int $offset, int $limite): array
    {
        $out = [];
        foreach ($this->filas as $id => $p) {
            if ($filtro === 'activos' && $p['estado'] !== 'activo') continue;
            if ($filtro === 'perdidos' && $p['estado'] !== 'perdido') continue;
            if ($filtro === 'vencidos' && !($p['estado'] === 'activo' && $p['fecha_vencimiento'] < $hoy)) continue;
            $out[] = $this->buscarDetallePorId($id);
        }
        return ['total' => count($out), 'items' => array_slice($out, $offset, $limite)];
    }
    public function listarActivosYPerdidosPorMaterial(int $materialId): array
    {
        $out = [];
        foreach ($this->filas as $id => $p) if ($p['material_id'] === $materialId && in_array($p['estado'], ['activo', 'perdido'], true)) $out[] = $this->buscarDetallePorId($id);
        return $out;
    }
}

final class InMemoryRenovacionRepository implements RenovacionRepositoryInterface
{
    /** @var list<Renovacion> */
    public array $renovaciones = [];
    public function registrar(int $prestamoId, string $fechaAnterior, string $fechaNueva, string $justificacion, int $autorizadoPor): void
    {
        $this->renovaciones[] = new Renovacion(count($this->renovaciones) + 1, $prestamoId, $fechaAnterior, $fechaNueva, $justificacion, $autorizadoPor, '2026-12-15 10:00:00', 'Bibliotecaria');
    }
    public function listarPorPrestamo(int $prestamoId): array
    {
        return array_values(array_filter($this->renovaciones, static fn(Renovacion $r): bool => $r->prestamoId === $prestamoId));
    }
}

final class InMemoryConsultasReadRepository implements ConsultasReadRepositoryInterface
{
    public function contarAlertasTotales(int $diasAnticipacion, string $hoy): int { return 3; }
    public function obtenerAlertas(int $diasAnticipacion, string $hoy): array { return ['vencidos' => [['id' => 1]], 'proximos' => [['id' => 2]], 'pendientes' => [['id' => 1]]]; }
    public function listarHistorialGeneral(string $texto, string $estado, string $desde, string $hasta, int $offset, int $limite): array { return ['total' => 1, 'items' => [['id' => 1, 'estado' => $estado ?: 'devuelto']]]; }
    public function obtenerMisPrestamos(int $lectorId, int $offset, int $limite): array { return ['activos' => [['id' => 1, 'estado' => 'activo', 'anio_anual' => null]], 'total_historial' => 1, 'historial' => [['id' => 2, 'estado' => 'devuelto']]]; }
    public function obtenerResumenPanelLector(int $lectorId): array { return ['lecturas' => [], 'seleccion' => []]; }
    public function obtenerResumenPanelPersonal(int $anioActual): array { return ['inventario' => ['titulos' => 5, 'ejemplares' => 10, 'disponibles' => 8, 'prestados' => 2], 'seguimiento' => [], 'escasos' => [], 'meses' => [], 'devoluciones' => [], 'areas' => []]; }
    public function generarDatosReporte(string $tipo, string $desde, string $hasta, int $mes, int $anio, string $hoy, string $ahoraSql): array
    {
        return ['titulo' => 'Reporte ' . $tipo, 'periodo' => "$desde..$hasta", 'columnas' => ['Col1', 'Col2'], 'filas' => [['A', 1]]];
    }
}

final class InMemoryAnualesRepository implements AnualesRepositoryInterface
{
    /** @var array<string, array{clave: string, nombre: string, activo: int}> */
    public array $asignaturas = [
        'matematica'   => ['clave' => 'matematica', 'nombre' => 'Matemática', 'activo' => 1],
        'comunicacion' => ['clave' => 'comunicacion', 'nombre' => 'Comunicación', 'activo' => 1],
    ];
    /** @var array<int, array<string, mixed>> */
    public array $asignaciones = [];
    /** @var array<int, array<string, mixed>> */
    public array $prestamosAnuales = [];
    public string $cierre = '2026-12-18';
    private int $nextAsigId = 1;

    public function __construct(
        private InMemoryUsuarioRepository $usuarios,
        private InMemoryMaterialRepository $materiales,
        private InMemoryPrestamoRepository $prestamos,
    ) {}

    public function listarAsignaturas(bool $soloActivas = false): array
    {
        return array_values(array_filter($this->asignaturas, static fn(array $a): bool => !$soloActivas || $a['activo'] === 1));
    }
    public function agregarAsignatura(string $clave, string $nombre): bool
    {
        foreach ($this->asignaturas as $a) if (mb_strtolower($a['nombre']) === mb_strtolower($nombre)) return false;
        $this->asignaturas[$clave] = ['clave' => $clave, 'nombre' => $nombre, 'activo' => 1];
        return true;
    }
    public function cambiarEstadoAsignatura(string $clave, bool $activo): void
    {
        if (isset($this->asignaturas[$clave])) $this->asignaturas[$clave]['activo'] = $activo ? 1 : 0;
    }
    public function listarTextosAnuales(): array { return array_values($this->materiales->filas); }
    public function listarTextosPorArea(string $area): array
    {
        return array_values(array_filter($this->materiales->filas, static fn(array $m): bool => $m['area'] === $area && $m['activo'] === 1));
    }
    public function obtenerCierreBloqueado(): string { return $this->cierre; }
    public function asignarTextoAnual(int $lectorId, int $anio, string $claveAsignatura, int $materialId, string $fechaLimite, ?string $observacion, int $asignadoPor): bool
    {
        if (!isset($this->asignaturas[$claveAsignatura]) || $this->asignaturas[$claveAsignatura]['activo'] !== 1) return false;
        foreach ($this->asignaciones as $x) {
            if ($x['lector_id'] === $lectorId && $x['anio'] === $anio && $x['asignatura'] === $claveAsignatura) return false;
        }
        $id = $this->nextAsigId++;
        $this->asignaciones[$id] = [
            'id' => $id, 'lector_id' => $lectorId, 'anio' => $anio, 'asignatura' => $claveAsignatura,
            'material_id' => $materialId, 'fecha_limite' => $fechaLimite, 'observacion' => $observacion, 'asignado_por' => $asignadoPor,
        ];
        return true;
    }
    public function buscarAsignacionDetalle(int $id, bool $forUpdate = false): ?array
    {
        if (!isset($this->asignaciones[$id])) return null;
        $x = $this->asignaciones[$id];
        $u = $this->usuarios->buscarPorId($x['lector_id']);
        $m = $this->materiales->buscarPorId($x['material_id']);
        return $x + [
            'titulo' => $m?->titulo ?? '', 'dni' => $u?->dni() ?? '', 'nombres' => $u?->nombres() ?? '',
            'apellidos' => $u?->apellidos() ?? '', 'grado' => $u?->grado(), 'seccion' => $u?->seccion(),
            'lector_activo' => $u?->estaActivo() ? 1 : 0, 'rol' => $u?->rol()->value ?? '', 'tipo_lector' => $u?->tipoLector()?->value ?? '',
        ];
    }
    public function existePrestamoAnual(int $lectorId, int $anio, string $asignatura): bool
    {
        foreach ($this->prestamosAnuales as $pa) {
            if ($pa['lector_id'] === $lectorId && $pa['anio'] === $anio && $pa['asignatura'] === $asignatura) return true;
        }
        return false;
    }
    public function registrarPrestamoAnual(int $prestamoId, int $lectorId, int $anio, string $asignatura, string $dni, string $nombres, string $apellidos, ?string $grado, ?string $seccion): void
    {
        $this->prestamosAnuales[$prestamoId] = compact('prestamoId', 'lectorId', 'anio', 'asignatura', 'dni', 'nombres', 'apellidos', 'grado', 'seccion') + [
            'prestamo_id' => $prestamoId, 'lector_id' => $lectorId,
        ];
        if (isset($this->prestamos->filas[$prestamoId])) $this->prestamos->filas[$prestamoId]['anio_anual'] = $anio;
    }
    public function buscarPrestamoDeAsignacion(int $lectorId, int $anio, string $asignatura, bool $forUpdate = false): ?array
    {
        foreach ($this->prestamosAnuales as $pa) {
            if ($pa['lector_id'] === $lectorId && $pa['anio'] === $anio && $pa['asignatura'] === $asignatura) {
                return $this->prestamos->filas[$pa['prestamo_id']] ?? null;
            }
        }
        return null;
    }
    public function actualizarFechaLimiteAsignacion(int $asignacionId, string $fecha, ?int $prestamoId): void
    {
        $this->asignaciones[$asignacionId]['fecha_limite'] = $fecha;
        if ($prestamoId !== null && isset($this->prestamos->filas[$prestamoId])) {
            $this->prestamos->filas[$prestamoId]['fecha_vencimiento'] = $fecha;
        }
    }
    public function actualizarFechaDevolucionReal(int $prestamoId, string $fecha): void
    {
        if (isset($this->prestamos->filas[$prestamoId])) {
            $this->prestamos->filas[$prestamoId]['fecha_devolucion'] = $fecha . ' 00:00:00';
        }
    }
    public function propagarFechaLimiteGeneral(string $fechaLimite, int $anio): void
    {
        $this->cierre = $fechaLimite;
        foreach ($this->asignaciones as $id => $x) {
            if ($x['anio'] === $anio) {
                $pr = $this->buscarPrestamoDeAsignacion($x['lector_id'], $anio, $x['asignatura']);
                if ($pr === null || $pr['estado'] === 'activo') {
                    $this->actualizarFechaLimiteAsignacion($id, $fechaLimite, $pr !== null ? (int)$pr['id'] : null);
                }
            }
        }
    }
    public function listarSeguimientoPaginado(int $anio, string $texto, string $estado, string $hoy, int $offset, int $limite): array
    {
        $items = array_values(array_filter($this->asignaciones, static fn(array $x): bool => $x['anio'] === $anio));
        return ['total' => count($items), 'items' => array_slice($items, $offset, $limite)];
    }
    public function listarPendientesDeLector(int $lectorId): array
    {
        $out = [];
        foreach ($this->asignaciones as $x) {
            if ($x['lector_id'] === $lectorId && !$this->existePrestamoAnual($lectorId, $x['anio'], $x['asignatura'])) {
                $out[] = $x;
            }
        }
        return $out;
    }
}
