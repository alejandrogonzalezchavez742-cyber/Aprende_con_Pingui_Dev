<?php

namespace App\Models;

use Database\Factories\TopicFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topic extends Model
{
    /** @use HasFactory<TopicFactory> */
    use HasFactory;

    protected $fillable = ['parent_id', 'name', 'slug', 'description', 'icon', 'position'];

    protected function casts(): array
    {
        return ['parent_id' => 'integer', 'position' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Topic::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Topic::class, 'parent_id')->orderBy('position')->orderBy('name');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id')->orderBy('position')->orderBy('name');
    }

    /**
     * Nombre del logo de Devicon si el icono es "devicon:<nombre>" y el archivo existe; si no, null.
     */
    public function deviconName(): ?string
    {
        return self::validDevicon($this->icon);
    }

    public static function validDevicon(?string $icon): ?string
    {
        if (! $icon || ! preg_match('/^devicon:([a-z0-9-]{1,50})$/', $icon, $m)) {
            return null;
        }

        return is_file(public_path("devicons/{$m[1]}.svg")) ? $m[1] : null;
    }

    public function isSubtopic(): bool
    {
        return $this->parent_id !== null;
    }

    /** IDs de este tema y de todos sus subtemas (para buscar dentro de un tema). */
    public function familyIds(): array
    {
        return [$this->id, ...$this->children()->pluck('id')->all()];
    }
}
