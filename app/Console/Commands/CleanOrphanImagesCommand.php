<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Support\PostImages;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Borra imágenes subidas que ninguna publicación usa (p. ej. se subieron y el editor se cerró sin guardar).
 */
class CleanOrphanImagesCommand extends Command
{
    protected $signature = 'pingui:limpiar-imagenes {--horas=24 : Solo archivos más antiguos que esto} {--simular : Muestra qué borraría sin borrar}';

    protected $description = 'Elimina imágenes huérfanas de storage/app/public/posts';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $limit = now()->subHours((int) $this->option('horas'))->getTimestamp();

        $candidates = collect($disk->allFiles('posts'))
            ->filter(fn (string $path) => $disk->lastModified($path) < $limit)
            ->values()
            ->all();

        if ($this->option('simular')) {
            $orphans = array_filter($candidates, fn ($p) => ! Post::where('body', 'like', '%/storage/'.$p.'%')->exists());
            $this->table(['Se borraría'], array_map(fn ($p) => [$p], $orphans));

            return self::SUCCESS;
        }

        $deleted = PostImages::deleteUnused($candidates);
        $this->info(count($deleted).' imagen(es) huérfana(s) eliminada(s).');

        return self::SUCCESS;
    }
}
