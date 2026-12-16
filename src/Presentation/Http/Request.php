<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Http;

final class Request
{
    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $files
     * @param array<string, mixed> $server
     */
    public function __construct(
        private readonly array $query,
        private readonly array $post,
        private readonly array $files,
        private readonly array $server,
        private readonly string $rawBody = '',
    ) {
    }

    public static function desdeGlobales(): self
    {
        $raw = (string)@file_get_contents('php://input');
        return new self($_GET, $_POST, $_FILES, $_SERVER, $raw);
    }

    public function metodo(): string
    {
        return strtoupper((string)($this->server['REQUEST_METHOD'] ?? 'GET'));
    }

    public function esPost(): bool
    {
        return $this->metodo() === 'POST';
    }

    public function query(string $clave, string $defecto = ''): string
    {
        $v = $this->query[$clave] ?? $defecto;
        return is_string($v) ? trim($v) : $defecto;
    }

    public function post(string $clave, string $defecto = ''): string
    {
        $v = $this->post[$clave] ?? $defecto;
        return is_string($v) ? trim($v) : $defecto;
    }

    public function postCrudo(string $clave, string $defecto = ''): string
    {
        $v = $this->post[$clave] ?? $defecto;
        return is_string($v) ? $v : $defecto;
    }

    /** @return array<string, mixed> */
    public function jsonBody(): array
    {
        if ($this->rawBody === '') {
            return $this->post;
        }
        $dec = json_decode($this->rawBody, true);
        return is_array($dec) ? $dec : [];
    }

    /** @return array<string, mixed>|null */
    public function archivo(string $clave): ?array
    {
        $f = $this->files[$clave] ?? null;
        return is_array($f) ? $f : null;
    }

    public function pathInfo(): string
    {
        $path = (string)($this->server['PATH_INFO'] ?? '');
        if ($path === '') {
            $uri = (string)parse_url((string)($this->server['REQUEST_URI'] ?? ''), PHP_URL_PATH);
            $script = (string)($this->server['SCRIPT_NAME'] ?? '');
            if ($script !== '' && str_starts_with($uri, $script)) {
                $path = substr($uri, strlen($script));
            } elseif (isset($this->query['r']) && is_string($this->query['r'])) {
                $path = $this->query['r'];
            }
        }
        return '/' . trim($path, '/');
    }

    public function header(string $nombre): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $nombre));
        return (string)($this->server[$key] ?? '');
    }

    public function esHttps(): bool
    {
        return (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off')
            || (($this->server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }

    /** @return array{0: int, 1: int, 2: int} [offset, limite, pagina] */
    public function paginacion(int $porPagina = 25): array
    {
        $pag = max(1, (int)$this->query('pag', '1'));
        return [($pag - 1) * $porPagina, $porPagina, $pag];
    }
}
