<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Config;

/**
 * Carga la configuración desde config/config.php (fuera de public_html)
 * con respaldo a public_html/config/config.php para compatibilidad con despliegues cPanel existentes.
 */
final class AppConfig
{
    /** @param array<string, mixed> $datos */
    public function __construct(
        private readonly array $datos,
        private readonly string $raizProyecto,
        private readonly string $raizPublica,
    ) {
    }

    public static function cargar(string $raizProyecto, string $raizPublica): self
    {
        $candidatos = [
            $raizProyecto . '/config/config.php',
            $raizPublica . '/config/config.php',
        ];
        foreach ($candidatos as $archivo) {
            if (is_file($archivo)) {
                $datos = require $archivo;
                if (!is_array($datos)) {
                    throw new \RuntimeException('El archivo de configuración debe retornar un arreglo PHP.');
                }
                return new self($datos, $raizProyecto, $raizPublica);
            }
        }
        throw new \RuntimeException(
            'Falta el archivo config/config.php. Copie config/config.example.php como config/config.php y complete los datos de la base de datos.'
        );
    }

    public function appNombre(): string
    {
        return (string)($this->datos['app_nombre'] ?? 'Biblioteca I.E.P. San Juan');
    }

    public function urlBase(): string
    {
        return rtrim((string)($this->datos['url_base'] ?? ''), '/');
    }

    public function debug(): bool
    {
        return !empty($this->datos['debug']);
    }

    public function zonaHoraria(): string
    {
        return (string)($this->datos['zona_horaria'] ?? 'America/Lima');
    }

    /** @return array{host: string, name: string, user: string, pass: string} */
    public function db(): array
    {
        $db = $this->datos['db'] ?? [];
        return [
            'host' => (string)($db['host'] ?? 'localhost'),
            'name' => (string)($db['name'] ?? ''),
            'user' => (string)($db['user'] ?? ''),
            'pass' => (string)($db['pass'] ?? ''),
        ];
    }

    public function correoRemitente(): string
    {
        return (string)($this->datos['correo_remitente'] ?? 'no-responder@localhost');
    }

    public function forzarCambioClaveInicial(): bool
    {
        return !empty($this->datos['forzar_cambio_clave_inicial']);
    }

    public function raizProyecto(): string
    {
        return $this->raizProyecto;
    }

    public function raizPublica(): string
    {
        return $this->raizPublica;
    }
}
