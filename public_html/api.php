<?php
declare(strict_types=1);

/**
 * Controlador frontal de la API REST JSON v1 + OpenAPI/Swagger UI.
 * Reutiliza los mismos Casos de Uso de Application (Clean Architecture).
 */
$raizProyecto = dirname(__DIR__);
header_remove('X-Powered-By');
require $raizProyecto . '/bootstrap/autoload.php';
require $raizProyecto . '/bootstrap/container.php';

use Biblioteca\Bootstrap\Container;
use Biblioteca\Presentation\Http\Request;
use Biblioteca\Presentation\Http\Response;

try {
    $container = new Container($raizProyecto, __DIR__);
    $request = Request::desdeGlobales();
    $container->session->iniciar($request->esHttps());
    $response = $container->apiRouter->despachar($request);
    $response->enviar();
} catch (\Throwable $e) {
    Response::json(['error' => 'Error interno del servicio.', 'detalle' => $e->getMessage()], 500)->enviar();
}
