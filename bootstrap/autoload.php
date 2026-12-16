<?php
declare(strict_types=1);

/**
 * Autoloader PSR-4 propio y cero dependencias para producción (cPanel).
 * Resuelve Biblioteca\* -> src/* y Biblioteca\Tests\* -> tests/*.
 */
spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'Biblioteca\\Tests\\' => dirname(__DIR__) . '/tests/',
        'Biblioteca\\'        => dirname(__DIR__) . '/src/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (!str_starts_with($class, $prefix)) {
            continue;
        }
        $relative = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require $file;
        }
        return;
    }
});
