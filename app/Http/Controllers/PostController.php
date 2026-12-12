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

        $related = Post::published()
            ->where('topic_id', $post->topic_id)
            ->whereKeyNot($post->id)
            ->latest('published_at')
            ->take(4)
            ->get(['id', 'title', 'slug', 'reading_minutes']);

        return view('posts.show', compact('post', 'related'));
    }
}
