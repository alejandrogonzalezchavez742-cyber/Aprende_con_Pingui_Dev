<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $term = trim($validated['q'] ?? '');

        $posts = $term === ''
            ? null
            : Post::published()->with('topic')->search($term)->latest('published_at')->paginate(12)->withQueryString();

        return view('search', compact('term', 'posts'));
    }
}
