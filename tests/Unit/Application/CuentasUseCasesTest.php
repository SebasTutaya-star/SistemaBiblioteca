<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Application;

use Biblioteca\Application\Cuentas\ActualizarPerfil;
use Biblioteca\Application\Cuentas\CambiarClave;
use Biblioteca\Application\Cuentas\CerrarSesion;
use Biblioteca\Application\Cuentas\IniciarSesion;
use Biblioteca\Application\Cuentas\RestablecerClave;
use Biblioteca\Application\Cuentas\SolicitarRecuperacionClave;
use Biblioteca\Domain\Shared\Exception\AuthorizationException;
use Biblioteca\Domain\Shared\Exception\NotFoundException;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Tests\Unit\Support\FakeMailer;
use Biblioteca\Tests\Unit\Support\FakePasswordHasher;
use Biblioteca\Tests\Unit\Support\FakeTokenGenerator;
use Biblioteca\Tests\Unit\Support\FixedClock;
use Biblioteca\Tests\Unit\Support\InMemoryRecuperacionRepository;
use Biblioteca\Tests\Unit\Support\InMemoryUsuarioRepository;
use PHPUnit\Framework\TestCase;

final class CuentasUseCasesTest extends TestCase
{
    public function testIniciarSesionExitoBloqueoYCuentaInactiva(): void
    {
        $repo = new InMemoryUsuarioRepository();
        $id = $repo->agregar(['correo' => 'biblio@sanjuan.edu.pe', 'clave_hash' => 'hash:Biblio2026', 'rol' => 'bibliotecaria']);
        $idInactivo = $repo->agregar(['correo' => 'inactivo@sanjuan.edu.pe', 'clave_hash' => 'hash:Biblio2026', 'activo' => 0]);

        $hasher = new FakePasswordHasher();
        $clock = new FixedClock();
        $uc = new IniciarSesion($repo, $hasher, $clock);

        // Usuario inexistente
        $this->assertFalse($uc->ejecutar('noexiste@sanjuan.edu.pe', 'x')['ok']);

        // 5 intentos fallidos bloquean la cuenta
        for ($i = 0; $i < 5; $i++) {
            $res = $uc->ejecutar('biblio@sanjuan.edu.pe', 'mal');
            $this->assertFalse($res['ok']);
        }
        $bloqueado = $uc->ejecutar('biblio@sanjuan.edu.pe', 'Biblio2026');
        $this->assertFalse($bloqueado['ok']);
        $this->assertStringContainsString('Demasiados intentos', (string)$bloqueado['error']);

        // Desbloqueamos y probamos acceso exitoso con rehash
        $repo->filas[$id]['bloqueado_hasta'] = null;
        $hasher->requiereRehash = true;
        $ok = $uc->ejecutar('BIBLIO@sanjuan.edu.pe', 'Biblio2026');
        $this->assertTrue($ok['ok']);
        $this->assertSame($id, $ok['usuario']?->id());

        // Cuenta inactiva
        $inac = $uc->ejecutar('inactivo@sanjuan.edu.pe', 'Biblio2026');
        $this->assertFalse($inac['ok']);
        $this->assertStringContainsString('desactivada', (string)$inac['error']);
    }

    public function testCerrarSesionYCambiarClave(): void
    {
        $cerrada = false;
        (new CerrarSesion())->ejecutar(static function () use (&$cerrada): void {
            $cerrada = true;
        });
        $this->assertTrue($cerrada);

        $repo = new InMemoryUsuarioRepository();
        $id = $repo->agregar(['dni' => '74561230', 'clave_hash' => 'hash:Actual123', 'debe_cambiar_clave' => 1]);
        $u = $repo->buscarPorId($id);
        $uc = new CambiarClave($repo, new FakePasswordHasher());

        $uc->ejecutar($u, 'Actual123', 'NuevaClave9', 'NuevaClave9');
        $this->assertSame('hash:NuevaClave9', $repo->filas[$id]['clave_hash']);
        $this->assertSame(0, $repo->filas[$id]['debe_cambiar_clave']);

        $this->expectException(ValidationException::class);
        $uc->ejecutar($u, 'Incorrecta', 'OtraClave9', 'OtraClave9');
    }

    public function testActualizarPerfilPersonalYLectorRechazado(): void
    {
        $repo = new InMemoryUsuarioRepository();
        $idBib = $repo->agregar(['dni' => '70000001', 'rol' => 'bibliotecaria', 'debe_cambiar_clave' => 0]);
        $idLec = $repo->agregar(['dni' => '74561230', 'rol' => 'lector', 'debe_cambiar_clave' => 0]);

        $uc = new ActualizarPerfil($repo, true);
        $uc->ejecutar($repo->buscarPorId($idBib), '70000099', 'Carmen', 'Rojas');
        $this->assertSame('70000099', $repo->filas[$idBib]['dni']);

        $this->expectException(AuthorizationException::class);
        $uc->ejecutar($repo->buscarPorId($idLec), '74561239', 'Lucia', 'Tito');
    }

    public function testRecuperacionYRestablecimientoDeClave(): void
    {
        $repo = new InMemoryUsuarioRepository();
        $id = $repo->agregar(['dni' => '74561230', 'correo' => 'lucia@iesanjuan.edu.pe', 'activo' => 1]);
        $tokensRepo = new InMemoryRecuperacionRepository($repo);
        $gen = new FakeTokenGenerator();
        $mailer = new FakeMailer();
        $clock = new FixedClock();

        $solicitar = new SolicitarRecuperacionClave($repo, $tokensRepo, $gen, $mailer, $clock, 'https://biblioteca.iesanjuan.edu.pe');
        $this->assertTrue($solicitar->ejecutar('lucia@iesanjuan.edu.pe', 0));
        $this->assertCount(1, $mailer->enviados);
        // Rate limit (<60s)
        $this->assertFalse($solicitar->ejecutar('lucia@iesanjuan.edu.pe', $clock->ahora()->getTimestamp() - 10));

        // Extraemos token del correo enviado
        preg_match('/token=([a-f0-9]{64})/', $mailer->enviados[0]['cuerpo'], $m);
        $tokenPlano = $m[1];

        $restablecer = new RestablecerClave($tokensRepo, $repo, $gen, new FakePasswordHasher(), $clock);
        $restablecer->ejecutar($tokenPlano, 'NuevaSegura2026', 'NuevaSegura2026');
        $this->assertSame('hash:NuevaSegura2026', $repo->filas[$id]['clave_hash']);

        // Reutilizar el mismo token debe fallar
        $this->expectException(NotFoundException::class);
        $restablecer->ejecutar($tokenPlano, 'OtraClave2026', 'OtraClave2026');
    }
}
