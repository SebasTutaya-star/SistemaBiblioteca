<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Domain;

use Biblioteca\Domain\Catalogo\Entity\Material;
use Biblioteca\Domain\Catalogo\Entity\TipoMaterial;
use Biblioteca\Domain\Circulacion\Policy\CalculadoraVencimiento;
use Biblioteca\Domain\Circulacion\Policy\PoliticaPrestamo;
use Biblioteca\Domain\Circulacion\Policy\PoliticaRenovacion;
use Biblioteca\Domain\Circulacion\ValueObject\SituacionLector;
use Biblioteca\Domain\Configuracion\ValueObject\ReglasPrestamoConfig;
use Biblioteca\Domain\Cuentas\Entity\Usuario;
use PHPUnit\Framework\TestCase;

final class CirculacionPoliciesTest extends TestCase
{
    public function testCalculadoraVencimiento(): void
    {
        $reglas = new ReglasPrestamoConfig(finPeriodoAcademico: '2026-12-20');
        $corto = new TipoMaterial(1, 'Lectura corta', 2, false);
        $escolar = new TipoMaterial(2, 'Texto escolar', 0, true);

        $this->assertSame('2026-12-17', CalculadoraVencimiento::sugerir($corto, $reglas, '2026-12-15'));
        $this->assertSame('2026-12-20', CalculadoraVencimiento::sugerir($escolar, $reglas, '2026-12-15'));
        $this->assertSame('2026-12-17', CalculadoraVencimiento::sugerir(null, $reglas, '2026-12-15'));
        $this->assertSame('2026-12-22', CalculadoraVencimiento::sugerirRenovacion('2026-12-10 09:00:00', '2026-12-16', '2026-12-15'));
    }

    public function testPoliticaPrestamoBloqueosYAdvertencias(): void
    {
        $reglas = new ReglasPrestamoConfig(maxPrestamosEstudiante: 2, maxPrestamosDocente: 0, bloquearConVencidos: true, bloquearConPerdidos: true);
        $estudiante = Usuario::desdeFila(['id' => 10, 'dni' => '74561230', 'nombres' => 'Lucia', 'apellidos' => 'Tito', 'correo' => 'l@s.pe', 'rol' => 'lector', 'tipo_lector' => 'estudiante', 'activo' => 1, 'debe_cambiar_clave' => 0]);
        $docente = Usuario::desdeFila(['id' => 11, 'dni' => '70112233', 'nombres' => 'Jorge', 'apellidos' => 'Ruiz', 'correo' => 'j@s.pe', 'rol' => 'lector', 'tipo_lector' => 'docente', 'activo' => 1, 'debe_cambiar_clave' => 0]);
        $materialUnico = Material::desdeFila(['id' => 1, 'codigo' => 'C-1', 'titulo' => 'El Principito', 'cantidad_total' => 1, 'cantidad_deteriorada' => 0, 'cantidad_perdida' => 0, 'prestados' => 0, 'activo' => 1]);

        // Caso válido con advertencia de único ejemplar + mismo material
        $res = PoliticaPrestamo::validar($estudiante, $materialUnico, '2026-12-18', '2026-12-15', $reglas, new SituacionLector(1, 0, 0), true);
        $this->assertFalse($res->tieneErrores());
        $this->assertTrue($res->requiereConfirmacion());
        $this->assertCount(2, $res->advertencias);

        // Bloqueo por cupo, vencido y perdido
        $resBloqueo = PoliticaPrestamo::validar($estudiante, $materialUnico, '2026-12-14', '2026-12-15', $reglas, new SituacionLector(2, 1, 1), false);
        $this->assertTrue($resBloqueo->tieneErrores());
        $this->assertGreaterThanOrEqual(4, count($resBloqueo->errores));

        // Docente sin límite (max = 0) puede superar 2 activos
        $resDoc = PoliticaPrestamo::validar($docente, $materialUnico, '2026-12-18', '2026-12-15', $reglas, new SituacionLector(5, 0, 0), false);
        $this->assertFalse($resDoc->tieneErrores());
    }

    public function testPoliticaRenovacion(): void
    {
        $this->assertNotNull(PoliticaRenovacion::validar('2026-12-16', 'invalida', 'Justificación larga', '2026-12-15'));
        $this->assertNotNull(PoliticaRenovacion::validar('2026-12-16', '2026-12-16', 'Justificación larga', '2026-12-15'));
        $this->assertNotNull(PoliticaRenovacion::validar('2026-12-16', '2026-12-18', 'abc', '2026-12-15'));
        $this->assertNull(PoliticaRenovacion::validar('2026-12-16', '2026-12-18', 'Requiere terminar lectura escolar', '2026-12-15'));
    }
}
