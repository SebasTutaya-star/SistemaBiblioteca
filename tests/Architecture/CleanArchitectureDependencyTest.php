<?php
declare(strict_types=1);

namespace Biblioteca\Tests\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * Verificación automatizada de la Regla de Dependencias (Clean Architecture)
 * e independencia total respecto al código procedural legado.
 */
final class CleanArchitectureDependencyTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 2);
    }

    public function testDomainNoTieneDependenciasHaciaCapasExternasNiInfraestructura(): void
    {
        $prohibidos = [
            'Biblioteca\\Application\\',
            'Biblioteca\\Infrastructure\\',
            'Biblioteca\\Presentation\\',
            'Biblioteca\\Bootstrap\\',
            '\\PDO',
            'use PDO',
            '$_GET',
            '$_POST',
            '$_SESSION',
            '$_SERVER',
            '$_FILES',
            '$GLOBALS',
        ];

        $archivos = $this->listarPhp($this->root . '/src/Domain');
        $this->assertNotEmpty($archivos, 'Debe existir código en src/Domain.');

        foreach ($archivos as $archivo) {
            $codigo = (string)file_get_contents($archivo);
            foreach ($prohibidos as $token) {
                $this->assertStringNotContainsString(
                    $token,
                    $codigo,
                    "Violación de Clean Architecture en {$archivo}: Domain no puede referenciar {$token}.",
                );
            }
        }
    }

    public function testApplicationNoDependeDeInfrastructureNiPresentationNiSuperglobales(): void
    {
        $prohibidos = [
            'Biblioteca\\Infrastructure\\',
            'Biblioteca\\Presentation\\',
            'Biblioteca\\Bootstrap\\',
            '\\PDO',
            'use PDO',
            '$_GET',
            '$_POST',
            '$_SESSION',
            '$_SERVER',
            '$_FILES',
            '$GLOBALS',
        ];

        $archivos = $this->listarPhp($this->root . '/src/Application');
        $this->assertNotEmpty($archivos, 'Debe existir código en src/Application.');

        foreach ($archivos as $archivo) {
            $codigo = (string)file_get_contents($archivo);
            foreach ($prohibidos as $token) {
                $this->assertStringNotContainsString(
                    $token,
                    $codigo,
                    "Violación de Clean Architecture en {$archivo}: Application no puede referenciar {$token}.",
                );
            }
        }
    }

    public function testPlantillasNoContienenSqlNiSuperglobales(): void
    {
        $archivos = $this->listarPhp($this->root . '/templates');
        $this->assertNotEmpty($archivos, 'Deben existir plantillas en templates/.');

        foreach ($archivos as $archivo) {
            $codigo = (string)file_get_contents($archivo);
            $this->assertDoesNotMatchRegularExpression(
                '/\b(SELECT\s+.+\s+FROM|INSERT\s+INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM)\b/i',
                $codigo,
                "La plantilla {$archivo} no debe contener consultas SQL.",
            );
            foreach (['$_GET', '$_POST', '$_SESSION', '$GLOBALS', '\\PDO'] as $token) {
                $this->assertStringNotContainsString($token, $codigo, "La plantilla {$archivo} no debe usar {$token}.");
            }
        }
    }

    public function testCodigoProceduralLegadoFueEliminadoPorCompleto(): void
    {
        $this->assertDirectoryDoesNotExist($this->root . '/public_html/app', 'public_html/app legado debe eliminarse para independencia total.');
        $this->assertDirectoryDoesNotExist($this->root . '/public_html/paginas', 'public_html/paginas legado debe eliminarse para independencia total.');
    }

    /** @return list<string> */
    private function listarPhp(string $dir): array
    {
        $out = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir));
        foreach ($it as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile() && $file->getExtension() === 'php') {
                $out[] = $file->getPathname();
            }
        }
        return $out;
    }
}
