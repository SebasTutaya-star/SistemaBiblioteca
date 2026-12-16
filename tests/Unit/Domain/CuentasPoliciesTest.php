<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Domain;

use Biblioteca\Domain\Cuentas\Policy\PoliticaBloqueoAcceso;
use Biblioteca\Domain\Cuentas\Policy\PoliticaContrasena;
use PHPUnit\Framework\TestCase;

final class CuentasPoliciesTest extends TestCase
{
    public function testPoliticaContrasenaRechazaDebilesYCoincidenciaConDni(): void
    {
        $this->assertNotNull(PoliticaContrasena::validar('Abc123', 'Abc123'));
        $this->assertNotNull(PoliticaContrasena::validar('SoloLetras', 'SoloLetras'));
        $this->assertNotNull(PoliticaContrasena::validar('12345678', '12345678'));
        $this->assertNotNull(PoliticaContrasena::validar('Abc12345', 'Abc12345', 'Abc12345'));
        $this->assertNotNull(PoliticaContrasena::validar('Clave2026', 'Otra2026'));
        $this->assertNull(PoliticaContrasena::validar('Biblioteca2026', 'Biblioteca2026', '74561230'));
    }

    public function testPoliticaBloqueoAlQuintoIntentoFallido(): void
    {
        $ahora = new \DateTimeImmutable('2026-12-15 10:00:00');
        $this->assertFalse(PoliticaBloqueoAcceso::estaBloqueado(null, $ahora));
        $this->assertFalse(PoliticaBloqueoAcceso::estaBloqueado('2026-12-15 09:59:59', $ahora));
        $this->assertTrue(PoliticaBloqueoAcceso::estaBloqueado('2026-12-15 10:05:00', $ahora));

        $cuarto = PoliticaBloqueoAcceso::registrarFallo(3, $ahora);
        $this->assertSame(4, $cuarto['intentos']);
        $this->assertNull($cuarto['bloqueado_hasta']);

        $quinto = PoliticaBloqueoAcceso::registrarFallo(4, $ahora);
        $this->assertSame(0, $quinto['intentos']);
        $this->assertSame('2026-12-15 10:10:00', $quinto['bloqueado_hasta']);
    }
}
