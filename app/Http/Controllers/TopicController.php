<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Topic;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TopicController extends Controller
{
    public function show(Request $request, Topic $topic): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sub' => ['nullable', 'string', 'max:100'],
        ]);
        $term = $validated['q'] ?? null;

        $topic->load(['parent', 'children' => fn ($q) => $q->withCount(['posts' => fn ($p) => $p->published()])]);

        $scopeIds = $topic->familyIds();
        $activeSub = null;
        if (! empty($validated['sub'])) {
            $activeSub = $topic->children->firstWhere('slug', $validated['sub']);
            if ($activeSub) {
                $scopeIds = [$activeSub->id];
            }
        }

        $posts = Post::published()
            ->with('topic')
            ->whereIn('topic_id', $scopeIds)
            ->search($term)
            ->oldest('published_at')
            ->oldest('id')
            ->paginate((int) config('pingui.per_page', 12))
            ->withQueryString();

        return view('topics.show', compact('topic', 'posts', 'term', 'activeSub'));
    }
}
