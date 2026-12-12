<?php

namespace App\Support;

use App\Models\Post;
use Illuminate\Support\Facades\Storage;

/**
 * Gestiona los archivos de imagen que viven en storage/app/public/posts.
 */
final class PostImages
{
    /** Solo rutas generadas por la subida: posts/AAAA/MM/<40 caracteres>.<ext> */
    private const PATTERN = '#^posts/\d{4}/\d{2}/[A-Za-z0-9]{40}\.(jpe?g|png|gif|webp)$#';

    /**
     * Rutas (relativas al disco "public") de las imágenes propias usadas en un HTML.
     *
     * @return list<string>
     */
    public static function pathsIn(?string $html): array
    {
        if (! $html || ! preg_match_all('/<img\b[^>]*\bsrc\s*=\s*"([^"]+)"/i', $html, $matches)) {
            return [];
        }

        $paths = [];
        foreach ($matches[1] as $src) {
            $path = self::toDiskPath(html_entity_decode($src, ENT_QUOTES | ENT_HTML5));
            if ($path !== null) {
                $paths[] = $path;
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * Convierte "/storage/posts/..." (o una URL absoluta de este sitio) en "posts/...".
     */
    public static function toDiskPath(string $src): ?string
    {
        $host = parse_url($src, PHP_URL_HOST);
        if ($host !== null && ! in_array($host, self::ownHosts(), true)) {
            return null; // imagen externa: no es nuestra
        }

        $path = (string) parse_url($src, PHP_URL_PATH);
        if (! str_starts_with($path, '/storage/')) {
            return null;
        }

        $path = substr($path, strlen('/storage/'));

        return preg_match(self::PATTERN, $path) ? $path : null;
    }

    /**
     * Borra del disco las imágenes indicadas que ya no aparezcan en ninguna publicación.
     *
     * @param  list<string>  $paths
     * @return list<string> las rutas borradas
     */
    public static function deleteUnused(array $paths, ?int $ignorePostId = null): array
    {
        $deleted = [];
        foreach ($paths as $path) {
            if (! preg_match(self::PATTERN, $path)) {
                continue;
            }
            $stillUsed = Post::query()
                ->when($ignorePostId, fn ($q) => $q->whereKeyNot($ignorePostId))
                ->where('body', 'like', '%/storage/'.$path.'%')
                ->exists();

            if (! $stillUsed && Storage::disk('public')->delete($path)) {
                $deleted[] = $path;
            }
        }

        return $deleted;
    }

    /**
     * @return list<string>
     */
    private static function ownHosts(): array
    {
        return array_values(array_filter(array_unique([
            parse_url((string) config('app.url'), PHP_URL_HOST),
            request()?->getHost(),
            'localhost',
            '127.0.0.1',
        ])));
    }
}
