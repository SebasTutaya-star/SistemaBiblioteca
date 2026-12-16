<?php
declare(strict_types=1);

namespace Biblioteca\Presentation\Http;

final class Response
{
    /** @param array<string, string> $headers */
    public function __construct(
        private readonly string $body,
        private readonly int $status = 200,
        private readonly array $headers = ['Content-Type' => 'text/html; charset=utf-8'],
    ) {
    }

    public static function html(string $contenido, int $status = 200): self
    {
        return new self($contenido, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    /** @param mixed $datos */
    public static function json(mixed $datos, int $status = 200): self
    {
        $body = (string)json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return new self($body, $status, [
            'Content-Type'  => 'application/json; charset=utf-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public static function redirect(string $ubicacion, int $status = 302): self
    {
        return new self('', $status, ['Location' => $ubicacion]);
    }

    public static function download(string $contenido, string $archivo, string $contentType): self
    {
        return new self($contenido, 200, [
            'Content-Type'        => $contentType,
            'Content-Disposition' => 'attachment; filename="' . $archivo . '"',
            'Content-Length'      => (string)strlen($contenido),
            'Cache-Control'       => 'no-store',
        ]);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function enviar(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $nombre => $valor) {
            header($nombre . ': ' . $valor);
        }
        echo $this->body;
    }
}
