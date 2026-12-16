<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Unit\Domain;

use Biblioteca\Domain\Catalogo\Entity\Material;
use Biblioteca\Domain\Catalogo\Enum\AccionEstadoMaterial;
use Biblioteca\Domain\Catalogo\Policy\GeneradorCodigoSugerido;
use Biblioteca\Domain\Catalogo\Policy\PoliticaStockMaterial;
use Biblioteca\Domain\Catalogo\Policy\ValidadorCodigoMaterial;
use PHPUnit\Framework\TestCase;

final class CatalogoPoliciesTest extends TestCase
{
    public function testValidadorCodigoMaterial(): void
    {
        $this->assertNotNull(ValidadorCodigoMaterial::validar(''));
        $this->assertNotNull(ValidadorCodigoMaterial::validar(str_repeat('A', 41)));
        $this->assertNotNull(ValidadorCodigoMaterial::validar('INV@2026'));
        $this->assertNull(ValidadorCodigoMaterial::validar('INV-2026-001'));
        $this->assertNotNull(ValidadorCodigoMaterial::validar('ABC', '^INV-\d{4}-\d{3}$'));
        $this->assertNull(ValidadorCodigoMaterial::validar('INV-2026-001', '^INV-\d{4}-\d{3}$'));
        $this->assertTrue(ValidadorCodigoMaterial::esPatronRegexValido('^INV-\d+$'));
        $this->assertFalse(ValidadorCodigoMaterial::esPatronRegexValido('[unclosed'));
    }

    public function testGeneradorCodigoSugeridoEvitaColisiones(): void
    {
        $existentes = ['COM-RIO-1958' => true, 'COM-RIO-1958-2' => true];
        $codigo = GeneradorCodigoSugerido::sugerir(
            'Comunicación',
            'Los ríos profundos',
            1958,
            static fn(string $c): bool => isset($existentes[$c]),
        );
        $this->assertSame('COM-RIO-1958-3', $codigo);
    }

    public function testPoliticaStockMaterialYDisponibles(): void
    {
        $m = Material::desdeFila([
            'id' => 1, 'codigo' => 'INV-1', 'titulo' => 'Obra', 'cantidad_total' => 5,
            'cantidad_deteriorada' => 1, 'cantidad_perdida' => 1, 'prestados' => 1, 'activo' => 1,
        ]);
        $this->assertSame(2, $m->disponibles());
        $this->assertSame(3, $m->minimoTotalPermitido());

        $this->assertNotNull(PoliticaStockMaterial::validarCambioCantidadTotal($m, 2));
        $this->assertNull(PoliticaStockMaterial::validarCambioCantidadTotal($m, 3));

        $this->assertNotNull(PoliticaStockMaterial::validarAccionEstado($m, AccionEstadoMaterial::Inactivar, 0, ''));
        $this->assertNull(PoliticaStockMaterial::validarAccionEstado($m, AccionEstadoMaterial::Inactivar, 0, 'Obsoleto'));
        $this->assertNotNull(PoliticaStockMaterial::validarAccionEstado($m, AccionEstadoMaterial::Deterioro, 3, ''));
        $this->assertNull(PoliticaStockMaterial::validarAccionEstado($m, AccionEstadoMaterial::Deterioro, 2, ''));
        $this->assertNotNull(PoliticaStockMaterial::validarAccionEstado($m, AccionEstadoMaterial::Reparado, 2, ''));
        $this->assertNull(PoliticaStockMaterial::validarAccionEstado($m, AccionEstadoMaterial::Baja, 1, ''));
        $this->assertNotNull(PoliticaStockMaterial::validarAccionEstado($m, AccionEstadoMaterial::Reposicion, 2, ''));

        $unEjemplar = Material::desdeFila(['id' => 2, 'codigo' => 'INV-2', 'titulo' => 'Unico', 'cantidad_total' => 1, 'cantidad_deteriorada' => 1, 'cantidad_perdida' => 0, 'prestados' => 0, 'activo' => 1]);
        $this->assertNotNull(PoliticaStockMaterial::validarAccionEstado($unEjemplar, AccionEstadoMaterial::Baja, 1, ''));
    }
}
