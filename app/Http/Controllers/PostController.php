<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\View\View;

class PostController extends Controller
{
    public function show(Post $post): View
    {
        // Los borradores y programados no existen para el público.
        abort_unless($post->isPublished(), 404);

        $post->load('topic.parent', 'topic.children');

        // Índice lateral: todos los subtemas del tema con todas sus lecciones, no solo
        // las del subtema de esta lección.
        $root = $post->topic->parent ?? $post->topic;
        $root->load(['children.posts' => fn ($query) => $query->published()
            ->oldest('published_at')
            ->oldest('id')
            ->select(['id', 'topic_id', 'title', 'slug', 'published_at'])]);

        // "Sigue aprendiendo": las lecciones que vienen después en el orden del curso;
        // si es de las últimas, se completa con las anteriores.
        $sameTopic = Post::published()
            ->where('topic_id', $post->topic_id)
            ->whereKeyNot($post->id)
            ->oldest('published_at')
            ->oldest('id')
            ->get(['id', 'title', 'slug', 'reading_minutes', 'published_at']);

        [$next, $previous] = $sameTopic->partition(fn (Post $other) => $other->published_at->gt($post->published_at)
            || ($other->published_at->eq($post->published_at) && $other->id > $post->id));

        $related = $next->concat($previous->reverse())->take(4)->values();

        return view('posts.show', compact('post', 'root', 'related'));
    }
}
