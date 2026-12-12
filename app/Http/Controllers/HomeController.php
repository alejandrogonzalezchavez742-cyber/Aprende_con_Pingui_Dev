<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Topic;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $topics = Topic::roots()
            ->with(['children' => fn ($q) => $q->withCount(['posts' => fn ($p) => $p->published()])])
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->get()
            ->each(fn (Topic $topic) => $topic->setAttribute('lessons_total', $topic->posts_count + $topic->children->sum('posts_count')));

        $latest = Post::published()->with('topic')->latest('published_at')->take(6)->get();

        return view('home', compact('topics', 'latest'));
    }
}
