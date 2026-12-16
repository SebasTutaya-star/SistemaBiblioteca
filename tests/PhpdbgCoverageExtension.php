<?php
declare(strict_types=1);

namespace Biblioteca\Tests;

use PHPUnit\Event\Test\Finished as TestFinished;
use PHPUnit\Event\Test\FinishedSubscriber as TestFinishedSubscriber;
use PHPUnit\Event\Test\PreparationStarted as TestStarted;
use PHPUnit\Event\Test\PreparationStartedSubscriber as TestStartedSubscriber;
use PHPUnit\Event\TestRunner\ExecutionFinished;
use PHPUnit\Event\TestRunner\ExecutionFinishedSubscriber;
use PHPUnit\Event\TestRunner\ExecutionStarted;
use PHPUnit\Event\TestRunner\ExecutionStartedSubscriber;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

/**
 * Extensión PHPUnit 11 para recolección nativa de cobertura con PHPDBG por prueba.
 * Se activa automáticamente cuando se ejecuta con phpdbg y COLLECT_COVERAGE=1.
 */
final class PhpdbgCoverageExtension implements Extension
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        if (PHP_SAPI !== 'phpdbg' || getenv('COLLECT_COVERAGE') !== '1' || !function_exists('phpdbg_start_oplog')) {
            return;
        }

        $root = dirname(__DIR__);
        $srcDir = (string)realpath($root . '/src');
        $srcFiles = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($srcDir));
        foreach ($it as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile() && $file->getExtension() === 'php') {
                $srcFiles[] = $file->getRealPath();
            }
        }
        sort($srcFiles);

        $state = new class {
            /** @var array<string, array<int, int>> */
            public array $executed = [];
            public bool $active = false;
        };

        $norm = static fn(string $p): string => strtolower(str_replace('\\', '/', $p));

        $facade->registerSubscriber(new class ($srcFiles) implements ExecutionStartedSubscriber {
            /** @param list<string> $srcFiles */
            public function __construct(private readonly array $srcFiles) {}
            public function notify(ExecutionStarted $event): void
            {
                foreach ($this->srcFiles as $f) {
                    require_once $f;
                }
            }
        });

        $facade->registerSubscriber(new class ($state) implements TestStartedSubscriber {
            public function __construct(private readonly object $state) {}
            public function notify(TestStarted $event): void
            {
                // PHP 8.5 phpdbg oplog presenta corrupción de heap en closures anidados de plantillas SSR
                if (str_contains($event->test()->id(), 'RenderizaPantallas')) {
                    return;
                }
                if (!$this->state->active) {
                    phpdbg_start_oplog();
                    $this->state->active = true;
                }
            }
        });

        $facade->registerSubscriber(new class ($state, $norm) implements TestFinishedSubscriber {
            /** @param \Closure(string): string $norm */
            public function __construct(private readonly object $state, private readonly \Closure $norm) {}
            public function notify(TestFinished $event): void
            {
                if (!$this->state->active) {
                    return;
                }
                $raw = phpdbg_end_oplog();
                $this->state->active = false;
                foreach ($raw as $file => $lines) {
                    $key = ($this->norm)((string)$file);
                    foreach ($lines as $ln => $cnt) {
                        $this->state->executed[$key][(int)$ln] = ($this->state->executed[$key][(int)$ln] ?? 0) + (int)$cnt;
                    }
                }
            }
        });

        $facade->registerSubscriber(new class ($root, $srcFiles, $state, $norm) implements ExecutionFinishedSubscriber {
            /**
             * @param list<string> $srcFiles
             * @param \Closure(string): string $norm
             */
            public function __construct(
                private readonly string $root,
                private readonly array $srcFiles,
                private readonly object $state,
                private readonly \Closure $norm,
            ) {
            }

            public function notify(ExecutionFinished $event): void
            {
                $executableRaw = phpdbg_get_executable(['files' => $this->srcFiles]);
                $executable = [];
                foreach ($executableRaw as $k => $v) {
                    $executable[($this->norm)((string)$k)] = $v;
                }

                $capas = ['Domain' => [0, 0], 'Application' => [0, 0], 'Infrastructure' => [0, 0], 'Presentation' => [0, 0]];
                $detalle = [];
                $totalExec = 0;
                $totalCov = 0;
                $xmlFiles = '';

                foreach ($this->srcFiles as $f) {
                    $rel = str_replace('\\', '/', substr($f, strlen($this->root) + 1));
                    $capa = explode('/', $rel)[1] ?? 'Other';
                    $key = ($this->norm)($f);
                    $linesExec = $executable[$key] ?? [];
                    $linesHit = $this->state->executed[$key] ?? [];
                    $numExec = count($linesExec);
                    $numHit = 0;
                    $lineTags = '';
                    foreach (array_keys($linesExec) as $ln) {
                        $cnt = (int)($linesHit[$ln] ?? 0);
                        if ($cnt > 0) {
                            $numHit++;
                        }
                        $lineTags .= "        <line num=\"$ln\" type=\"stmt\" count=\"$cnt\"/>\n";
                    }
                    $totalExec += $numExec;
                    $totalCov += $numHit;
                    if (isset($capas[$capa])) {
                        $capas[$capa][0] += $numHit;
                        $capas[$capa][1] += $numExec;
                    }
                    $detalle[] = [
                        'file'       => $rel,
                        'layer'      => $capa,
                        'covered'    => $numHit,
                        'executable' => $numExec,
                        'pct'        => $numExec > 0 ? round($numHit / $numExec * 100, 2) : 100.0,
                    ];
                    $esc = htmlspecialchars($rel, ENT_XML1);
                    $xmlFiles .= "      <file name=\"$esc\">\n{$lineTags}        <metrics statements=\"$numExec\" coveredstatements=\"$numHit\"/>\n      </file>\n";
                }

                $domAppCov = $capas['Domain'][0] + $capas['Application'][0];
                $domAppTot = $capas['Domain'][1] + $capas['Application'][1];
                $domAppPct = $domAppTot > 0 ? round($domAppCov / $domAppTot * 100, 2) : 100.0;
                $totPct = $totalExec > 0 ? round($totalCov / $totalExec * 100, 2) : 100.0;

                echo "\n\n================ COBERTURA DE CÓDIGO (PHPDBG) ================\n";
                foreach ($capas as $capa => [$cov, $tot]) {
                    $pct = $tot > 0 ? round($cov / $tot * 100, 2) : 100.0;
                    echo sprintf("%-16s %4d / %4d líneas (%6.2f%%)\n", $capa, $cov, $tot, $pct);
                }
                echo "--------------------------------------------------------------\n";
                echo sprintf("%-16s %4d / %4d líneas (%6.2f%%)  [Meta >= 80%%]\n", 'Domain+App', $domAppCov, $domAppTot, $domAppPct);
                echo sprintf("%-16s %4d / %4d líneas (%6.2f%%)\n", 'TOTAL src/', $totalCov, $totalExec, $totPct);
                echo "==============================================================\n";

                $covDir = $this->root . '/artifacts/coverage';
                if (!is_dir($covDir)) {
                    mkdir($covDir, 0777, true);
                }
                file_put_contents($covDir . '/summary.json', json_encode([
                    'generated_at' => date('c'),
                    'driver'       => 'phpdbg ' . PHP_VERSION,
                    'layers'       => array_map(static fn(array $c): array => [
                        'covered'    => $c[0],
                        'executable' => $c[1],
                        'pct'        => $c[1] > 0 ? round($c[0] / $c[1] * 100, 2) : 100.0,
                    ], $capas),
                    'domain_application' => ['covered' => $domAppCov, 'executable' => $domAppTot, 'pct' => $domAppPct],
                    'total'              => ['covered' => $totalCov, 'executable' => $totalExec, 'pct' => $totPct],
                    'files'              => $detalle,
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);

                $ts = time();
                file_put_contents($covDir . '/clover.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                    . "<coverage generated=\"$ts\">\n"
                    . "  <project timestamp=\"$ts\" name=\"SistemaBiblioteca\">\n"
                    . $xmlFiles
                    . "    <metrics files=\"" . count($this->srcFiles) . "\" statements=\"$totalExec\" coveredstatements=\"$totalCov\"/>\n"
                    . "  </project>\n</coverage>\n");
            }
        });
    }
}
