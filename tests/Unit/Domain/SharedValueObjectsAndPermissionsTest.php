<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Domain;

use Biblioteca\Domain\Configuracion\ValueObject\ReglasPrestamoConfig;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use Biblioteca\Domain\Shared\Exception\ValidationException;
use Biblioteca\Domain\Shared\Policy\PoliticaPermisos;
use Biblioteca\Domain\Shared\ValueObject\CorreoInstitucional;
use Biblioteca\Domain\Shared\ValueObject\Dni;
use Biblioteca\Domain\Shared\ValueObject\FechaCalendario;
use Biblioteca\Domain\Shared\ValueObject\TextoNormalizador;
use PHPUnit\Framework\TestCase;

final class SharedValueObjectsAndPermissionsTest extends TestCase
{
    public function testDniValidaYNormalizaDesdeExcel(): void
    {
        $dni = Dni::crear('74561230');
        $this->assertSame('74561230', (string)$dni);
        $this->assertSame('04561230', Dni::normalizarDesdeHoja('4561230'));
        $this->assertSame('74561230', Dni::normalizarDesdeHoja(' 74561230 '));

        $this->expectException(ValidationException::class);
        Dni::crear('1234');
    }

    public function testCorreoInstitucionalNormalizaYValida(): void
    {
        $c = CorreoInstitucional::crear('  Maria.Lopez@IESanJuan.edu.pe ');
        $this->assertSame('maria.lopez@iesanjuan.edu.pe', $c->valor());

        $this->expectException(ValidationException::class);
        CorreoInstitucional::crear('correo-invalido');
    }

    public function testFechaCalendario(): void
    {
        $this->assertTrue(FechaCalendario::esValida('2026-12-15'));
        $this->assertFalse(FechaCalendario::esValida('2026-02-30'));
        $this->assertFalse(FechaCalendario::esValida('15/12/2026'));
        $this->assertSame(5, FechaCalendario::diasEntre('2026-12-15', '2026-12-20'));
        $this->assertSame('2026-12-20', FechaCalendario::sumarDias('2026-12-15', 5));
    }

    public function testTextoNormalizador(): void
    {
        $this->assertSame('Comunicacion Ano Nandu', TextoNormalizador::sinTildes('Comunicación Año Ñandú'));
        $this->assertSame('COM-RIO 1958', TextoNormalizador::normalizarCodigo('  com-rio   1958 '));
        $this->assertSame('RIO', TextoNormalizador::abreviar('Los ríos profundos'));
        $this->assertSame('GEN', TextoNormalizador::abreviar('de la el'));
        $this->assertSame('anio', TextoNormalizador::normalizarEncabezado('Año'));
        $this->assertSame('cantidad', TextoNormalizador::normalizarEncabezado('Cantidad de ejemplares'));
    }

    public function testPoliticaPermisosRbacPorRol(): void
    {
        $admin = Usuario::desdeFila(['id' => 1, 'dni' => '00000000', 'nombres' => 'Admin', 'apellidos' => 'Sys', 'correo' => 'a@b.pe', 'rol' => 'admin', 'activo' => 1, 'debe_cambiar_clave' => 0]);
        $biblio = Usuario::desdeFila(['id' => 2, 'dni' => '70000001', 'nombres' => 'Bib', 'apellidos' => 'SJ', 'correo' => 'b@b.pe', 'rol' => 'bibliotecaria', 'activo' => 1, 'debe_cambiar_clave' => 0]);
        $aux = Usuario::desdeFila(['id' => 3, 'dni' => '70000002', 'nombres' => 'Aux', 'apellidos' => 'SJ', 'correo' => 'x@b.pe', 'rol' => 'auxiliar', 'activo' => 1, 'debe_cambiar_clave' => 0]);
        $lector = Usuario::desdeFila(['id' => 4, 'dni' => '74561230', 'nombres' => 'Est', 'apellidos' => 'SJ', 'correo' => 'e@b.pe', 'rol' => 'lector', 'tipo_lector' => 'estudiante', 'activo' => 1, 'debe_cambiar_clave' => 0]);

        $this->assertTrue(PoliticaPermisos::puede($admin, 'usuarios.gestionar'));
        $this->assertFalse(PoliticaPermisos::puede($admin, 'prestamos.gestionar'));
        $this->assertTrue(PoliticaPermisos::puede($biblio, 'reportes.generar'));
        $this->assertTrue(PoliticaPermisos::puede($biblio, 'prestamos.reglas'));
        $this->assertFalse(PoliticaPermisos::puede($aux, 'reportes.generar'));
        $this->assertTrue(PoliticaPermisos::puede($aux, 'prestamos.renovar'));
        $this->assertTrue(PoliticaPermisos::puede($lector, 'catalogo.consultar'));
        $this->assertTrue(PoliticaPermisos::puede($lector, 'historial.propio'));
        $this->assertFalse(PoliticaPermisos::puede($lector, 'catalogo.gestionar'));
        $this->assertFalse(PoliticaPermisos::puede(null, 'catalogo.consultar'));
        $this->assertTrue(PoliticaPermisos::puedeRol('bibliotecaria', 'catalogo.importar'));
        $this->assertSame('Bibliotecaria', PoliticaPermisos::etiquetaRol('bibliotecaria'));
    }

    public function testReglasPrestamoConfigDesdeMapa(): void
    {
        $reglas = ReglasPrestamoConfig::desdeMapa([
            'max_prestamos_estudiante' => '3',
            'max_prestamos_docente'    => '5',
            'bloquear_con_vencidos'    => '0',
            'bloquear_con_perdidos'    => '1',
            'dias_alerta_proximo'      => '4',
            'fin_periodo_academico'    => '2026-12-18',
            'patron_codigo'            => '^INV-\d+$',
            'periodo_actual'           => '2026',
        ]);
        $this->assertSame(3, $reglas->maxPrestamosEstudiante);
        $this->assertFalse($reglas->bloquearConVencidos);
        $this->assertSame('0', $reglas->aMapa()['bloquear_con_vencidos']);
    }
}
