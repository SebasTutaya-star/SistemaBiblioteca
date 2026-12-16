<?php
declare(strict_types=1);

namespace Biblioteca\Infrastructure\Media;

use Biblioteca\Application\Shared\Port\CatalogoFotosProviderInterface;

final class JsonCatalogoFotosProvider implements CatalogoFotosProviderInterface
{
    /** @var array<string, mixed>|null */
    private ?array $indice = null;

    public function __construct(private readonly string $raizPublica)
    {
    }

    public function fotosDeMaterial(string $codigo): array
    {
        if ($this->indice === null) {
            $ruta = $this->raizPublica . '/assets/catalogo/catalogo.json';
            $contenido = is_file($ruta) ? file_get_contents($ruta) : false;
            $decodificado = is_string($contenido) ? json_decode($contenido, true) : null;
            $this->indice = is_array($decodificado) ? $decodificado : [];
        }

        $registro = $this->indice[$codigo] ?? null;
        if (!is_array($registro) || !isset($registro['imagenes']) || !is_array($registro['imagenes'])) {
            return [];
        }

        $fotos = [];
        foreach ($registro['imagenes'] as $foto) {
            $src = (string)($foto['src'] ?? '');
            if (
                preg_match('~^assets/catalogo/INV-2026-\d{3}/[A-Za-z0-9_-]+\.webp$~D', $src) === 1
                && is_file($this->raizPublica . '/' . $src)
            ) {
                $fotos[] = [
                    'src'    => $src,
                    'width'  => (int)($foto['width'] ?? 400),
                    'height' => (int)($foto['height'] ?? 600),
                ];
            }
        }
        return $fotos;
    }
}
