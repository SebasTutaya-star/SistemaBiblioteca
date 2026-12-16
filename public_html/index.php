<?php
declare(strict_types=1);

/**
 * Controlador frontal Web (Front Controller — Clean Architecture).
 * Toda la lógica reside en src/ (Domain, Application, Infrastructure, Presentation).
 */
$raizProyecto = dirname(__DIR__);
header_remove('X-Powered-By');
require $raizProyecto . '/bootstrap/autoload.php';
require $raizProyecto . '/bootstrap/container.php';

use Biblioteca\Bootstrap\Container;
use Biblioteca\Presentation\Http\Request;

try {
    $container = new Container($raizProyecto, __DIR__);
    $request = Request::desdeGlobales();
    $container->session->iniciar($request->esHttps());
    $response = $container->webRouter->despachar($request);
    $response->enviar();
} catch (\Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Error interno del sistema: ' . $e->getMessage();
}
