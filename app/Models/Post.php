<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use App\Support\PostImages;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    // body_text, reading_minutes y user_id se calculan/asignan en el servidor.
    protected $fillable = ['topic_id', 'title', 'slug', 'excerpt', 'body', 'published_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'topic_id' => 'integer'];
    }

    protected static function booted(): void
    {
        // Pase lo que pase (formulario, seeder, tinker), el HTML se guarda saneado.
        static::saving(function (Post $post) {
            if ($post->isDirty('body')) {
                $post->body = HtmlSanitizer::clean((string) $post->body);
                $post->body_text = HtmlSanitizer::toPlainText($post->body);
                $words = str_word_count($post->body_text);
                $post->reading_minutes = max(1, (int) ceil($words / 200));
            }
            if (blank($post->excerpt)) {
                $post->excerpt = Str::limit((string) $post->body_text, 220);
            }
        });

        // Imágenes quitadas del texto: se borran del disco si ninguna otra publicación las usa.
        static::updated(function (Post $post) {
            if ($post->wasChanged('body')) {
                $removed = array_diff(
                    PostImages::pathsIn($post->getOriginal('body')),
                    PostImages::pathsIn($post->body),
                );
                PostImages::deleteUnused(array_values($removed));
            }
        });

        // Publicación eliminada: se van también sus imágenes.
        static::deleted(function (Post $post) {
            PostImages::deleteUnused(PostImages::pathsIn($post->body), $post->id);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now());
    }

    /** Búsqueda segura: los comodines de LIKE del usuario se escapan. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], Str::limit($term, 100, '')).'%';

        // En PostgreSQL LIKE distingue mayúsculas; ILIKE no.
        $operator = $query->getConnection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

        return $query->where(function (Builder $q) use ($like, $operator) {
            $q->whereRaw("title {$operator} ? ESCAPE '!'", [$like])
                ->orWhereRaw("body_text {$operator} ? ESCAPE '!'", [$like]);
        });
    }
}
